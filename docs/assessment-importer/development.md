# Desenvolvimento

Use PHP 8.3, Python 3.12 e os ambientes oficiais de testes do Moodle e do Pytest. Comece pelo [ambiente encontrado](environment.md) e pelo [AGENTS.md](../../AGENTS.md). Use as APIs de Moodle 5.2 para ler categorias, validar permissões e criar entidades.

No Python, `extract.py` reconstrói blocos, `patterns.py` mantém os padrões por idioma, `lexer.py` classifica tokens, `interpret.py` consolida a avaliação e `fallback.py` integra provedores opcionais. `main.py` delimita o transporte autenticado e delega o PDF ao `worker.py`. No Moodle, `draft` gerencia arquivos temporários, `review` aplica edições, `markup` e `moodle_xml` renderizam, e `importer` chama o núcleo.
