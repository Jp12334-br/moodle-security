# Análise técnica

## Moodle

A imagem original combina Ubuntu 24.04, Apache, PHP 8.3 e PostgreSQL. O Moodle 5.2 usa `public/` como raiz web; `config.php` e o CLI ficam acima dela. O bootstrap instala o banco vazio, executa upgrades e aplica configurações específicas. A composição anterior conectava também portal, gerenciamento e provedor de identidade.

As extensões locais implementavam serviços para cursos e usuários, sincronização com portal, identidade visual e configuração de Safe Exam Browser. A imagem nova usa login nativo e endereço na raiz. Inclui proctoring e, agora, as extensões de preparação SEB e controle de sessão, com identificadores neutros. Serviços de portal e identidade visual institucional permanecem fora desta instalação.

## Proctoring

É uma regra de acesso do módulo quiz, não um servidor independente. `rule.php` adiciona os controles por questionário e os passos anteriores à tentativa; `amd/src/` e `amd/build/` contêm interface e captura. `db/services.php` registra endpoints AJAX implementados em `classes/external.php`. O banco define configurações por questionário, capturas com documento, ocorrências e imagens faciais. Arquivos são gerenciados pelo File API; algumas capturas também são representadas em campos textuais do banco.

Nesta revisão, `send_camshot` descarta quadros normais de tipo 1 e persiste ocorrências confirmadas. Não se deve interpretar o README upstream como garantia de gravação contínua de todas as imagens. A captura de documento exige inscrição/permissão, verifica o questionário e, se houver tentativa identificada, confere aluno e vínculo. A captura anterior à tentativa usa identificador zero e é vinculada posteriormente. Os relatórios e tarefas de limpeza pertencem ao próprio plugin.

O plugin consulta o SEB nativo quando disponível e não depende das extensões locais retiradas. A detecção no navegador e a comparação de identidade por API externa são funções diferentes; esta última exige configuração adicional e permanece desligada inicialmente.

## Decisões de integração

Uma única imagem contém núcleo e plugin, evitando diretórios montados que ocultem o código durante o deploy. Banco e dados persistem em volumes. O banco deve estar saudável antes do bootstrap. O cron só inicia depois que o Moodle termina instalação e responde via HTTP, usa a mesma imagem e volumes e não executa upgrades. O bootstrap interrompe a inicialização em caso de erro e só então sinaliza prontidão.

Credenciais novas são geradas pelo script local. Nenhum arquivo de configuração de ambiente anterior é copiado. A origem privada e metadados Git não acompanham a cópia. Textos e manuais foram adaptados ao Moodle; atribuições legais permanecem intactas.

## Limites

Esta análise cobre arquitetura, bootstrap e fluxos principais, não constitui auditoria integral de segurança. A validação de navegador deve incluir permissões, vínculo curso/questionário, limites de tamanho das imagens, autorização dos relatórios, retenção e exclusão. A configuração de produção exige HTTPS, backup e política de tratamento dos dados capturados.

Requisitos de versão conferidos na documentação oficial: https://moodledev.io/general/releases/5.2 (PHP 8.3+, PostgreSQL 16+, max_input_vars 5000).

O Apache reescreve caminhos inexistentes para r.php, inclusive rotas terminadas em .php. A porta pública local também é atendida internamente para os autotestes do Moodle. O cron é habilitado uma única vez no bootstrap, preservando alterações administrativas posteriores. Referência: https://docs.moodle.org/502/en/Configuring_the_Router
