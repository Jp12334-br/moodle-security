# Contrato 1.0.0

O modelo normativo é `ProcessingResult` em `app/models.py`. Use `ProcessingResult.model_json_schema()` para gerar JSON Schema. O resultado contém `schema_version`, `assessment` e `metrics`. Os objetos principais são `Assessment`, `Question`, `Alternative`, `ContentBlock`, `ImageAsset`, `SourceReference` e `InterpretationIssue`.

A origem inclui ID, fragmento, linha, página e caixa em pontos de PDF a partir do canto superior esquerdo quando disponíveis. Imagens usam PNG em Base64 e são referenciadas pelo identificador do ativo. Tipos iniciais de bloco são parágrafo, item de lista, imagem e legenda. `runs` descreve destaques de negrito e itálico. `score_explicit` e `answer_key_explicit` registram distinções do conteúdo de origem. Avisos levam um código, uma gravidade e a evidência disponível. Alterações incompatíveis exigem nova versão principal da API.
