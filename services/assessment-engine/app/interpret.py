"""Stateful question assembly followed by detached references and normalization."""
from collections import Counter, defaultdict
import re

from .extract import Extraction, ExtractionError
from .lexer import Kind, Token, lex
from .models import Alternative, Assessment, ContentBlock, InterpretationIssue, Question, SourceReference
from .patterns import ANSWER_PAIR, ANSWER_VALUE, NUMBER, Catalog, fold


STARTS = {Kind.QUESTION_START, Kind.QUESTION_STATEMENT, Kind.TRUE_FALSE, Kind.ESSAY}
TRUE = {"v", "t", "verdadeiro", "true"}
FALSE = {"f", "falso", "false"}


def issue(target, code, source=None, severity="review", asset=None):
    entry = InterpretationIssue(code=code, source=source, severity=severity, asset_id=asset)
    target.issues.append(entry)


def score_value(value):
    number = float(value.replace(",", "."))
    return number if 0 <= number <= 10000 else None


def labels(value):
    return set(re.split(r"\s*(?:,|/|\+|&|\be\b|\band\b)\s*", value.strip(" .!").upper(), flags=re.I))


def apply_scores(assessment, catalog, entries, global_entries, by_number):
    defaults = []
    overrides = defaultdict(list)
    for token in global_entries:
        source = token.block.source
        line = token.value[catalog.global_score.match(token.value).end():]
        found = re.match(NUMBER, line)
        if not found:
            issue(assessment, "unknown_score", source)
            continue
        defaults.append((found[0], source))
        exception = re.search(rf"\b(?:{catalog.exception})\b(.*)", line)
        if exception:
            tail = exception[1]
            ordinals = "|".join(catalog.ordinals)
            regex = rf"(?:(?P<ord>{ordinals})|(?:{catalog.question})\s+(?P<num>\d+))\s*[,]?\s*(?:que\s+)?(?:{catalog.individual_score})\s*(?P<score>{NUMBER})"
            matches = list(re.finditer(regex, tail))
            if not matches:
                issue(assessment, "unknown_score", source)
            for match in matches:
                number = catalog.ordinals.get(match["ord"]) if match["ord"] else int(match["num"])
                if question := by_number(number, source):
                    overrides[question.id].append((match["score"], source))
    for target, token in entries:
        q = by_number(token.number, token.block.source) if token.number is not None else target
        if q:
            overrides[q.id].append((token.value, token.block.source))
        elif token.number is None:
            issue(assessment, "unresolved_reference", token.block.source)
    for q in assessment.questions:
        values = overrides.get(q.id, [])
        if not values:
            values = defaults
        if not values:
            continue
        normalized = [score_value(value) for value, _ in values]
        if None in normalized:
            issue(q, "invalid_score", values[-1][1])
        valid = [score for score in normalized if score is not None]
        if len(set(valid)) > 1:
            issue(q, "score_conflict", values[-1][1], "conflict")
        if valid:
            q.score, q.score_explicit = valid[0], True
            q.score_source = values[normalized.index(valid[0])][1]


def apply_answers(q, entries, marked, catalog):
    source = q.content[0].source if q.content else None
    if q.type == "essay":
        for _, _, ref in entries:
            issue(q, "unexpected_answer", ref)
        return
    sources = [ref for _, _, ref in entries]
    if q.type == "truefalse":
        answers = {True if value in TRUE else False for value, neg, _ in entries if not neg and value in TRUE | FALSE}
        if any(value not in TRUE | FALSE or neg for value, neg, _ in entries):
            issue(q, "invalid_key", sources[-1])
        if len(answers) > 1:
            issue(q, "key_conflict", sources[-1], "conflict")
        elif answers:
            q.true_answer = next(iter(answers))
            q.answer_key_explicit = True
        if not answers:
            issue(q, "missing_key", source, "info")
        q.answer_sources = sources
        return

    allowed = {alt.id for alt in q.alternatives}
    selected = {label for label, pair in marked.items() if pair[0] is True}
    rejected = {label for label, pair in marked.items() if pair[0] is False}
    sources.extend(pair[1] for pair in marked.values())
    groups = [selected] if selected else []
    for value, neg, ref in entries:
        group = allowed if value == "*" else labels(value)
        if group - allowed:
            issue(q, "invalid_key", ref)
        group = group & allowed
        if neg:
            rejected |= group
        elif group:
            groups.append(group)
    if any(group != groups[0] for group in groups[1:]) or any(group & rejected for group in groups):
        issue(q, "key_conflict", sources[-1], "conflict")
    if not groups:
        issue(q, "missing_key", source, "info")
    correct = groups[0] if groups else allowed
    q.answer_key_explicit = bool(groups)
    q.answer_sources = sources
    statement = " ".join(b.text for b in q.content)
    q.multiple_answers = len(correct) > 1 and bool(groups) or bool(catalog.multiple.search(fold(statement)))
    if groups:
        for alt in q.alternatives:
            alt.correct = alt.id in correct
    if len(q.alternatives) < 2:
        issue(q, "too_few_alternatives", source)


def associated_image(block, preceding, following):
    ref = block.source
    if not ref.bbox or not preceding or preceding.source.page != ref.page or not preceding.source.bbox:
        return False
    x, top, right, bottom = ref.bbox
    a, _, c, d = preceding.source.bbox
    if top < d - 20 or top - d > 150 or min(c, right) < max(a, x) - 140:
        return False
    if following and following.kind == Kind.ALTERNATIVE and following.block.source.page == ref.page:
        nextbox = following.block.source.bbox
        if nextbox and nextbox[1] - bottom + 6 < top - d:
            return False
    return True


def interpret(extraction: Extraction, catalog: Catalog, title=""):
    assessment = Assessment(title=title, assets=extraction.assets, issues=extraction.issues[:])
    tokens = [lex(block, catalog) for block in extraction.blocks]
    reserved = {t.number for t in tokens if t.number is not None and t.kind == Kind.QUESTION_START}
    seen = set()
    scores, globals_, detached, referenced_answers = [], [], [], []
    answer_entries = defaultdict(list)
    marks = defaultdict(dict)
    q, alt, previous, lastimage = None, None, None, None
    key_section = False
    for index, token in enumerate(tokens):
        kind, block = token.kind, token.block
        raw = fold(block.source.fragment).strip()
        if key_section and ANSWER_PAIR.match(raw) and not ANSWER_PAIR.sub("", raw).strip(" ,;.!:\t"):
            detached.append((raw, block.source))
        elif kind in STARTS and token.number is None and q and not q.content and not q.alternatives:
            q.content.append(block)
            if catalog.truefalse.search(fold(block.text)):
                q.type = "truefalse"
            if token.inline_score:
                scores.append((q, Token(Kind.SCORE, block, value=token.inline_score)))
            previous = block
        elif kind in STARTS:
            if len(assessment.questions) >= 50:
                raise ExtractionError("question_limit")
            num = token.number
            if num is None:
                num = next(i for i in range(1, 10001) if i not in seen and i not in reserved)
            qtype = "truefalse" if catalog.truefalse.search(fold(block.text)) else "essay"
            q = Question(id=f"q{len(assessment.questions) + 1}", number=num, number_explicit=token.number is not None,
                         title=block.text[:100], type=qtype, content=[block] if block.text else [])
            if num in seen:
                issue(q, "duplicate_number", block.source, "conflict")
            seen.add(num)
            assessment.questions.append(q)
            alt, lastimage, key_section = None, None, False
            if token.inline_score:
                scores.append((q, Token(Kind.SCORE, block, value=token.inline_score)))
            previous = block
        elif kind == Kind.ALTERNATIVE:
            if not q or key_section:
                issue(assessment, "orphan_alternative", block.source)
                continue
            if len(q.alternatives) >= 20:
                raise ExtractionError("alternative_limit")
            used = {a.id for a in q.alternatives}
            label = token.label or next(c for c in "ABCDEFGHIJKLMNOPQRSTUVWXYZ" if c not in used)
            if label in used:
                issue(q, "duplicate_alternative", block.source, "conflict")
                label = next(c for c in "ABCDEFGHIJKLMNOPQRSTUVWXYZ" if c not in used)
            if q.type == "truefalse" and fold(block.text) in TRUE | FALSE and not q.alternatives:
                if token.marked:
                    answer_entries[q.id].append((fold(block.text), False, block.source))
                previous = block
                continue
            alt = Alternative(id=label, content=[block] if block.text else [])
            q.alternatives.append(alt)
            q.type = "multichoice"
            if token.marked is not None:
                marks[q.id][label] = token.marked, block.source
            previous, lastimage = block, None
        elif kind in {Kind.CORRECT_ANSWER, Kind.INCORRECT_ANSWER, Kind.ANSWER_KEY}:
            if token.number is not None:
                referenced_answers.append(token)
            elif kind == Kind.ANSWER_KEY and (not token.value or re.match(r"\d", token.value)):
                key_section = True
                if token.value:
                    detached.append((token.value, block.source))
            elif q and (kind != Kind.ANSWER_KEY or ANSWER_VALUE.fullmatch(token.value)):
                answer_entries[q.id].append((token.value.rstrip(" .!"), kind == Kind.INCORRECT_ANSWER, block.source))
                alt = None
            else:
                issue(assessment, "unknown_key", block.source)
        elif kind == Kind.SCORE:
            scores.append((q, token))
            if token.number is not None:
                alt, previous = None, None
        elif kind == Kind.GLOBAL_INSTRUCTION:
            globals_.append(token)
            alt, previous = None, None
        elif kind == Kind.IMAGE:
            following = tokens[index + 1] if index + 1 < len(tokens) else None
            target = alt.content if alt else q.content if q else assessment.context
            if not key_section and associated_image(block, previous, following):
                target.append(block)
                lastimage = target
            else:
                issue(assessment, "unassigned_image", block.source, asset=block.asset_id)
                lastimage = None
            previous = block
        elif kind == Kind.CAPTION and lastimage and previous.source.page == block.source.page:
            lastimage.append(block)
            previous = block
        elif key_section and kind == Kind.TEXT and re.match(r"\d", fold(block.text)):
            detached.append((fold(block.text), block.source))
        elif kind == Kind.UNKNOWN or key_section:
            issue(assessment, "unknown_fragment", block.source)
        elif q:
            if kind == Kind.REFERENCE and alt:
                alt = None
            (alt.content if alt else q.content).append(block)
            previous, lastimage = block, None
        else:
            assessment.context.append(block)
            if kind == Kind.TEXT and len(block.text) < 100 and not assessment.title:
                assessment.title = block.text
            previous, lastimage = block, None

    counts = Counter(q.number for q in assessment.questions)
    indexed = {q.number: q for q in assessment.questions}

    def by_number(number, source):
        if counts[number] == 1:
            return indexed[number]
        issue(assessment, "unresolved_reference", source)
        return None

    for token in referenced_answers:
        ref = token.block.source
        if not ANSWER_VALUE.fullmatch(token.value):
            issue(assessment, "unknown_key", ref)
        elif target := by_number(token.number, ref):
            answer_entries[target.id].append((token.value.rstrip(" .!"), False, ref))
    for line, ref in detached:
        pairs = list(ANSWER_PAIR.finditer(line))
        remainder = ANSWER_PAIR.sub("", line)
        if not pairs or remainder.strip(" ,;.!:\t"):
            issue(assessment, "unknown_key", ref)
        for pair in pairs:
            if target := by_number(int(pair[1]), ref):
                answer_entries[target.id].append((pair[2].replace(" ", ""), False, ref))
    apply_scores(assessment, catalog, scores, globals_, by_number)
    for q in assessment.questions:
        source = q.content[0].source if q.content else None
        if not q.content or all(not b.text and not b.asset_id for b in q.content):
            issue(q, "empty_question", source)
        elif q.type == "essay":
            body = fold(" ".join(b.text for b in q.content))
            if catalog.interrogative.match(body) and re.search(r"\b(?:alternativas?|options?|choices?|assinale|selecione|marque)\b", body):
                issue(q, "missing_alternatives", source)
        if not q.title:
            q.title = next((b.text[:100] for b in q.content if b.text), f"Q{q.number}")
        apply_answers(q, answer_entries[q.id], marks[q.id], catalog)
        q.requires_review = any(entry.severity != "info" or entry.code == "missing_key" for entry in q.issues)
    if not assessment.questions:
        issue(assessment, "no_questions")
        for block in assessment.context[:8]:
            if block.text and not any(entry.source == block.source for entry in assessment.issues):
                issue(assessment, "unknown_fragment", block.source)
    return assessment


def normalize(assessment):
    """Apply business defaults to objective answers after optional fallback."""
    for question in assessment.questions:
        if question.answer_key_explicit:
            continue
        if question.type == "multichoice":
            for alternative in question.alternatives:
                alternative.correct = True
            question.provisional_correct = [alternative.id for alternative in question.alternatives]
        elif question.type == "truefalse":
            question.provisional_correct = ["true", "false"]
    return assessment
