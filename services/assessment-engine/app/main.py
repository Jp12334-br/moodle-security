"""Authenticated and bounded HTTP transport."""
import base64
import binascii
from functools import partial
import hmac
import os
import subprocess
import sys
import threading
from time import monotonic
from typing import Literal

import anyio
from fastapi import FastAPI, HTTPException, Request
from pydantic import Field, ValidationError, model_validator

from . import config
from .extract import Extraction, ExtractionError, extract_text
from .fallback import apply_fallback, configured_provider
from .interpret import interpret, normalize
from .lexer import logical_blocks
from .models import Metrics, Model, ProcessingResult
from .patterns import CATALOGS, document_language
from .worker import Output

app = FastAPI(title="Assessment Engine", version="0.1.1", docs_url=None, redoc_url=None, openapi_url=None)
capacity = threading.BoundedSemaphore(2)
MAX_BODY = config.MAX_PDF * 4 // 3 + 300_000
WORKER_ERRORS = {"invalid_pdf", "page_limit", "page_dimensions", "text_limit"}


class Submission(Model):
    text: str | None = Field(None, max_length=config.MAX_TEXT)
    pdf: str | None = Field(None, max_length=(config.MAX_PDF + 2) // 3 * 4)
    language: Literal["auto", "pt_br", "en"] = "pt_br"
    title: str = Field("", max_length=200)
    allow_fallback: bool = False

    @model_validator(mode="after")
    def single_input(self):
        if bool(self.text and self.text.strip()) == bool(self.pdf):
            raise ValueError("Exactly one input is required")
        return self


def isolated_pdf(data):
    env = {key: value for key, value in os.environ.items() if key.startswith(
        ("ASSESSMENT_MAX_", "LC_")) or key.upper() in {"SYSTEMROOT", "WINDIR", "PATH", "LANG"}}
    env["PYTHONUTF8"] = "1"
    try:
        process = subprocess.run([sys.executable, "-m", "app.worker"], input=data,
                                 env=env, capture_output=True, timeout=config.TIMEOUT, check=False)
    except subprocess.TimeoutExpired as exc:
        raise ExtractionError("processing_timeout") from exc
    except OSError as exc:
        raise ExtractionError("processing_unavailable") from exc
    if process.returncode:
        error = process.stderr.decode(errors="replace")
        raise ExtractionError(error if error in WORKER_ERRORS else "invalid_pdf")
    output = Output.model_validate_json(process.stdout)
    return Extraction(output.blocks, output.assets, output.issues)


def process(submission):
    start = monotonic()
    if submission.pdf:
        try:
            payload = base64.b64decode(submission.pdf, validate=True)
        except (ValueError, binascii.Error) as exc:
            raise ExtractionError("invalid_pdf") from exc
        extracted = isolated_pdf(payload)
    else:
        extracted = extract_text(submission.text or "")
    language = document_language(extracted.blocks) if submission.language == "auto" else submission.language
    extracted.blocks = [part for block in extracted.blocks for part in logical_blocks(block, language)]
    assessment = interpret(extracted, CATALOGS[language], submission.title)
    provider_factory = configured_provider if submission.allow_fallback else None
    candidates, called = apply_fallback(assessment, provider_factory, extracted.blocks)
    normalize(assessment)
    issues = assessment.issues + [issue_ for q in assessment.questions for issue_ in q.issues]
    metrics = Metrics(recognized_questions=len(assessment.questions),
                      unresolved_fragments=sum(i.code in {"unknown_fragment", "unknown_key", "unknown_score",
                                                         "unresolved_reference"} for i in issues),
                      deterministic_questions=len(assessment.questions),
                      fallback_candidates=candidates, fallback_called=called,
                      pending_issues=sum(i.severity != "info" or i.code == "missing_key" for i in issues),
                      milliseconds=round((monotonic() - start) * 1000))
    return ProcessingResult(assessment=assessment, metrics=metrics)


@app.get("/health")
def health():
    return {"status": "ok"}


@app.post("/v1/interpret", response_model=ProcessingResult)
async def interpret_request(request: Request):
    secret = os.getenv("ASSESSMENT_TOKEN", "")
    supplied = request.headers.get("authorization", "").encode()
    if len(secret) < 32 or not hmac.compare_digest(supplied, f"Bearer {secret}".encode()):
        raise HTTPException(401, "unauthorized")
    if not capacity.acquire(blocking=False):
        raise HTTPException(503, "processing_busy")
    try:
        if request.headers.get("content-type", "").split(";")[0].lower() != "application/json":
            raise HTTPException(415, "invalid_content_type")
        body = bytearray()
        try:
            with anyio.fail_after(10):
                async for chunk in request.stream():
                    if len(body) + len(chunk) > MAX_BODY:
                        raise HTTPException(413, "input_limit")
                    body.extend(chunk)
        except TimeoutError:
            raise HTTPException(408, "processing_timeout") from None
        try:
            submission = Submission.model_validate_json(body)
        except ValidationError:
            raise HTTPException(422, "invalid_submission") from None
        try:
            return await anyio.to_thread.run_sync(partial(process, submission))
        except ExtractionError as exc:
            raise HTTPException(422, str(exc)) from None
    finally:
        capacity.release()
