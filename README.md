# Moodle Security

O ambiente reúne Moodle, PostgreSQL e os componentes abaixo. Para executar a instalação completa, clone este repositório e siga **Iniciar no Windows**. Para trabalhar em um componente isolado, abra o repositório correspondente.

| Componente | Repositório |
| --- | --- |
| Supervisão de provas por webcam | [moodle-quizaccess-proctoring](https://github.com/Jp12334-br/moodle-quizaccess-proctoring) |
| Importador de provas para o Moodle | [moodle-qbank-assessmentimporter](https://github.com/Jp12334-br/moodle-qbank-assessmentimporter) |
| Motor de interpretação de provas | [assessment-engine](https://github.com/Jp12334-br/assessment-engine) |
| Preparação de provas com Safe Exam Browser | [moodle-local-exam-seb](https://github.com/Jp12334-br/moodle-local-exam-seb) |
| Controle de sessão da prova | [moodle-quizaccess-sebsession](https://github.com/Jp12334-br/moodle-quizaccess-sebsession) |

**Como uma prova chega ao aluno.** O motor interpreta a avaliação enviada pelo professor. No importador, o professor revisa as questões, confirma a importação e pode criar um questionário oculto. Antes de disponibilizá-lo, configura a supervisão e o Safe Exam Browser conforme as regras da prova.

Abra a [documentação em HTML](docs/index.html) no navegador para consultar a arquitetura, os guias de operação e os testes.

Para apresentar a aplicação, consulte o [guia de criação de provas, detecção de objetos e boletim](docs/avaliacao-e-proctoring.md).

Instalação independente de Moodle 5.2, PostgreSQL 16 e plugin `quizaccess_proctoring` 1.8.2. O código do núcleo é obtido do repositório oficial no build, fixado no commit indicado no Dockerfile. O plugin é uma cópia local, sem submódulo privado.

## Iniciar no Windows

Abra o Docker Desktop no modo Linux e execute nesta pasta:

```powershell
powershell -ExecutionPolicy Bypass -File ./scripts/init.ps1
docker compose config --quiet
docker compose build
powershell -ExecutionPolicy Bypass -File ./scripts/setup-https.ps1
docker compose up -d --wait
powershell -ExecutionPolicy Bypass -File ./scripts/install-seb.ps1
docker compose logs -f moodle
```

Abra https://localhost:8443. Usuário `admin`; a senha está no `.env` gerado localmente. Não publique esse arquivo. A primeira inicialização instala o banco e o plugin; aguarde o serviço ficar saudável. O script HTTPS gera um certificado exclusivo para localhost e solicita a confirmação de confiança do Windows para o usuário atual. Confirme o aviso antes de abrir no SEB. Para mudar a porta HTTPS, use `setup-https.ps1 -Port PORTA` antes da instalação.

```powershell
docker compose ps
docker compose exec --user www-data moodle php /opt/moodle/verify.php
docker compose exec --user www-data moodle php /var/www/html/admin/cli/checks.php
docker compose stop
```

`stop` preserva os dados. Os volumes `database` e `moodledata` devem ser copiados juntos para backup. Atualizações da imagem executam as migrações na inicialização; faça backup antes de atualizar.

## Configurar e verificar o proctoring

1. Entre como administrador e consulte Administração do site → Plugins → Restrições de acesso ao questionário → Proctoring.
2. Crie curso, aluno e questionário com uma questão. Ative o proctoring em Restrições extras nas tentativas; habilite captura de documento apenas se necessária.
3. Entre como aluno em outro perfil do navegador, autorize a câmera e inicie uma tentativa. Teste também a recusa de permissão, a captura exigida e os registros de ocorrência.
4. Entre como professor e consulte o relatório do plugin. Confira o manual de instruções e a execução do serviço `cron`.

A instalação não ativa monitoramento em todos os questionários automaticamente. O reconhecimento por serviço externo permanece desativado inicialmente e não inclui chave de API. O Moodle hospeda os modelos usados pelo proctoring. Consulte o [guia de pré-verificação e aquecimento](docs/proctoring-preflight.md) para preparar a webcam, interpretar os avisos e testar o carregamento.

### Detectar celulares e livros

1. Atualize a instalação com `docker compose up -d --build --wait`. O build baixa e verifica o YOLO11n e o ONNX Runtime Web. Durante a prova, o navegador carrega esses arquivos pelo próprio Moodle.
2. Em **Editar configurações → Restrições extras nas tentativas → Proctoring**, ative o proctoring e selecione **Padrão (65%)** em **Detecção de celulares** ou **Detecção de livros**, conforme as regras da prova. As duas opções começam desativadas.
3. Em uma tentativa de teste no SEB, mantenha o objeto visível por alguns segundos. Consulte o relatório do aluno para conferir a foto, o contorno do objeto, o ID da tentativa e a confiança do modelo. Retire o objeto por pelo menos 12 segundos e teste uma nova aparição.

O detector usa a webcam existente. Durante a prova, o YOLO faz no máximo uma leitura a cada quatro segundos. Três leituras consecutivas com a mesma classe e caixas sobrepostas confirmam a aparição, que vale três strikes em um único registro para revisão. Esses strikes não somam no contador que aciona a suspensão facial. Os arquivos de licença estão em `proctoring/thirdpartylibs/object_detection/`.

O acesso local usa `localhost`, aceito pelos navegadores para câmera. Para acesso por outros computadores, configure domínio, HTTPS e proxy, ajuste `MOODLE_URL` e `MOODLE_SSL_PROXY`, e altere conscientemente a publicação da porta, limitada a 127.0.0.1 por padrão.

## Escopo e licenças

Não importa contas, cursos, banco exportado, fotos, documentos pessoais, tokens, imagens institucionais ou integração de portal. Usa login nativo Moodle e tema padrão. O Safe Exam Browser nativo é complementado pelos plugins local_exam_seb e quizaccess_sebsession, responsáveis pela preparação e pelo controle da sessão da prova.

Os avisos legais originais de autoria e as licenças de terceiros foram preservados em comentários do código. Referências de atribuição não aparecem na interface ou nos manuais.

Consulte `docs/analise.md` e `docs/validacao.md` para funcionamento, decisões e limites da verificação.

## Importar avaliações no banco de questões

O Intelligent Assessment Importer interpreta texto ou PDF com um motor separado e permite revisar as questões, imagens e pontuações antes de importá-las. Também exporta Moodle XML e pode criar um questionário oculto. Consulte o [guia de instalação do importador](docs/assessment-importer/installation.md) para configurar a comunicação entre os serviços.

## Acesso e login

O endereço principal é https://localhost:8443/login/index.php. Os caminhos antigos iniciados por /moodle são redirecionados para a raiz. A instalação usa o usuário admin e a senha MOODLE_ADMIN_PASSWORD do .env desta pasta; contas do ambiente anterior não são importadas. O cookie de sessão tem nome próprio para evitar conflito com outros ambientes Moodle em localhost.

## Safe Exam Browser

O curso mostra download e manual quando tiver ao menos um questionário configurado para exigir SEB. Na edição do questionário, escolha o uso de modelo no campo Safe Exam Browser; o modelo gerenciado é aplicado automaticamente às provas sem tentativas. O proctoring é configurado separadamente em Restrições extras nas tentativas.

O aluno baixa e instala o SEB 3.10.2.920, executa o Teste Rápido, volta ao curso e abre a avaliação pelo botão Iniciar a avaliação. O SEB recebe automaticamente uma sessão da mesma conta já conectada no navegador; depois o aluno autoriza a câmera e faz a captura de documento se exigida. A preparação tem validade de 30 dias para a conta; a prova continua exigindo o SEB pelo controle nativo em cada acesso.

Para preparar o download em uma instalação nova, execute uma vez, depois de subir o ambiente:

```powershell
powershell -ExecutionPolicy Bypass -File ./scripts/install-seb.ps1
```

O script baixa o instalador oficial, verifica tamanho e SHA-256 e importa no armazenamento persistente do Moodle. Também aceita -File com um arquivo já baixado. Não executa nem instala o SEB no computador. Na instalação atual o pacote já foi importado.

Leia docs/seb.md para operação, testes e política de tentativas interrompidas.

## Acesso restrito e login integrado no SEB

Entre no Moodle pelo navegador e use Iniciar a avaliação na página de preparação. O SEB abre com a mesma conta automaticamente, sem pedir novamente usuário e senha. O link é temporário e de uso único; se expirar, volte ao navegador e gere outro pelo botão.

Provas com SEB habilitado só exibem conteúdo, tentativas, resumo e revisão quando a requisição traz o cliente e a configuração SEB válidos. O navegador comum é direcionado à preparação. A restrição inclui pré-visualizações de administradores; edição e gestão do questionário continuam disponíveis.

Para executar os testes HTTP de acesso, login integrado e entrega de respostas com aluno temporário:

```powershell
powershell -ExecutionPolicy Bypass -File ./tests/integration/run.ps1
```

Os testes simulam os cabeçalhos do SEB e não abrem o aplicativo Windows. Detalhes e limites em docs/seb.md.

## Encerramento da prova

Provas com SEB não oferecem retomar tentativa. Fechar, sair, recarregar ou reabrir encerra a tentativa atual; sem aviso de fechamento, a falta de heartbeat é detectada após mais de 30 segundos. A navegação normal entre questões e resumo continua permitida. Se o questionário aceitar mais tentativas, o aluno poderá iniciar a próxima; o limite é o configurado pelo professor. O SEB disponibiliza saída a qualquer momento, protegida pela senha `12334`.

Abrir o resumo não entrega a prova. Somente a confirmação de envio pelo Moodle marca a entrega e encaminha o SEB à `quitURL` HTTPS configurada. Mantenha aberta a página do navegador usada para iniciar a avaliação: ela acompanha o resultado e volta ao curso correspondente em HTTPS. Se essa página for fechada, não há como forçar a reabertura do navegador pelo servidor.

O certificado e a chave locais ficam em `.tls/`, fora da imagem e ignorados pelo Git. Para uso em rede, substitua o certificado local por um certificado válido para o domínio e ajuste a configuração do servidor.
