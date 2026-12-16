# API

`GET /health` devolve `{"status":"ok"}` para a sonda do contêiner. `POST /v1/interpret` exige `Authorization: Bearer <token>` e JSON. Envie `text` ou `pdf` em Base64, junto dos campos opcionais `title`, `language` e `allow_fallback`. O campo `language` aceita `auto`, `pt_br` e `en`. O campo `allow_fallback` começa desativado.

Respostas incluem 200 para avaliação validada, 401 para autenticação inválida, 408 para leitura do corpo expirada, 413 para corpo além do limite, 415 para formato de corpo inválido, 422 para dados ou documento inválidos e 503 para capacidade ocupada. Erros retornam códigos sem o texto enviado.
