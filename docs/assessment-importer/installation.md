# Instalação no monorepositório

Em uma instalação nova, execute o bootstrap e a configuração HTTPS do [projeto](../../README.md). Em uma instalação existente, preserve o `.env` e os volumes. Defina um token aleatório no ambiente usado pelo Compose ou acrescente a variável ao arquivo local sem modificar as demais configurações.

```powershell
$env:ASSESSMENT_TOKEN = ([guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N'))
docker compose config --quiet
docker compose up -d --build --wait
docker compose ps
```

O token definido dessa forma vale para a sessão atual do PowerShell. Para subir novamente em outra sessão, persista a configuração de forma segura. Abra um banco de questões do curso e selecione **Importador inteligente de avaliações**. Escolha o idioma do documento e envie uma entrada. Na revisão, selecione uma categoria do banco atual. O questionário opcional é criado oculto na seção do banco. Confira as configurações e publique pela interface normal do Moodle quando desejar.

Use `docker compose stop assessment-engine` para desligar somente o motor. Use `docker compose stop` para desligar a instalação e preservar os volumes. Para instalação independente, atualização ou desinstalação, consulte o [README do plugin](../../plugins/question/bank/assessmentimporter/README.md).
