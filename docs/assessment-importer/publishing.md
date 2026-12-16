# Publicação

Execute `py -3.12 scripts/package-assessment.py .tmp/assessment-release` na raiz para gerar e verificar os dois ZIPs de código-fonte. O comando falha se os nomes de destino já existirem.

O Marketplace é a referência atual para novas submissões. Informe a compatibilidade testada, licença, instruções de instalação e remoção, necessidade do Assessment Engine e uso opcional de IA. Forneça um ambiente de demonstração com dados sintéticos. O ZIP deve conter um único diretório `assessmentimporter` e colocar `version.php` logo abaixo dele. Distribua o motor separadamente, com seus avisos de terceiros.

Antes da submissão, execute os verificadores de código e o teste do ZIP em um Moodle limpo, valide a matriz PostgreSQL/MySQL/MariaDB, conclua QA de acessibilidade, disponibilize código e canal de suporte, e confira os termos atuais do Marketplace. A documentação oficial de migração aponta para um guia externo que respondeu apenas com metadados na consulta. Confirme ali as condições vigentes de revisão para serviços externos antes da submissão.

[Moodle 5.2 Plugins FAQ](https://docs.moodle.org/502/en/Plugins_FAQ) · [Guia de submissão atual](https://moodle.atlassian.net/wiki/external/ODRhYjAyNTY4NDVmNGJlNjljN2ViMzkwYzdmYmIwMGI) · [Moodle Marketplace](https://marketplace.moodle.com/)
