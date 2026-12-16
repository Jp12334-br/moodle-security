from dataclasses import dataclass
from enum import StrEnum
import re

from .models import ContentBlock
from .patterns import (ALT, ANSWER_VALUE, CATALOGS, INLINE_HEADINGS, INLINE_NUMBER, INLINE_OPTION, LIST, MARK,
                       NUMBER, REFERENCE_PREFIX, SIMPLE_QUESTION, Catalog, fold, pattern)


class Kind(StrEnum):
    QUESTION_START = "QUESTION_START"
    QUESTION_STATEMENT = "QUESTION_STATEMENT"
    ALTERNATIVE = "ALTERNATIVE"
    CORRECT_ANSWER = "CORRECT_ANSWER"
    INCORRECT_ANSWER = "INCORRECT_ANSWER"
    SCORE = "SCORE"
    TRUE_FALSE = "TRUE_FALSE"
    ESSAY = "ESSAY"
    IMAGE = "IMAGE"
    CAPTION = "CAPTION"
    REFERENCE = "REFERENCE"
    GLOBAL_INSTRUCTION = "GLOBAL_INSTRUCTION"
    ANSWER_KEY = "ANSWER_KEY"
    TEXT = "TEXT"
    UNKNOWN = "UNKNOWN"


@dataclass
class Token:
    kind: Kind
    block: ContentBlock
    number: int | None = None
    label: str | None = None
    marked: bool | None = None
    value: str = ""
    inline_score: str | None = None


def slice_block(block, start, end=None):
    end = len(block.text) if end is None else end
    runs = []
    offset = 0
    for run in block.runs:
        piece = run.text[max(0, start - offset):max(0, end - offset)]
        if piece:
            runs.append(run.model_copy(update={"text": piece}))
        offset += len(run.text)
    return block.model_copy(update={"text": block.text[start:end], "runs": runs})


def logical_blocks(block, language):
    """Separate structural markers inside one physical line, retaining its page and styles."""
    if block.type != "paragraph":
        yield block
        return
    text = block.text
    catalog = CATALOGS[language]
    key = re.compile(catalog.key.pattern.removeprefix("^").removesuffix("(.*)$"), re.I)
    normalized = fold(text)
    # Locate keys in normalized text only if normalization preserves character offsets.
    keys = list(key.finditer(normalized)) if len(normalized) == len(text) else []
    boundaries = {0, len(text)}
    key_index = 0
    for match in INLINE_HEADINGS[language].finditer(text):
        start = match.start()
        while key_index < len(keys) and keys[key_index].end() <= start:
            key_index += 1
        follows_key = (key_index and start - keys[key_index - 1].end() < 100
                       and ANSWER_VALUE.fullmatch(normalized[keys[key_index - 1].end():start].strip()))
        if start and (follows_key or not REFERENCE_PREFIX.search(text[max(0, start - 24):start])):
            boundaries.add(start)
    for match in keys:
        if (match.start() and not text[match.start()-1].isalnum()
                and not INLINE_HEADINGS[language].fullmatch(text[:match.start()].strip(" .:—–-"))):
            boundaries.add(match.start())
    # Require a sequence before treating bare numbers or letters as inline headings.
    sections = sorted(boundaries)
    for start, end in zip(sections, sections[1:]):
        part = text[start:end]
        if catalog.key.match(fold(part)):
            continue
        if (not INLINE_HEADINGS[language].search(part) and not ALT.match(part)
                and not INLINE_OPTION.search(part) and not SIMPLE_QUESTION.match(part)):
            for stop in re.finditer(r"[.!?]\s+", part):
                tail = fold(part[stop.end():stop.end() + 50])
                if catalog.imperative.match(tail) or catalog.interrogative.match(tail):
                    boundaries.add(start + stop.end())
        numbers = list(INLINE_NUMBER.finditer(part))
        if len(numbers) >= 2 and numbers[0].start() == 0 and all(
                int(b[1]) == int(a[1]) + 1 for a, b in zip(numbers, numbers[1:])):
            boundaries.update(start + match.start() for match in numbers)
    sections = sorted(boundaries)
    for start, end in zip(sections, sections[1:]):
        part = text[start:end]
        if catalog.key.match(fold(part)):
            continue
        options = list(INLINE_OPTION.finditer(part))
        letters = [(m[1] or m[2]).lower() for m in options]
        if len(letters) >= 2 and letters == list("abcdefghijklmnopqrstuvwxyz"[:len(letters)]):
            boundaries.update(start + match.start() for match in options)
    if len(boundaries) == 2:
        yield block
        return
    cuts = sorted(boundaries)
    for start, end in zip(cuts, cuts[1:]):
        while end > start and text[end - 1].isspace():
            end -= 1
        if start < end:
            part = slice_block(block, start, end)
            part.source = block.source.model_copy(update={
                "id": f"{block.source.id}s{start}", "fragment": part.text,
            })
            yield part


def lex(block, catalog: Catalog):  # noqa: PLR0911
    if block.type == "image":
        return Token(Kind.IMAGE, block)
    original = block.text
    line = fold(original)
    if len(line) != len(original):  # Casefold expansion makes slicing by index ambiguous.
        line = original.lower()
    key = catalog.key.match(line)
    if key:
        return Token(Kind.ANSWER_KEY, block, value=key[1])
    if catalog.all.fullmatch(line):
        return Token(Kind.CORRECT_ANSWER, block, value="*")
    for rule, kind in ((catalog.right, Kind.CORRECT_ANSWER), (catalog.wrong, Kind.INCORRECT_ANSWER)):
        if found := rule.fullmatch(line):
            return Token(kind, block, value=found[1])
    ordinals = "|".join(catalog.ordinals)
    ref = rf"(?:a\s+|the\s+)?(?:(?P<ord>{ordinals})\s+(?:{catalog.question})|(?:{catalog.question})\s+(?P<num>\d{{1,4}}))"
    keyed_ref = pattern(rf"^(?:gabarito\s+d[aeo]\s+|answer\s+(?:key\s+)?(?:for\s+)?)"
                        rf"{ref}\s*[:=—–-]\s*(?P<answer>.+)$").fullmatch(line)
    if keyed_ref:
        number = catalog.ordinals.get(keyed_ref["ord"]) if keyed_ref["ord"] else int(keyed_ref["num"])
        return Token(Kind.ANSWER_KEY, block, number=number, value=keyed_ref["answer"])
    if catalog.global_score.match(line):
        return Token(Kind.GLOBAL_INSTRUCTION, block, value=line)
    referenced = pattern(rf"^{ref}\s*[,]?\s*(?:{catalog.individual_score})\s*({NUMBER})").match(line)
    if referenced:
        number = catalog.ordinals.get(referenced["ord"]) if referenced["ord"] else int(referenced["num"])
        return Token(Kind.SCORE, block, number=number, value=referenced[3])
    unit = rf"(?:{catalog.point_name})"
    point = rf"(?:{catalog.individual_score})\s*({NUMBER})(?:\s*{unit})?|({NUMBER})\s*{unit}"
    local = pattern(rf"^[([]?\s*(?:{point})\s*[)\].]?\s*$").fullmatch(line)
    if local:
        return Token(Kind.SCORE, block, value=next(value for value in local.groups() if value))
    if catalog.caption.match(line):
        return Token(Kind.CAPTION, block.model_copy(update={"type": "caption"}))
    bare_mark = MARK.match(line)
    alt = ALT.match(line) if not bare_mark else None
    offset = alt.end() if alt else 0
    mark = bare_mark or MARK.match(line[offset:])
    if alt or mark:
        start = offset + mark.end() if mark else offset
        label = next((value.upper() for value in alt.groups() if value), None) if alt else None
        marked = any(bool(v.strip()) for v in mark.groups() if v is not None) if mark else None
        return Token(Kind.ALTERNATIVE, slice_block(block, start), label=label, marked=marked)
    header = pattern(rf"^(?:{ref})\b\s*[).:—–-]?\s*").match(line)
    number = None
    start = 0
    if header:
        number = catalog.ordinals.get(header["ord"]) if header["ord"] else int(header["num"])
        start = header.end()
        if nested := catalog.key.match(line[start:]):
            return Token(Kind.ANSWER_KEY, block, number=number, value=nested[1])
    elif header := SIMPLE_QUESTION.match(line):
        number = int(header[1])
        start = header.end()
    end = len(line)
    inline_score = None
    scored_tail = pattern(rf"\s*(?:[([]\s*(?:{point})\s*[)\]]|[.;]\s*(?:{catalog.individual_score})\s*({NUMBER})\s*{unit}?[.]?)\s*$").search(line[start:])
    if scored_tail:
        inline_score = next(value for value in scored_tail.groups() if value)
        end = start + scored_tail.start()
    body = line[start:end]
    if number is not None:
        kind = Kind.QUESTION_START
    elif catalog.truefalse.search(body):
        kind = Kind.TRUE_FALSE
    elif catalog.imperative.match(body):
        kind = Kind.ESSAY
    elif catalog.interrogative.match(body) or body.endswith("?"):
        kind = Kind.QUESTION_STATEMENT
    elif catalog.context.match(body):
        kind = Kind.REFERENCE
    elif LIST.match(body):
        kind = Kind.TEXT
        block = block.model_copy(update={"type": "list_item"})
        start = LIST.match(body).end()
    elif re.match(r"^(?:[\[{<>]|(?:ignore|sistema|system)\b)", body):
        kind = Kind.UNKNOWN
    else:
        kind = Kind.TEXT
    return Token(kind, slice_block(block, start, end), number=number, inline_score=inline_score)
