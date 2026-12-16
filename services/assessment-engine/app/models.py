"""Versioned transport model. Geometry uses PDF points from the top left."""
from typing import Literal

from pydantic import BaseModel, ConfigDict, Field


class Model(BaseModel):
    model_config = ConfigDict(extra="forbid", allow_inf_nan=False)


class SourceReference(Model):
    id: str
    page: int | None = None
    line: int | None = None
    bbox: tuple[float, float, float, float] | None = None
    fragment: str = ""


class StyleRun(Model):
    text: str
    bold: bool = False
    italic: bool = False


class ContentBlock(Model):
    type: Literal["paragraph", "list_item", "caption", "image"]
    text: str = ""
    asset_id: str | None = None
    runs: list[StyleRun] = Field(default_factory=list)
    source: SourceReference


class ImageAsset(Model):
    id: str
    mime: Literal["image/png"] = "image/png"
    data: str
    width: int
    height: int
    source: SourceReference


class InterpretationIssue(Model):
    code: str
    severity: Literal["info", "review", "conflict"] = "review"
    source: SourceReference | None = None
    asset_id: str | None = None
    suggestion: Literal["statement", "instruction", "caption", "reference"] | None = None
    suggested_question: int | None = None


class Alternative(Model):
    id: str
    content: list[ContentBlock]
    correct: bool | None = None


class Question(Model):
    id: str
    number: int
    number_explicit: bool
    title: str
    type: Literal["multichoice", "truefalse", "essay"]
    score: float = Field(default=0, ge=0, le=10000)
    score_explicit: bool = False
    score_source: SourceReference | None = None
    multiple_answers: bool = False
    content: list[ContentBlock] = Field(default_factory=list)
    alternatives: list[Alternative] = Field(default_factory=list)
    true_answer: bool | None = None
    provisional_correct: list[str] = Field(default_factory=list)
    answer_key_explicit: bool = False
    answer_sources: list[SourceReference] = Field(default_factory=list)
    interpretation_method: Literal["rule_based", "hybrid"] = "rule_based"
    requires_review: bool = False
    issues: list[InterpretationIssue] = Field(default_factory=list)


class Assessment(Model):
    title: str
    questions: list[Question] = Field(default_factory=list)
    assets: list[ImageAsset] = Field(default_factory=list)
    context: list[ContentBlock] = Field(default_factory=list)
    issues: list[InterpretationIssue] = Field(default_factory=list)


class Metrics(Model):
    recognized_questions: int
    unresolved_fragments: int
    deterministic_questions: int
    fallback_candidates: int
    fallback_called: bool
    pending_issues: int
    milliseconds: int


class ProcessingResult(Model):
    schema_version: Literal["1.0.0"] = "1.0.0"
    assessment: Assessment
    metrics: Metrics
