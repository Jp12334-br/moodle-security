# Safe Exam Browser e proctoring

## Componentes

- `quizaccess_seb`: proteção nativa do Moodle, configuração e validação de Config Key para o questionário.
- `local_exam_seb`: download do instalador aprovado, manual, preparação no curso, teste rápido e passe de 30 dias associado à conta.
- `quizaccess_sebsession`: vínculo da tentativa à sessão, heartbeat a cada 10 segundos e bloqueio após mais de 30 segundos sem sinal ou troca de sessão.
- `quizaccess_proctoring`: câmera, detecção de ocorrências e captura de documento quando habilitada.

## Operação

1. Em um curso, crie um questionário com questões e notas válidas. Na opção Safe Exam Browser, selecione uso de modelo; a política aplica o modelo gerenciado aos questionários SEB sem tentativas.
2. Ative o proctoring nas restrições extras e habilite captura de documento somente se desejada.
3. Entre como aluno matriculado. O curso mostra download, manual e Teste Rápido. O navegador pede autorização para abrir o protocolo `seb://` em HTTP local ou `sebs://` em HTTPS.
4. Instale o pacote oferecido no curso, execute o teste e retorne ao navegador. A página consulta o resultado e libera o botão da avaliação. O passe expira em 30 dias e avisa perto do vencimento.
5. Inicie a avaliação pelo botão do Moodle. O SEB entra automaticamente na conta já conectada no navegador, por meio do botão de abertura. Autorize a câmera, confirme as orientações e capture o documento se solicitado.
6. Responda, abra o resumo e confirme o envio definitivo. O Moodle confirma a entrega, direciona à quitURL e o SEB encerra. A página de abertura no navegador retorna ao curso correspondente em HTTPS; mantenha essa página aberta.

O passe é preparação associada à conta, não uma inspeção remota do Windows ou atestado de integridade do computador. As provas continuam exigindo o cliente e a configuração pelo controle nativo do Moodle. A câmera depende de permissões no Windows/SEB e no navegador seguro.

## Download e persistência

O pacote aprovado é `SEB_3.10.2.920_SetupBundle.exe`, com 378974944 bytes e SHA-256 `45e463ff49dcc39d6bb48cde3749ab7fa31d502f7dd271e9a86b04a8948893f9`. O instalador foi conferido e importado no File API nesta instalação. Não está embutido na imagem nem no Git; permanece no volume moodledata e seus metadados no banco.

Em uma instalação nova:

```powershell
powershell -ExecutionPolicy Bypass -File ./scripts/install-seb.ps1
```

O script aceita `-File` para reutilizar um download. O importador valida tamanho, SHA-1 e SHA-256 antes de publicar o arquivo. A página de configuração do plugin também mantém o campo de instalador; use o script para evitar limites de upload do servidor.

Fonte oficial do pacote: https://github.com/SafeExamBrowser/seb-win-refactoring/releases/tag/v3.10.2

## Correções aplicadas na integração

- Identificadores, caminhos, classes CSS, módulos AMD e recursos foram migrados para nomes neutros de forma consistente. Avisos legais originais foram preservados.
- O modelo permite captura de vídeo, necessária ao proctoring, mantendo o bloqueio de aplicativos e as restrições de SEB.
- A preparação verifica a Config Key da configuração emitida e o usuário ativo/matriculado; não aceita apenas User-Agent ou presença de um cabeçalho.
- O teste rápido concede apenas o passe de preparação. A abertura da prova usa outro token, específico para o login integrado. Tokens de preparação não autenticam o usuário e não são substituídos ao atualizar outra aba.
- A troca de modelo usa a API nativa do Moodle para regenerar configuração e atualizar caches de SEB e Config Key, evitando chaves antigas após a migração.
- A regra de sessão não interfere em questionários sem SEB.
- O pré-flight é exigido também no POST direto de início de nova tentativa e não é repetido durante uma tentativa existente.
- Capturas pendentes usam ID de tentativa zero até a criação; a consulta limita-se ao curso, questionário e aluno corretos, inclusive quando Moodle passa ID nulo.
- O monitoramento resolve o módulo a partir do questionário, sem depender da presença de cmid no endereço. A câmera continua restrita à página de respostas para não interferir na entrega.
- Professores com permissão de gerenciar questionários não recebem bloqueio de clique nas atividades do curso.

Questionários com tentativas reais existentes não são forçados a trocar de modelo. Pré-visualizações de professores não impedem a aplicação do modelo, pois não são tentativas de alunos. Quando o aluno sai ou a sessão é interrompida, a tentativa em curso é encerrada pelo Moodle e não pode ser retomada. Se o questionário aceitar mais tentativas, o aluno pode iniciar a próxima normalmente; o limite continua sendo o configurado pelo professor.

## Validação executada

```powershell
docker compose exec --user www-data moodle php /opt/moodle/verify-seb.php
docker compose exec --user www-data moodle php /var/www/html/public/local/exam_seb/cli/verify_setup.php
```

Os testes CLI usam registros temporários e cobrem configuração, câmera, token expirado/consumido, renovação, pré-flight com tentativa nula, isolamento de captura por questionário, quiz comum, heartbeat, troca de sessão e reset do controle.

O teste HTTP usou aluno temporário matriculado e configuração de SEB simulada: login, curso, download parcial do executável, manual PDF, recusa de User-Agent/cabeçalho falso, aceite da Config Key, recusa de replay e ausência de autenticação pelo token. Uma prova com questão de verdadeiro/falso exigiu a captura de documento, abriu a tentativa, carregou os módulos de câmera e heartbeat, salvou a resposta e concluiu a entrega com confirmação e recibo de saída do SEB. Os registros de teste foram removidos pelas APIs do Moodle.

O executável do SEB não foi aberto nem instalado no Windows durante esses testes. A verificação final de abertura pelo protocolo, quiosque e webcam física precisa ser realizada no computador do aluno. Em rede, use domínio e HTTPS. O endereço localhost é destinado ao uso nesta máquina. A instalação hospeda o MediaPipe no próprio Moodle. Consulte o [guia de pré-verificação](proctoring-preflight.md).

## Login integrado e acesso obrigatório pelo SEB

A página de quiz fora do SEB redireciona à preparação. Início, tentativa, processamento de respostas, resumo e revisão recusam acesso com HTTP 403 sem a configuração SEB válida, inclusive para pré-visualização de administradores. O bloqueio é feito no servidor e não depende de esconder botões ou de uma liberação anterior na sessão.

O botão de abertura exige sessão autenticada, permissão para aquela prova e sesskey. Ele emite um token aleatório de 256 bits com validade de cinco minutos, cujo hash é armazenado em local_exam_seb_launch. O registro vincula usuário, módulo, sessão de origem e Config Key vigente. Contas suspensas, vínculos revogados, sessão de origem encerrada/expirada e configuração alterada são recusados. Sessões de Login como outro usuário não emitem esses tokens.

O SEB baixa uma configuração de entrada e apresenta sua Config Key. O consumo é serializado por lock; após o aceite, o token passa a consumido, não pode autenticar novamente e complete_user_login cria uma sessão nova, com ID rotacionado. A senha e o cookie do navegador original não são enviados ao SEB. A sessão original continua válida.

A configuração de entrada limpa cookies no início e os preserva na passagem à configuração nativa da prova. A configuração da prova preserva o login nessa passagem e limpa cookies ao encerrar. O SEB recebe então a configuração nativa e abre o endereço exato do quiz com sua Config Key normal. Referência para essa sequência: https://www.safeexambrowser.org/developer/documents/SEB-Specification-ConfigKeys.pdf (examSessionClearCookiesOnStart/End e downloadAndOpenSebConfig).

Links expirados são removidos também por tarefa agendada. Os logs de acesso Apache desta imagem omitem parâmetros de URL para não gravar tokens nem sesskeys.

A suíte tests/integration/run.ps1 cobre navegador comum, administrador, quiz sem SEB, parâmetros extras que não podem contornar o bloqueio, troca de sessão sem senha, cookie novo, replay, chave falsa, validade, suspensão e encerramento da sessão de origem. A tentativa completa usa a sessão recebida pelo handoff para enviar documento, responder e entregar a prova. Os registros temporários e os arquivos locais de credenciais/cookies são removidos ao final.

A abertura real pelo protocolo, o comportamento da troca de configuração no cliente Windows e a webcam física ainda dependem de validação no SEB instalado. Os testes HTTP confirmam o comportamento do servidor, usando clientes simulados com cookies separados.

## Sem retomada, novas tentativas e saída do SEB

O endereço local atual é https://localhost:8443. Execute `scripts/setup-https.ps1` para gerar o certificado e confirme o aviso de confiança do Windows. Os testes HTTP verificam a cadeia usando esse certificado explicitamente; isso não substitui a confirmação de confiança do Windows/SEB.

Cada página de tentativa/resumo recebe uma permissão de entrada de uso único e uma identificação de página. A navegação legítima por formulário ou pelos links internos concede a próxima entrada. Reabrir URL, recarregar, voltar pelo histórico ou repetir POST não reativa uma tentativa encerrada. O fechamento da página envia um aviso de saída; se o processo for encerrado sem aviso, a falta de heartbeat bloqueia o acesso após mais de 30 segundos. Durante a transição legítima há tolerância de até 120 segundos para o carregamento seguinte. Não há garantia de detectar um processo fechado instantaneamente sem sinal do cliente, mas a reentrada continua proibida.

Ao detectar uma saída, o Moodle encerra e corrige a tentativa atual, preservando as respostas que já tinham sido gravadas. Ela não pode ser retomada. Quando houver tentativas restantes na configuração do questionário, o aluno poderá abrir uma nova tentativa; quando o limite for atingido, o próprio Moodle a recusará.

O SEB exibe o controle de saída durante toda a prova. Para sair por ele, é necessário informar a senha `12334`. A saída encerra a tentativa atual pela mesma regra acima.

O evento nativo `attempt_submitted` confirma a entrega antes de mudar o acompanhamento para `finished`. Abrir o resumo ou chamar `quit.php` não confirma entrega. A página de resultado navega para a URL HTTPS exata configurada em `quitURL`, com `quitURLConfirm=false` e `quitURLRestart=false`. O SEB intercepta esse endereço para encerrar; não é usado um protocolo inventado `seb://quit`. Referência: [especificação oficial das chaves SEB](https://www.safeexambrowser.org/developer/documents/SEB-Specification-ConfigKeys.pdf).

A página de abertura consulta um estado associado à conta e à sessão original e redireciona para `/course/view.php?id=...` em HTTPS após entrega ou encerramento. Isso mantém a conta do navegador e a sessão SEB separadas. Se a página original for fechada, o servidor não consegue reabri-la automaticamente.

A suíte HTTP também cobre reabertura imediata, encerramento e criação da tentativa seguinte, navegação com permissão de uso único, aviso atrasado da página anterior e retorno HTTPS ao curso correto. A saída física do aplicativo e o foco do navegador precisam de teste com o SEB instalado.
