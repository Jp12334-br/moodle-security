# Versionamento

A versão pública inicial é 0.1.0. O plugin usa o inteiro Moodle 2026120100. Aumente-o a cada migração ou atualização que exija o upgrade do Moodle. O contrato tem versão própria, 1.0.0.

Use `main` para código integrável e branches curtas por funcionalidade ou correção. Use Conventional Commits e tags independentes quando houver repositórios separados. No monorepositório, tags futuras podem ter os prefixos `qbank-assessmentimporter/` e `assessment-engine/`. Faça a extração a partir dos arquivos rastreados nos subdiretórios de cada componente, com histórico filtrado quando houver Git. Evite incluir .env, dumps, volumes, certificados e dependências dos demais plugins. O diretório recebido não tem metadados Git.
