/**
 * Monitors face and object detections during a quiz attempt.
 *
 * @module quizaccess_proctoring/camera
 */
define(['quizaccess_proctoring/object_monitor', 'quizaccess_proctoring/face_detector'], function(objectMonitor, faceDetector) {
    'use strict';

    return {
        init: function(attemptId, yawThreshold, objectSettings, faceSettings) {
            // ── Painel de Status Visual ───────────────────────────────────────

            var containerHtml =
                '<div id="ia-proctoring-box" style="position:fixed;top:60px;right:20px;z-index:9999;' +
                'background:rgba(0,0,0,0.88);padding:12px 16px;border-radius:10px;color:#fff;' +
                'text-align:center;border:2px solid #555;min-width:200px;font-family:sans-serif;' +
                'box-shadow:0 4px 20px rgba(0,0,0,0.5);">' +
                // Cabeçalho
                '<div style="font-size:10px;letter-spacing:1px;color:#aaa;margin-bottom:8px;' +
                'text-transform:uppercase;">MONITORAMENTO ATIVO</div>' +
                // Status Face Detection
                '<div style="font-size:11px;color:#aaa;margin-bottom:2px;">Face Detection</div>' +
                '<div id="status-ia" style="font-weight:bold;font-size:13px;padding:5px 8px;' +
                'border-radius:6px;background:#333;margin-bottom:6px;">Aguardando Câmera...</div>' +
                // Infrações
                '<div id="strikes-display" style="margin-top:4px;font-size:12px;color:#ccc;">' +
                'Infrações: 0 / 5</div>' +
                '</div>';

            document.body.insertAdjacentHTML('afterbegin', containerHtml);

            var statusEl    = document.getElementById('status-ia');
            var boxEl       = document.getElementById('ia-proctoring-box');
            var strikesEl   = document.getElementById('strikes-display');
            var stopObjectMonitor = objectSettings ? objectMonitor.init(attemptId, objectSettings, boxEl) : null;

            // ── Configurações ────────────────────────────────────────────────

            var MAX_STRIKES        = 5;      // 5 infrações acumuladas = suspensão.
            var ACCUM_PER_BAD      = 1;
            var FPS                = 1;      // 1 análise por segundo

            /**
             * YAW_THRESHOLD: desvio normalizado do nariz em relação aos olhos que
             * indica que o aluno está virando o rosto. Valor 0.75 = nariz deslocado
             * 75% da distância entre os olhos (rotação lateral significativa).
             * Reduzir para detectar rotações menores, aumentar para ser mais tolerante.
             */
            var YAW_THRESHOLD = 0.75;
            var allowedYawThresholds = [0.50, 0.75, 0.90];
            var configuredYawThreshold = Number(yawThreshold);
            if (allowedYawThresholds.indexOf(configuredYawThreshold) !== -1) {
                YAW_THRESHOLD = configuredYawThreshold;
            }

            /**
             * STRIKE_COOLDOWN_MS: intervalo mínimo entre capturas de strike (Ajax).
             * 5000ms = 1 foto a cada cinco segundos de infração.
             */
            var STRIKE_COOLDOWN_MS = 5000;

            /**
             * BRIGHTNESS_THRESHOLD: frames abaixo desse brilho médio (0-255)
             * são considerados câmera tampada/coberta.
             */
            var BRIGHTNESS_THRESHOLD = 15;

            // O stream recém-aberto precisa de alguns frames para estabilizar.
            // Nesse intervalo nenhuma leitura é considerada infração.
            var INITIAL_CAMERA_GRACE_MS = 2000;

            // ── Estado ───────────────────────────────────────────────────────

            var strikes              = 0;
            var suspended            = false;
            var lastStrikeCaptureTime = 0;
            var monitoringGraceStartedAt = 0;

            // ── Funções utilitárias ──────────────────────────────────────────

            /**
             * Atualiza o painel de status visual.
             *
             * Prioridade de exibição:
             *   múltiplas pessoas > aluno ausente > rosto virado > ok
             *
             * @param {number} numRostos  - Rostos detectados pelo MediaPipe
             * @param {string} yawDirection - 'ESQUERDA', 'DIREITA' ou '' (sem rotação)
             */
            function updateDisplay(numRostos, yawDirection) {
                var displayStrikes = Math.max(0, Math.ceil(strikes));
                strikesEl.innerText = 'Infrações: ' + displayStrikes + ' / ' + MAX_STRIKES;

                if (numRostos === 0) {
                    statusEl.innerText = '🚨 ALUNO AUSENTE!';
                    statusEl.style.backgroundColor = '#dc3545';
                    boxEl.style.borderColor = '#dc3545';
                } else if (numRostos > 1) {
                    statusEl.innerText = '🚨 ' + numRostos + ' PESSOAS!';
                    statusEl.style.backgroundColor = '#dc3545';
                    boxEl.style.borderColor = '#dc3545';
                } else if (yawDirection) {
                    statusEl.innerText = '🚨 ROSTO VIRADO (' + yawDirection + ')!';
                    statusEl.style.backgroundColor = '#dc3545';
                    boxEl.style.borderColor = '#dc3545';
                } else {
                    statusEl.innerText = '✅ Tudo OK';
                    statusEl.style.backgroundColor = '#28a745';
                    boxEl.style.borderColor = '#28a745';
                }
            }

            /** Encerra a prova por excesso de strikes. */
            function suspend() {
                if (suspended) {
                    return;
                }
                suspended = true;
                if (stopObjectMonitor) {
                    stopObjectMonitor();
                }

                statusEl.innerText = '🔒 SUSPENSÃO';
                statusEl.style.backgroundColor = '#6f42c1';
                boxEl.style.borderColor = '#6f42c1';
                strikesEl.innerText = 'PROVA ENCERRADA';

                alert('🚨 ATENÇÃO: Falha de segurança detectada.\n' +
                    'Sua prova foi suspensa por violação das regras de proctoring.');

                var quizForm = document.getElementById('responseform');
                if (quizForm) {
                    quizForm.style.display = 'none';
                }
                setTimeout(function() {
                    window.location.href = '/';
                }, 2000);
            }

            /**
             * Dispara captura via proctoring.js.
             *
             * Cooldown independente do acúmulo de strikes:
             *   - strikes acumulam a cada frame ruim (1/s)
             *   - capturas são limitadas a 1 a cada STRIKE_COOLDOWN_MS (5s padrão)
             *
             * Isso evita spam de imagens no servidor enquanto o contador de
             * strikes ainda cresce normalmente para atingir MAX_STRIKES.
             *
             * @param {string} reason - Motivo da infração (ex: 'rosto_virado')
             */
            function triggerCapture(reason) {
                var now = Date.now();
                if (now - lastStrikeCaptureTime < STRIKE_COOLDOWN_MS) {
                    // eslint-disable-next-line no-console
                    console.log('[STRIKE] Cooldown ativo — capture suprimida (' +
                        Math.ceil((STRIKE_COOLDOWN_MS - (now - lastStrikeCaptureTime)) / 1000) +
                        's restando)');
                    return;
                }
                lastStrikeCaptureTime = now;

                // eslint-disable-next-line no-console
                console.log('[STRIKE] 📸 Disparando captura | Motivo:', reason);

                // Usa require() com callback para carregar proctoring.js de forma lazy.
                // O módulo já foi carregado por rule.php via js_call_amd('proctoring','setup'),
                // então RequireJS apenas retorna a instância em cache.
                require(['quizaccess_proctoring/proctoring'], function(proctoringModule) {
                    if (proctoringModule &&
                        typeof proctoringModule.triggerStrikeCapture === 'function') {
                        proctoringModule.triggerStrikeCapture(reason);
                    } else {
                        // eslint-disable-next-line no-console
                        console.error('[STRIKE] triggerStrikeCapture não disponível em proctoring.js');
                    }
                });
            }

            // Model initialization overlaps the existing webcam startup.
            faceDetector.create(faceSettings.url).then(detector => {
                const brightness = faceDetector.lightMeter();

                async function processFrame() {
                    if (suspended) {
                        detector.close();
                        return;
                    }
                    const video = document.getElementById('proctoring-monitor-video');
                    if (!video || video.readyState < 2 || !video.videoWidth) {
                        setTimeout(processFrame, 150);
                        return;
                    }

                    try {
                        monitoringGraceStartedAt = monitoringGraceStartedAt || Date.now();
                        const dark = brightness(video) < BRIGHTNESS_THRESHOLD;
                        const detections = dark ? [] : await detector.read(video);
                        if (suspended) {
                            detector.close();
                            return;
                        }
                        if (Date.now() - monitoringGraceStartedAt >= INITIAL_CAMERA_GRACE_MS) {
                            const face = faceDetector.assess(detections, YAW_THRESHOLD);
                            if (face.reason) {
                                strikes = Math.min(MAX_STRIKES, strikes + ACCUM_PER_BAD);
                                triggerCapture(face.reason);
                            }
                            updateDisplay(detections.length, face.direction);
                            if (strikes >= MAX_STRIKES) {
                                suspend();
                                detector.close();
                                return;
                            }
                        }
                        setTimeout(processFrame, 1000 / FPS);
                    } catch (error) {
                        detector.close();
                        showUnavailable(error);
                    }
                }

                processFrame();
            }).catch(showUnavailable);

            function showUnavailable(error) {
                statusEl.textContent = faceSettings.unavailable;
                statusEl.style.backgroundColor = '#dc3545';
                console.warn('[PROCTORING] Face detection unavailable.', error);
            }
        }
    };
});
