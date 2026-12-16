# Arquitetura e operação do proctoring no Moodle

Esta documentação descreve o plugin `quizaccess_proctoring` **1.8.4**, desde a abertura da tela anterior à prova até o armazenamento e a revisão de uma ocorrência. O detector de objetos monitora **celular e livro**, conforme a configuração de cada questionário. Uma aparição confirmada vale **três strikes para revisão**, com uma única foto. O painel da tentativa informa quando o Moodle confirma o registro. O relatório individual soma ocorrências por classe e o peso dos objetos.

- [Arquitetura e responsabilidades](#arquitetura-e-responsabilidades)
- [Configuração e regras de negócio](#configuração-e-regras-de-negócio)
- [Pré-verificação antes da prova](#pré-verificação-antes-da-prova)
- [Monitoramento durante a prova](#monitoramento-durante-a-prova)
- [Contrato e persistência de ocorrências](#contrato-e-persistência-de-ocorrências)
- [Casos de uso](#casos-de-uso)
- [Redução de falsos positivos](#redução-de-falsos-positivos)
- [Desempenho, implantação e diagnóstico](#desempenho-implantação-e-diagnóstico)
- [Estratégia de testes](#estratégia-de-testes)

## Arquitetura e responsabilidades

```mermaid
flowchart LR
    A["Aluno"] --> B["Navegador ou Safe Exam Browser"]
    C["Webcam"] --> B
    P["Professor com acesso ao relatório"] --> R["Relatório do Moodle"]

    subgraph CLIENT["Cliente"]
        Q["Pré-verificação e tela da tentativa"]
        F["MediaPipe de rosto"]
        O["Web Worker<br/>YOLO11n e ONNX Runtime Web"]
        Q -->|"Quadros da webcam"| F
        Q -->|"ImageBitmap"| O
        F -->|"Rostos e pontos faciais"| Q
        O -->|"Classe, confiança e caixa"| Q
    end

    subgraph SERVER["Servidor Moodle"]
        H["Apache<br/>Modelos versionados e sonda de rede"]
        M["Regra de acesso ao questionário e serviços AJAX"]
        D[("Registros no banco")]
        S[("Arquivo JPEG no Moodle File API")]
        M --> D
        M --> S
        R --> D
        R --> S
    end

    B --> Q
    H -->|"JavaScript, WASM e modelos"| CLIENT
    Q -->|"Sondagens HEAD e GET"| H
    Q -->|"Consentimento e evidência de ocorrência"| M
```

| Componente | Responsabilidade | Implementação |
| --- | --- | --- |
| Regra do questionário | Renderizar a preparação, disponibilizar a configuração e carregar o monitoramento enquanto o aluno responde. | [rule.php](../proctoring/rule.php) |
| Interface de início | Habilitar o envio do formulário após o diagnóstico, o consentimento e as etapas opcionais exigidas. | [startAttempt.js](../proctoring/amd/src/startAttempt.js) |
| Pré-verificação | Abrir a webcam, aquecer a IA e avaliar cena e conexão. | [preflight_check.js](../proctoring/amd/src/preflight_check.js) |
| Webcam em prova e fluxo facial | Abrir a câmera da tentativa, manter o painel de status e encaminhar evidências faciais. | [proctoring.js](../proctoring/amd/src/proctoring.js), [camera.js](../proctoring/amd/src/camera.js), [face_detector.js](../proctoring/amd/src/face_detector.js) |
| Detecção de objetos | Administrar o worker, executar YOLO e confirmar quando uma previsão se torna uma ocorrência. | [object_detector.js](../proctoring/amd/src/object_detector.js), [object_worker.js](../proctoring/amd/object_worker.js), [object_monitor.js](../proctoring/amd/src/object_monitor.js) |
| Serviço de evidência | Validar contexto, tentativa e payload, deduplicar e persistir o evento. | [record_object_strike.php](../proctoring/classes/external/record_object_strike.php), [services.php](../proctoring/db/services.php) |
| Relatório e arquivos | Exibir imagem, caixa, motivo, peso e total de strikes registrados. | [report.php](../proctoring/report.php), [studentreport.mustache](../proctoring/templates/studentreport.mustache), [lib.php](../proctoring/lib.php) |

O diagnóstico facial verifica presença e orientação aproximada do rosto. A validação de identidade é uma etapa opcional distinta. O Safe Exam Browser (SEB), quando exigido pela prova, segue o fluxo de acesso e sessão descrito na [documentação do SEB](seb.md).

## Configuração e regras de negócio

O professor configura o plugin em **Editar configurações → Restrições extras nas tentativas → Proctoring**. O Moodle salva as regras por questionário. `cmid` é o ID do módulo do curso e `attemptid` identifica uma tentativa específica.

| Regra | Comportamento |
| --- | --- |
| RB-01 — Ativação | A regra de acesso é associada ao questionário quando o proctoring está habilitado. A pré-verificação é exigida ao abrir uma nova tentativa. |
| RB-02 — Política de objetos | O formulário de novas atividades sugere 65% para celular e livro. Cada classe aceita 55%, 65%, 75% ou desligado. O YOLO inicia quando o Proctoring e pelo menos uma classe estão habilitados. |
| RB-03 — Liberação na interface | A webcam, a avaliação da cena e a conexão precisam estar aptas. O aluno aceita o termo e completa a captura de documento e a validação facial quando configuradas. O aluno aciona **Iniciar tentativa**. |
| RB-04 — Evidência de objeto | Cada aparição confirmada tem peso 3. O relatório soma os pesos das ocorrências gravadas. Registros anteriores à versão 1.8.2 recebem o peso padrão 1. |
| RB-05 — Revisão e suspensão | Ocorrências de objeto seguem para revisão do professor. A suspensão facial usa um contador local próprio. |
| RB-06 — Persistência | A API vincula cada ocorrência de objeto ao usuário e à tentativa. O identificador de evento protege o registro contra duplicação quando o mesmo pedido é reenviado. |

A liberação da tela é uma verificação de experiência no navegador. No formulário de início, o servidor valida o consentimento e consulta o registro de documento quando obrigatório. O resultado local de iluminação, rede e inferência não constitui uma atestação do servidor.

## Pré-verificação antes da prova

```mermaid
sequenceDiagram
    actor A as Aluno
    participant UI as Tela de pré-verificação
    participant C as Webcam
    participant IA as MediaPipe e YOLO habilitado
    participant M as Moodle

    A->>UI: Abre a preparação da tentativa
    par Acesso à webcam
        UI->>C: Pede vídeo sem áudio
        C-->>UI: Fluxo e prévia
    and Preparação dos modelos
        UI->>M: Solicita arquivos versionados
        M-->>UI: Entrega arquivos ou reutiliza cache
        UI->>IA: Inicializa os modelos
    and Sondagem de rede
        UI->>M: Duas sondagens HEAD e um GET
        M-->>UI: Respostas para estimar a conexão
    end
    UI->>IA: Executa a primeira inferência de aquecimento
    UI->>IA: Avalia duas ou três leituras da cena
    alt Cena precisa de ajuste ou Moodle inacessível
        UI-->>A: Exibe o motivo e oferece nova checagem
        A->>UI: Ajusta o ambiente e verifica novamente
    else Diagnóstico permite prosseguir
        UI-->>A: Libera as etapas obrigatórias restantes
        A->>UI: Aceita o termo e confirma o início
        UI->>M: Envia o formulário
        M-->>A: Abre a página da tentativa
    end
```

### Webcam, aquecimento e cena

A linha **Modelos de IA** indica quando a inicialização terminou, mesmo se o navegador ainda aguarda a permissão da webcam. O diagnóstico de cena exige um quadro real e executa o aquecimento antes da calibração. A imagem Docker concede ao Apache leitura dos arquivos estáticos do MediaPipe extraídos do pacote.

1. O navegador pede acesso apenas a vídeo e mostra a prévia quando o fluxo produz uma imagem utilizável. O navegador usa o dispositivo e os drivers disponíveis no sistema.
2. MediaPipe e YOLO, quando habilitado, são preparados enquanto webcam e rede são verificadas. A primeira inferência aquece as instâncias e fica fora da avaliação.
3. As leituras de calibração começam com espaçamento mínimo de 350 ms entre inícios. Duas leituras limpas bastam. Nos demais casos, uma terceira leitura permite decidir por maioria.
4. Uma leitura facial apta requer brilho médio de pelo menos 15 em escala de 0 a 255, um rosto e orientação dentro da tolerância. O MediaPipe usa confiança mínima de 0,70. A orientação é estimada pelo deslocamento horizontal do nariz em relação ao centro dos olhos, normalizado pela distância entre os olhos. Os limiares de tolerância são 0,90, 0,75 e 0,50 nos perfis tolerante, padrão e rigoroso, respectivamente.
5. Um celular ou livro habilitado presente em pelo menos duas leituras aparece como **possível objeto**. O aluno pode remover o item ou ajustar o enquadramento e repetir o teste. Os quadros de diagnóstico ficam no navegador. A captura de documento ou a validação facial, quando habilitada, usa seu próprio serviço.
6. Uma nova checagem reaproveita a webcam e os modelos já preparados na mesma tela, quando ainda disponíveis.

### Checagem da conexão

São disparadas duas sondagens `HEAD` e uma `GET` para um arquivo estático de **128 KiB** no próprio Moodle, sem cache. As três começam em 0, 150 e 300 ms. Cada sondagem tem limite de 2,5 s. O teste estima a latência até os cabeçalhos e a taxa efetiva do download. Uma primeira avaliação ruim é refeita depois que termina a preparação dos modelos, para reduzir a interferência do carregamento.

| Resultado | Critério | Consequência na pré-verificação |
| --- | --- | --- |
| Normal | Todas respondem, a variação fica abaixo de 450 ms, a mediana abaixo de 750 ms e a taxa estimada é de pelo menos 1 Mbit/s. | Permite prosseguir se os outros requisitos forem atendidos. |
| Lenta | As sondagens respondem de forma consistente, com mediana de pelo menos 750 ms ou taxa estimada abaixo de 1 Mbit/s. | Exibe aviso e permite prosseguir. |
| Instável | Alguma sondagem falha, mas há pelo menos uma resposta válida, ou a variação de latência é de pelo menos 450 ms. | Exibe aviso e permite prosseguir. |
| Indisponível | Nenhuma sondagem válida ou o navegador sinaliza que está offline. | Bloqueia o início na interface até a conexão ser verificada novamente. |

A sonda mede o caminho até o servidor daquela prova. Um resultado normal descreve o período da checagem. Ele não prevê a estabilidade de toda a sessão.

## Monitoramento durante a prova

O Moodle inicializa a câmera e os detectores na página de respostas `attempt.php`. No resumo e na revisão da tentativa, a regra não inicia o monitoramento. A nova página recria as instâncias, reabre a webcam e pode buscar os binários no cache HTTP.

### Monitoramento facial

`camera.js` analisa aproximadamente um quadro por segundo, após uma carência inicial de dois segundos. As ocorrências são ausência de rosto, mais de um rosto ou orientação fora da tolerância. Um quadro muito escuro segue o ramo de ausência. Uma falha técnica do MediaPipe aparece como indisponibilidade técnica.

O contador facial sobe um ponto por leitura problemática. A captura facial tem intervalo mínimo de cinco segundos, por isso a quantidade de imagens registradas pode ser menor que o contador exibido na tela. Ao atingir cinco pontos, o navegador apresenta o aviso, oculta o formulário e redireciona o aluno. O encerramento efetivo no Moodle depende do fluxo de tentativa e sessão, incluindo a política do SEB quando aplicável.

### Detecção e confirmação de objetos

1. O navegador copia o quadro para um canvas de evidência com lado máximo de 1280 px e transfere um `ImageBitmap` para o worker. O canvas fica disponível para gerar o JPEG do quadro que confirmou a ocorrência.
2. A entrada do YOLO é RGB normalizada em 640 × 640. O worker preserva a proporção da imagem, completa as margens e converte as caixas de volta para coordenadas normalizadas da evidência.
3. A maior pontuação entre as classes do modelo precisa corresponder a uma classe habilitada (`phone`, classe COCO 67, ou `book`, classe COCO 73), cumprir o limiar da prova e superar a segunda pontuação por pelo menos 0,10. Ambos os lados da caixa visível precisam ter pelo menos 16 px na entrada do modelo. O worker devolve a melhor caixa aceita para cada classe.
4. A cadência é de **no máximo 0,25 FPS**. Uma inferência começa pelo menos quatro segundos após o início da anterior, e o worker executa uma por vez. O próximo quadro pode atrasar se o navegador ou a inferência levarem mais tempo.
5. Três leituras válidas consecutivas, da mesma classe e com **IoU de pelo menos 0,20 entre caixas consecutivas**, confirmam a aparição. IoU é a área da interseção dividida pela área da união. Uma leitura sem detecção reinicia a confirmação. Uma caixa incompatível inicia uma nova sequência de um quadro.
6. A terceira leitura gera uma ocorrência, mesmo se a classe seguir visível em amostras futuras. A classe fica novamente apta a gerar registro após três leituras válidas consecutivas sem aquela classe. Se celular e livro forem confirmados, cada classe gera seu próprio evento.
7. Na mesma aba, o `sessionStorage` guarda as classes ativas e o instante da última amostra, por tentativa. A confirmação parcial e a contagem de ausências ficam em memória da página. A revisão posterior usa os eventos gravados no Moodle.

```mermaid
stateDiagram-v2
    state "Aguardando detecção" as Idle
    state "Confirmando classe e posição" as Candidate
    state "Aparição ativa" as Active
    [*] --> Idle
    Idle --> Candidate: primeira leitura aceita
    Candidate --> Candidate: próxima leitura compatível antes da terceira
    Candidate --> Candidate: caixa incompatível reinicia com uma leitura
    Candidate --> Idle: leitura válida sem a classe
    Candidate --> Active: terceira leitura compatível gera uma evidência com peso 3
    Active --> Active: detecção mantém aparição ativa
    Active --> Active: uma ou duas ausências consecutivas
    Active --> Idle: terceira ausência consecutiva
```

| Tempo idealizado | Observação | Efeito |
| --- | --- | --- |
| 0 s | Celular em posição A. | Primeira leitura. |
| 4 s | Celular com caixa compatível. | Segunda leitura. |
| 8 s | Celular com caixa compatível. | Registra uma evidência com peso 3. |
| 12 s | Celular ainda visível. | Mantém a ocorrência ativa. |
| 16, 20 e 24 s | Leituras válidas sem celular. | Libera nova aparição após a terceira leitura. |

A confirmação exige pelo menos **oito segundos desde a primeira leitura positiva**. A posição do objeto, a distância da câmera e a velocidade com que entra e sai do quadro afetam a cobertura. O atraso até a primeira leitura depende do ponto em que a aparição cai entre as amostras.

## Contrato e persistência de ocorrências

A API AJAX `quizaccess_proctoring_record_object_strike` recebe os seguintes argumentos. A resposta de sucesso é o ID inteiro do registro, inclusive quando um reenvio válido recupera uma ocorrência já existente.

| Argumento | Tipo e restrições |
| --- | --- |
| `cmid` | Inteiro. ID do módulo de curso do questionário. |
| `attemptid` | Inteiro. A tentativa deve pertencer ao usuário e ao questionário. Para um evento novo, precisa estar em `inprogress`. |
| `eventid` | UUID textual criado pelo navegador e reaproveitado no reenvio. |
| `objectclass` | `phone` ou `book`, conforme a classe habilitada no questionário. |
| `confidence` | Número finito entre o limiar configurado e 1. |
| `box` | `x`, `y`, `width` e `height` normalizados. A caixa tem dimensão positiva e precisa ficar dentro da imagem. |
| `picture` | Data URL JPEG de até 1.400.000 caracteres. A imagem decodificada precisa ter lado máximo de 1280 px. |

```mermaid
sequenceDiagram
    participant UI as Monitor de objetos
    participant API as Serviço AJAX Moodle
    participant DB as Banco de dados
    participant FILE as Moodle File API

    UI->>API: Envia evento, caixa e JPEG
    API->>API: Valida contexto, tentativa e capacidade
    API->>API: Adquire lock por tentativa e UUID
    API->>DB: Procura tentativa, evento e usuário
    alt Evento existente
        DB-->>API: Retorna o registro
        API-->>UI: Retorna o mesmo ID
    else Evento novo
        API->>API: Valida política, confiança, caixa e JPEG
        API->>DB: Inicia transação e cria registro com peso 3
        API->>FILE: Salva JPEG associado ao ID do registro
        API->>DB: Grava URL e conclui a transação
        API-->>UI: Retorna o ID do registro
    end
```

### Modelo de dados e permissões

O diagrama representa os vínculos usados na aplicação. O relacionamento de uma ocorrência de objeto com a tentativa é validado pelo serviço.

```mermaid
erDiagram
    QUIZ ||--o| CONFIG_PROCTORING : configura
    QUIZ ||--o{ QUIZ_ATTEMPT : possui
    QUIZ_ATTEMPT ||--o{ OBJECT_STRIKE : recebe
    OBJECT_STRIKE ||--|| JPEG_EVIDENCE : referencia

    CONFIG_PROCTORING {
        int quizid
        int objectphone
        int objectbook
    }
    QUIZ_ATTEMPT {
        int id
        int userid
        string state
    }
    OBJECT_STRIKE {
        int attemptid
        string objecteventid
        int strikeweight
        text objectmetadata
    }
    JPEG_EVIDENCE {
        int contextid
        int itemid
        string filename
    }
```

- `quizaccess_proctoring` guarda a política por questionário, incluindo `objectphone` e `objectbook`. Cada valor representa a confiança mínima em percentual, ou zero para desativar a classe.
- `quizaccess_proctoring_logs` guarda `quizid` como ID do módulo de curso, `userid`, `attemptid`, `objecteventid`, a URL da foto, `strike_reason`, `strikeweight` e `objectmetadata`. Para objetos, `objectmetadata` contém a confiança e as coordenadas da caixa.
- A foto de objeto fica na área `picture` do Moodle File API, no contexto da atividade, associada ao ID da ocorrência. A página do aluno no relatório soma os pesos dos registros exibidos. O contador de imagens do resumo continua representando a quantidade de fotos.
- Para envio em uma tentativa normal, o Moodle exige `mod/quiz:attempt` e `quizaccess/proctoring:sendcamshot`. Para pré-visualização, exige `mod/quiz:preview`. A leitura do relatório e dos JPEGs de objeto exige `quizaccess/proctoring:viewreport`.
- Os fluxos de privacidade exportam o dado associado à ocorrência. O plugin trata exclusões no provedor de privacidade e possui limpeza de imagens marcadas para remoção. A política institucional determina o período de retenção. [Esquema do banco](../proctoring/db/install.xml), [Provedor de privacidade](../proctoring/classes/privacy/provider.php)

O servidor verifica autorização e consistência do evento e atribui o peso. A inferência e sua confirmação temporal acontecem no dispositivo do aluno. A foto e sua caixa servem para revisar a sinalização, cuja presença sozinha não demonstra uso indevido do objeto.

## Casos de uso

```mermaid
flowchart LR
    AL["Aluno"]
    PR["Professor"]
    MO["Monitor no navegador"]

    subgraph CASES["Proctoring do questionário"]
        UC1(["UC-01 Configurar prova"])
        UC2(["UC-02 Preparar e iniciar"])
        UC3(["UC-03 Corrigir diagnóstico"])
        UC4(["UC-04 Prosseguir com aviso de rede"])
        UC5(["UC-05 Registrar ocorrência"])
        UC6(["UC-06 Revisar evidência"])
        UC7(["UC-07 Reenviar evento"])
    end

    PR --> UC1
    PR --> UC6
    AL --> UC2
    AL --> UC3
    AL --> UC4
    MO --> UC5
    MO --> UC7
```

| Caso de uso | Ator e pré-condição | Fluxo principal | Exceção e resultado |
| --- | --- | --- | --- |
| UC-01 — Configurar uma prova | Professor com permissão de edição. | Ativa o proctoring, seleciona a classe de objeto e escolhe o limiar. | Uma classe desativada fica fora da política de detecção. |
| UC-02 — Preparar e iniciar | Aluno com acesso à prova e webcam disponível. | Autoriza a câmera, aguarda os diagnósticos, conclui as etapas adicionais exigidas, aceita o termo e confirma o início. | Câmera indisponível, cena inadequada ou servidor inacessível mantém o início bloqueado na tela. |
| UC-03 — Corrigir uma indicação antes da prova | Aluno com a prévia aberta. | A tela sinaliza pouca luz, enquadramento inadequado ou possível objeto. O aluno ajusta o ambiente e clica em **Verificar novamente**. | A verificação permanece local. Um problema persistente pode exigir ajuste de posição ou revisão da configuração da prova pela equipe responsável. |
| UC-04 — Iniciar com aviso de rede | Aluno com câmera e cena aptas e conexão lenta ou instável. | Lê o aviso, melhora a conexão se possível e decide repetir a checagem ou iniciar. | Se nenhuma sondagem válida responder, o início fica bloqueado até uma nova checagem. |
| UC-05 — Registrar uma aparição | Aluno em tentativa ativa e classe habilitada. | Três leituras consecutivas compatíveis confirmam o objeto. O navegador envia a evidência e o servidor grava o peso 3. | Uma aparição breve ou com caixas incompatíveis permanece sem registro. Exibir o objeto continuamente mantém uma única ocorrência ativa. |
| UC-06 — Revisar uma evidência | Professor com a capacidade de acesso ao relatório. | Abre o relatório do aluno, verifica a tentativa, a imagem, a caixa e a confiança, e interpreta a ocorrência segundo as regras da prova. | Registros antigos continuam exibindo o peso com que foram contabilizados. |
| UC-07 — Reenviar a mesma ocorrência | Monitor com a página ativa após falha transitória elegível. | Reenvia o mesmo identificador de evento. O servidor devolve o ID existente se já tiver gravado a ocorrência. | A fila e o JPEG não são persistidos para reenvio após fechar ou sair da página. |

## Redução de falsos positivos

| Método | Erros que ajuda a reduzir | Custo ou consequência |
| --- | --- | --- |
| Limiar por classe | Pontuações baixas para objetos de aparência parecida. | Elevar o limiar reduz a cobertura de objetos distantes, parcialmente visíveis ou em baixa luz. |
| Margem de 0,10 entre as classes | Quadros em que o modelo fica dividido entre duas categorias. | Uma detecção verdadeira pode ficar de fora em posições incomuns. |
| Caixa visível de pelo menos 16 × 16 px | Pequenas texturas, bordas e ruído que o modelo classifica como objetos. | Objetos pequenos no enquadramento podem ficar abaixo do limite. |
| Três leituras e IoU de 0,20 | Confusões isoladas e previsões que pulam de uma região para outra. | Aumenta o tempo de confirmação e reduz a cobertura de aparições breves. |
| Revisão da foto | Confusões persistentes que passam pelos critérios automáticos. | A avaliação depende do contexto da prova e da análise humana. |

Para calibrar em condições reais, monte um conjunto rotulado de **aparições**, incluindo celulares e livros reais, itens permitidos parecidos (calculadoras, estojos, carteiras e cadernos), diferentes webcams, luzes e fundos. Preserve gravações separadas para a validação final. Para cada classe, compare os limiares de 55%, 65% e 75% por **falsos alertas por hora**, **proporção de aparições reais confirmadas** e **tempo até a confirmação**. Se um item permitido gerar erros recorrentes, use exemplos representativos no ajuste do modelo e compare a nova versão com as mesmas gravações de validação. [Métricas de avaliação da Ultralytics](https://docs.ultralytics.com/guides/yolo-performance-metrics/)

## Desempenho, implantação e diagnóstico

### Preparação dos recursos

A imagem Docker fixa as versões do MediaPipe, do ONNX Runtime Web e do YOLO11n e verifica os SHA-256 dos artefatos baixados. O worker sobrepõe a transferência do ONNX e do WASM. O Apache pode comprimir os binários com gzip e entrega os diretórios versionados com `Cache-Control: public, max-age=31536000, immutable`. Para substituir um artefato, publique uma nova URL versionada e atualize a referência no código. [Dockerfile](../moodle/Dockerfile), [Apache](../moodle/apache.conf), [Implantação do ONNX Runtime Web](https://onnxruntime.ai/docs/tutorials/web/deploy.html)

Na simulação anterior em Edge, com vídeo artificial, renderização gráfica por software e os dois modelos ativos, a pré-verificação levou cerca de **12 s** na primeira execução e **4,3 s** ao repetir na mesma tela com as instâncias abertas. Em uma medição local com gzip nível 6, o ONNX e o WASM principais totalizaram aproximadamente **21,5 MiB** antes da compressão e **11,7 MiB** depois. Essas medições caracterizam aquele ambiente. Em produção, meça separadamente download, inicialização e tempo de inferência.

### Atualização

```powershell
docker compose config --quiet
docker compose up -d --build --wait
docker compose ps
```

A versão `2026112802` executa a migração que cria `strikeweight` com padrão 1. A atualização também entrega os bundles AMD versionados. Em uma alteração futura do JavaScript, regenere os bundles por meio de [build_amd.js](../proctoring/build_amd.js) antes de criar a imagem. [Migrações](../proctoring/db/upgrade.php)

### Diagnóstico operacional

| Sintoma | Verificação e ação |
| --- | --- |
| **Webcam indisponível** | Confirme o acesso HTTPS, a permissão do navegador/SEB e se a webcam consegue abrir localmente. Use **Verificar novamente** após corrigir o problema. |
| **IA não inicia** | Verifique respostas dos arquivos de modelo e WASM, compatibilidade do navegador e erros no console. O worker de objetos tem limite de 45 s na inicialização e 6 s por inferência. |
| **Lenta ou instável com frequência** | Confira a resposta de `network-probe.bin`, o caminho até o Moodle e a estabilidade após o aquecimento. A sonda usa o próprio servidor como destino. |
| **Objeto em cena sem ocorrência** | Confira se a classe está habilitada, se a área visível tem tamanho suficiente e se permaneceu em posição compatível por três amostras. |
| **Registro esperado não aparece** | Verifique o retorno do AJAX, a sessão e o estado da tentativa. Para falhas elegíveis, o cliente tenta mais dois envios com o mesmo UUID. Perda persistente de rede ou saída da página pode impedir o registro. |
| **Relatório não abre a foto** | Confira o contexto da atividade, o estado do arquivo e a capacidade `quizaccess/proctoring:viewreport`. |

## Estratégia de testes

```powershell
node --test proctoring/tests/object_monitor_test.cjs
```

A suíte unitária usa relógio simulado e saídas controladas do worker. Ela verifica a cadência, reinício de sequência após ausência ou caixa incompatível, deduplicação na aba, nova aparição e rejeição de caixas pequenas e previsões ambíguas. [Teste automatizado](../proctoring/tests/object_monitor_test.cjs)

| Cenário de aceitação | Resultado esperado |
| --- | --- |
| Webcam negada, cena escura ou possível objeto na preparação | A tela explica o motivo. O diagnóstico não gera ocorrências. |
| Rede normal, lenta, instável ou indisponível | A mensagem corresponde à condição. O início fica indisponível quando a conexão com o Moodle falha por completo. |
| Aparição curta ou leitura incompatível | A contagem de confirmação reinicia. |
| Objeto consistente em três leituras | Uma foto e um registro com peso 3 no relatório. |
| Objeto permanece em cena ou muda de página na mesma tentativa | Nenhum novo registro para a aparição ativa naquela aba. |
| Objeto fica três leituras ausente e reaparece | Uma nova confirmação pode gerar outro evento com peso 3. |
| A mesma requisição é enviada novamente | A API devolve o mesmo ID e o total não sobe. |
| Tentativa pertence a outro usuário ou a classe está desativada | Um novo registro é recusado pelo servidor. |
| Tentativa foi atualizada a partir de versão anterior | O relatório soma corretamente eventos com peso histórico 1 e novos eventos de objeto com peso 3. |

A cadência e os filtros foram verificados em testes automatizados. A detecção de celular e livro e a lógica de reaparição também foram exercitadas no Edge com vídeo simulado. A verificação integrada da migração, do relatório e da webcam física no Moodle com SEB continua pendente neste ambiente, pois o Docker local está indisponível.
