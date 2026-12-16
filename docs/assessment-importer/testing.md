# Testes

```powershell
Set-Location services/assessment-engine
py -3.12 -m pip install -e '.[test]'
py -3.12 -m pytest -q
```

Use o ambiente PHPUnit do núcleo Moodle para executar `vendor/bin/phpunit --testsuite qbank_assessmentimporter_testsuite`. O teste ponta a ponta em `tests/assessment-importer/` usa uma instalação descartável com PostgreSQL e os dois serviços, sem chamar modelos pagos. Consulte o [README do teste](../../tests/assessment-importer/README.md).

Na validação da versão 0.1.0, 31 testes Python passaram. Em Moodle 5.2.4+ com PHP 8.3 e PostgreSQL 16, o teste HTTP confirmou acesso de professor e bloqueio de aluno, revisão obrigatória, XML, importação de texto e PDF, arquivos de imagem, pontuação zero, quiz oculto e continuidade do Moodle durante uma falha do motor. O lint do PHP e os testes existentes de SEB e proctoring passaram na configuração padrão. A verificação legada de SEB em `DEBUG_DEVELOPER` acusa uma comparação preexistente em coluna de texto.

A execução da suíte PHPUnit permanece pendente. A instalação isolada do ambiente de testes chegou a ser inicializada, mas o disco do host ficou sem espaço na tentativa com a seleção correta da suíte. O teste HTTP cobre a integração real com o Moodle independentemente dessa suíte.

O motor informa questões reconhecidas e determinísticas, fragmentos pendentes, candidatos e acionamento do fallback, avisos e latência. Execute `python -m app.evaluation resultado.json tests/fixtures/contextual-labels.json` com a saída da avaliação correspondente. O relatório compara os rótulos de questões, alternativas, gabaritos e imagens, e calcula acertos, itens extras, itens ausentes, precisão e revocação. A mesma ferramenta pode comparar resultados de outros modos que implementem o contrato. Um corpus maior e um pipeline exclusivamente LLM ficam para avaliação futura.
