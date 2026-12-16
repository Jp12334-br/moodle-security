# Motor de interpretação de provas

Serviço Python que lê uma prova existente em português ou inglês, identifica questões em texto ou PDF e devolve os resultados para revisão. O Moodle usa essa resposta para montar o questionário.

## Instalação e uso

Com Python 3.12, execute `python -m pip install -e ".[test]"`. Defina `ASSESSMENT_TOKEN` com um segredo aleatório de pelo menos 32 caracteres e inicie `uvicorn app.main:app --host 127.0.0.1 --port 8080 --no-access-log`. Use `GET /health` para conferir o serviço e `python -m pytest -q` para executar os testes.

Consulte os [guias do ambiente Moodle](https://github.com/Jp12334-br/moodle-security/tree/main/docs) para a instalação integrada e os testes.

## Referência técnica

An independent FastAPI service that interprets existing assessments. It reads text and image-bearing PDFs, reconstructs layout, applies language-specific rules, produces a validated intermediate model, and optionally asks an AI provider to classify ambiguous fragments for review. The service holds each request in memory and runs PDF extraction in a bounded child process. The Moodle plugin handles presentation and import.

## Run locally

Install Python 3.12, then run `python -m pip install -e '.[test]'` from this directory. Set `ASSESSMENT_TOKEN` to a random secret of at least 32 characters before starting the service. Run `uvicorn app.main:app --host 127.0.0.1 --port 8080 --no-access-log` or build the Docker image. The example environment file documents available settings. Docker's health check calls `GET /health`.

## Contract

Send authorized JSON to `POST /v1/interpret`. Use a bearer token and one of `text` or `pdf` (standard Base64). Optional fields include `language` (`auto`, `pt_br` or `en`), `title`, and `allow_fallback` (false by default). Success returns a versioned assessment and processing metrics. Use Pydantic's `ProcessingResult.model_json_schema()` for the normative response schema.

Set `ASSESSMENT_AI_PROVIDER=ollama` for Ollama or `openai` for an OpenAI-compatible chat endpoint. Set the base URL and model name. For a compatible external API use an HTTPS URL ending in the API base path, commonly `/v1`, and a key. Providers only receive excerpts and adjacent text after consent. The deterministic interpreter runs without provider configuration.

## Maintenance

Run `python -m pytest -q` from this directory. PDFs with no text layer require manual transcription in this release. See [contributing](CONTRIBUTING.md), [security](SECURITY.md), [third-party notices](THIRD_PARTY.md), and [release history](CHANGELOG.md).
