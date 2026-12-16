# Testes de acesso e login integrado

Com o Docker Compose deste projeto saudável e Python 3 disponível pelo comando py, execute da raiz:

```powershell
powershell -ExecutionPolicy Bypass -File ./tests/integration/run.ps1
```

A suíte usa apenas a biblioteca padrão do Python. Cria curso, aluno e questões temporários pelas APIs do Moodle, testa negações e handoff, e entrega uma tentativa com a sessão recebida automaticamente. A limpeza usa as APIs do Moodle e remove metadados e cookies locais. Arquivos PHP auxiliares são copiados somente para /tmp do contêiner e não são endpoints web.

Estes testes alteram registros temporários no banco conectado. Execute no ambiente local de desenvolvimento. O SEB é simulado por cabeçalhos/configuração, sem executar o aplicativo Windows.
