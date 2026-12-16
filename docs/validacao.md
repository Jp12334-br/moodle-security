# Validação

Verificações concluídas nesta máquina:

- Docker Compose: configuração válida e imagem construída com sucesso.
- Composer: dependências de produção instaladas pelo lockfile.
- PHP: 37 arquivos do plugin e scripts CLI passaram na checagem de sintaxe; config.php também passou.
- Shell, JavaScript e configuração Apache: sintaxe válida.
- Inicializador: credenciais aleatórias novas; segunda execução preservou o arquivo .env.
- Revisão textual: sem referências operacionais antigas, domínio institucional ou repositório privado. Atribuições originais em avisos de copyright foram preservadas.
- Três manuais PDF regenerados: cinco páginas por idioma, extração textual e revisão visual das 15 páginas.
- Instalação inicial em banco vazio: concluída com sucesso.
- Reinicialização e recriação com os mesmos volumes: instalação preservada, sem reinstalação do banco.
- verify.php: versão, tabelas e configuração do proctoring confirmadas.
- admin/cli/checks.php: OK: All 'status' checks OK, incluindo o roteador.
- Página de login em http://localhost:8088/login/index.php: HTTP 200.
- PostgreSQL e Moodle: saudáveis; cron executando com Cron run completed correctly.

Não foram copiados banco exportado, dados de usuários, metadados Git ou arquivos de ambiente anteriores. O arquivo .env local contém apenas credenciais novas e está excluído do Git e do contexto Docker.

O teste completo de uma prova com webcam, recusa de permissão, captura de documento e inspeção de ocorrências deve ser feito no navegador conforme o README. A checagem de integração não substitui esses testes e não representa auditoria integral de segurança.

## Verificação de acesso e autenticação

O 404 foi reproduzido em /moodle/ e /moodle/login/index.php. A instalação está na raiz do endereço público. Foi adicionado redirecionamento dos caminhos antigos e definido um cookie de sessão exclusivo para evitar conflito com outros Moodles em localhost.

Teste HTTP com cookies e token do formulário, usando as credenciais locais sem expô-las nos logs: login autenticado com HTTP 200 e chegada ao painel /my/. Os caminhos /moodle/, /moodle/login/index.php e /moodle/my/ foram verificados após a alteração. O cookie exclusivo também foi confirmado. A conta admin está ativa com autenticação manual; a senha não foi alterada.

Na última checagem de status, o roteador passou. Houve avisos de intervalo do cron e fila de tarefas após as recriações dos contêineres; esses avisos não impediram o teste de login.

## Integração SEB restaurada

Foram migrados os plugins de preparação e sessão, com nomes neutros, manual novo e instalador oficial validado/importado. Os testes CLI e HTTP estão descritos em docs/seb.md. A validação HTTP realizou uma tentativa com captura de documento, salvamento e entrega até a revisão; os cabeçalhos SEB foram simulados, sem abertura do executável nativo. A captura física da webcam e o quiosque Windows não foram testados.

## Acesso exclusivo pelo SEB e sessão automática

Foram adicionados bloqueio de conteúdo fora do SEB, página de preparação e handoff autenticado de cinco minutos. O login cria sessão independente sem copiar senha/cookie da origem. A suíte HTTP simula clientes separados e cobre os casos positivos e negativos descritos em docs/seb.md, incluindo a entrega da prova usando a sessão recebida pelo handoff.

## Encerramento e HTTPS

O endereço principal passou para https://localhost:8443, com certificado exclusivo de localhost. Build, sintaxe PHP, configuração Apache e geração da configuração SEB foram verificados. A confiança no Windows depende da confirmação do aviso de importação pelo usuário; a suíte HTTP usa o certificado local explicitamente e não desativa a verificação TLS.

A integração confirma que resumo ainda é tentativa em andamento, que o envio definitivo gera o evento de entrega e que o navegador original recebe o estado final com a URL HTTPS do curso correspondente. A configuração nativa inclui quitURL exata, sem confirmação adicional e sem reiniciar o SEB. O teste de reabertura recusa URL repetida e POST de retomada, oculta nova abertura e mantém as respostas existentes sem inventar entrega.

A suíte também verifica a navegação legítima entre páginas, o descarte de aviso de fechamento atrasado e o bloqueio pelo aviso da página atual. Os cursos e usuários de teste são temporários e removidos pelas APIs do Moodle. O fechamento físico do aplicativo Windows não foi executado: esse passo requer o SEB instalado e o certificado confiável no computador.
