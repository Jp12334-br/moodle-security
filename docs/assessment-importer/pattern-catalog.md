# Catálogo de padrões

Os catálogos em `app/patterns.py` separam português e inglês. O léxico usa normalização de caixa e acentos para reconhecer sinais. Preserva a grafia original dos trechos que compõem a questão.

- Cabeçalhos por número ou ordinal, incluindo “Pergunta 1”, “Primeira pergunta” e “1 -”.
- Perguntas isoladas com interrogativos, comandos de redação e frases de verdadeiro/falso.
- Alternativas com letras, delimitadores, marcas X e formulários com caixas em branco.
- Gabaritos locais, listas por número, todas corretas e declarações de correção por letra.
- Pontuações locais, associadas por número ou ordinal, globais e exceções.
- Comandos de contexto, legendas e listas com marcadores.

Adicione cada variante à regra correspondente e crie um teste que preserve o conteúdo de origem e a precedência das regras.
- Uma linha física de texto ou PDF pode conter vários títulos de questões, alternativas consecutivas como `A) ... B) ...` e gabaritos. Os fragmentos conservam a página, a linha e os estilos do trecho de origem. A opção automática usa os padrões do próprio documento para selecionar português ou inglês.
