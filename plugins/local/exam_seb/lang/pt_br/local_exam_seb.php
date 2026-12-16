<?php
// This file is part of Moodle - http://moodle.org/

// ── Existing strings (unchanged) ─────────────────────────────────────────
$string['pluginname']               = 'Moodle Security Safe Exam Browser';
$string['cardtitle']                = 'Safe Exam Browser';
$string['carddescription']          = 'Este software é necessário para realizar as avaliações protegidas deste curso.';
$string['downloadbutton']           = 'Baixar Safe Exam Browser para Windows';
$string['instructiondownload']      = 'Clique no botão de download.';
$string['instructionrun']           = 'Abra o arquivo baixado.';
$string['instructioninstall']       = 'Marque "I agree to the license terms and conditions" e clique em "Install".';
$string['instructionauthorize']     = 'Quando o Windows pedir permissão, clique em "Sim".';
$string['instructionreturn']        = 'Ao terminar, clique em "Close", volte ao curso e abra a avaliação.';
$string['manualprompt']             = 'Precisa de ajuda para instalar? Acompanhe cada etapa no manual ilustrado.';
$string['manualbutton']             = 'Ver manual de instalação (PDF)';
$string['manualunavailable']        = 'O manual de instalação do Safe Exam Browser está temporariamente indisponível.';
$string['homologatedversion']       = 'Versão homologada: {$a}';
$string['installerunavailable']     = 'Instalador temporariamente indisponível';
$string['configureinstaller']       = 'Configurar instalador';
$string['coursedoesnotrequireseb']  = 'Este curso não possui questionário que exige o Safe Exam Browser.';
$string['installerheading']         = 'Instalador homologado para Windows';
$string['installerheading_desc']    = 'Pacote homologado: SEB 3.10.2.920 para Windows, assinado digitalmente pela ETH Zürich. Somente o arquivo exato validado é disponibilizado aos estudantes.';
$string['installer']                = 'Instalador do SEB (.exe)';
$string['installer_desc']           = 'Envie SEB_3.10.2.920_SetupBundle.exe. Um arquivo diferente ou modificado será rejeitado pelo endpoint de download.';
$string['policyheading']            = 'Configuração SEB nativa do Moodle';
$string['policyheading_desc']       = 'O modelo gerenciado pelo código "Moodle Security - SEB Windows 3.10.2 (Padrão)" é instalado automaticamente. Todo questionário SEB sem tentativas passa a usá-lo. Questionários com tentativas permanecem inalterados.';
$string['launchquizbutton']         = 'Iniciar a avaliação';
$string['startexam']                = 'Começar prova';
$string['configureattempts']        = 'Configurar número de tentativas';
$string['attemptlimitreached']      = 'Limite de tentativas da prova atingido.';

// ── New step instruction ─────────────────────────────────────────────────
$string['instructionverify']        = 'Clique em "Realizar Teste Rápido do SEB" abaixo para validar sua instalação e liberar as avaliações.';

// ── Validation card – not-validated state ────────────────────────────────
$string['cardverifybutton']         = 'Realizar Teste Rápido do SEB';

// ── Validation card – validated state ────────────────────────────────────
$string['cardtitlevalid']           = '✓ Safe Exam Browser validado neste computador';
$string['cardvaliduntil']           = 'Válido até {$a}';
$string['cardbadgevalid']           = 'Dispositivo validado';
$string['cardwarnexpiry']           = 'Sua validação do SEB expira em breve.';
$string['cardrevalidate']           = 'Clique aqui para renovar';

// ── Quiz-page pre-flight block ───────────────────────────────────────────
$string['quizlockedtitle']          = 'Validação do Safe Exam Browser necessária';
$string['quizlockeddesc']           = 'Para iniciar esta avaliação é preciso primeiro confirmar que o Safe Exam Browser está instalado neste computador. Clique no botão abaixo para realizar o teste rápido (menos de 10 segundos).';

// ── verify_client.php page ───────────────────────────────────────────────
$string['verifypagetitle']          = 'Verificação do Safe Exam Browser';
$string['verifysuccess']            = 'Safe Exam Browser validado com sucesso!';
$string['verifyvaliduntil']         = 'Este computador está liberado para realizar avaliações até {$a}.';
$string['verifyclosing']            = 'O Safe Exam Browser será fechado automaticamente em instantes…';
$string['verifynotfromseb']         = 'Esta página deve ser aberta de dentro do Safe Exam Browser. Acesse pelo botão "Realizar Teste Rápido do SEB" disponível na página do curso.';
$string['backtocourse']             = 'Voltar ao curso';

// ── Feedback e timeout da verificação SEB ────────────────────────────────
$string['verifywaiting']            = 'Aguardando abertura do Safe Exam Browser… (até 30 segundos)';
$string['verifytimeouttitle']       = 'Não foi possível abrir o Safe Exam Browser';
$string['verifytimeoutdesc']        = 'O programa não foi detectado ou demorou para responder. Verifique se o Safe Exam Browser está instalado neste computador antes de tentar novamente.';
$string['verifyretry']              = 'Tentar novamente';

// ── Ferramenta para desenvolvedor / testes ───────────────────────────────
$string['devtoggle']                = 'Dev: Alternar validação';
$string['devtoggled_valid']         = 'Modo Desenvolvedor: Validação do SEB ativada com sucesso (+30 dias).';
$string['devtoggled_invalid']       = 'Modo Desenvolvedor: Validação do SEB revogada com sucesso.';

$string['strictrequired'] = 'Esta avaliação só pode ser aberta no Safe Exam Browser. Use o botão para preparar e iniciar a avaliação.';
$string['prepareexam'] = 'Preparar e abrir a avaliação no SEB';
$string['handoffdenied'] = 'Não foi possível abrir sua sessão no SEB. Volte ao navegador, entre na sua conta e clique novamente em Iniciar a avaliação.';

$string['cleanuplaunches'] = 'Remover links de acesso SEB expirados';

$string['submittedtitle'] = 'Avaliação entregue';
$string['submittedmessage'] = 'Suas respostas foram entregues. O Safe Exam Browser será fechado e o curso voltará a aparecer no navegador comum.';
$string['closedtitle'] = 'Tentativa encerrada';
$string['closedmessage'] = 'Esta tentativa foi encerrada e não pode ser retomada. O SEB permanecerá aberto.';
$string['quitseb'] = 'Fechar Safe Exam Browser';
$string['keepopen'] = 'Mantenha esta página aberta. Ela voltará ao curso quando a avaliação for entregue ou encerrada.';
