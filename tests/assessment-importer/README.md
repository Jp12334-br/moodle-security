# Teste integrado do importador

Execute em cópia descartável do Moodle com PostgreSQL, PHP e o motor. O teste cria um curso, interpreta texto e PDF, confere aprovação explícita, baixa XML e importa as quatro modalidades. Confere no Moodle a visibilidade do quiz, pesos, arquivos de imagem e retorno seguro para indisponibilidade do motor. As fixtures são sintéticas. O PDF entra pela área de rascunho Moodle que o filepicker normalmente prepara.

Após instalar o ambiente Python de testes, execute `powershell -ExecutionPolicy Bypass -File tests/assessment-importer/run.ps1 -Python .tmp/assessment-venv/Scripts/python.exe`. O script usa portas 19088 e 19443, um projeto Compose próprio, credenciais sintéticas e os certificados locais já construídos pelo projeto. O encerramento remove apenas os contêineres e os volumes de teste criados por essa execução.
