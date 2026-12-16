# Fallback de IA

O motor envia até oito trechos ambíguos de até 500 caracteres, mais texto vizinho limitado. A solicitação exige consentimento no formulário e que a administração ative a opção do plugin. A resposta JSON usa IDs enviados e classificações de enunciado, instrução, legenda ou referência. Para referências ambíguas, o modelo pode sugerir um ID de questão já reconhecida. A revisão mostra a sugestão antes da decisão do professor. A IA não grava questões, notas ou gabaritos.

Configure `ASSESSMENT_AI_PROVIDER` com `ollama` ou `openai`. Configure `ASSESSMENT_AI_URL` e `ASSESSMENT_AI_MODEL`. Use HTTPS e `ASSESSMENT_AI_KEY` no provedor compatível com OpenAI. O subsistema nativo de IA do Moodle oferece provedores e placements. Como a seleção de trechos acontece no serviço externo e o contrato aceita apenas classificações, a integração nativa fica para uma adaptação futura. As implementações atuais operam com texto.

[API de IA do Moodle 5.2](https://moodledev.io/docs/5.2/apis/plugintypes/ai)
