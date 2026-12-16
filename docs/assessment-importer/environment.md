# Ambiente do importador

O Dockerfile fixa o Moodle oficial no commit `28fdef85e7043c8dd758af8c1a146da1419db0d0`. Seu arquivo de versão declara Moodle 5.2.4+ (build 20261030, versão interna 2026042004.04). O checkout local não inclui o núcleo nem metadados Git. Apache e PHP 8.3 servem `public/`. PostgreSQL 16 e o diretório de dados usam volumes separados. O bootstrap local preserva o arquivo de ambiente e o entrypoint instala ou atualiza o Moodle antes de iniciar o Apache. O cron usa a mesma imagem e aguarda a prontidão do Moodle.

O build instala três extensões locais por COPY. Proctoring e sebsession são regras de acesso do questionário. exam_seb é um plugin local de preparação e validação do SEB. O importador é um plugin qbank instalado pelo mesmo mecanismo de descoberta e upgrade, com um serviço HTTP independente. Nenhum plugin existente é dependência do importador. O serviço é opcional para o funcionamento do Moodle.

[Versão fixada do Moodle](https://github.com/moodle/moodle/blob/28fdef85e7043c8dd758af8c1a146da1419db0d0/public/version.php) · [API de plugins qbank 5.2](https://moodledev.io/docs/5.2/apis/plugintypes/qbank)
