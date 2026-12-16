"""Language-specific structures. Match normalized text and retain the original spans."""
import re
import unicodedata
from dataclasses import dataclass


def fold(text):
    return "".join(c for c in unicodedata.normalize("NFD", text.casefold()) if not unicodedata.combining(c))


def pattern(value):
    return re.compile(value, re.IGNORECASE)


PT_ORDINALS = dict(zip(
    "primeira segunda terceira quarta quinta sexta setima oitava nona decima".split(), range(1, 11)))
EN_ORDINALS = dict(zip("first second third fourth fifth sixth seventh eighth ninth tenth".split(), range(1, 11)))


@dataclass(frozen=True)
class Catalog:
    question: str
    ordinals: dict[str, int]
    imperative: re.Pattern
    interrogative: re.Pattern
    truefalse: re.Pattern
    multiple: re.Pattern
    caption: re.Pattern
    context: re.Pattern
    key: re.Pattern
    right: re.Pattern
    wrong: re.Pattern
    all: re.Pattern
    global_score: re.Pattern
    point_name: str
    individual_score: str
    exception: str


CATALOGS = {
    "pt_br": Catalog(
        r"quest(?:ao|oes)|perguntas?", PT_ORDINALS,
        pattern(r"^(?:explique|descreva|discuta|justifique|compare|defina|cite|calcule|demonstre|analise|resuma|discorra|exemplifique|resolva)\b"),
        pattern(r"^(?:qual|quais|quem|como|quando|onde|por que|o que|assinale|marque|selecione|indique|escolha|identifique)\b"),
        pattern(r"\b(?:verdadeiro\s*(?:ou|/)\s*falso|falso\s+ou\s+verdadeiro|[v]\s+ou\s+[f])\b"),
        pattern(r"\b(?:multiplas\s+respostas|mais\s+de\s+uma|(?:marque|assinale|selecione)\s+todas|alternativas\s+corretas)\b"),
        pattern(r"^(?:figura|grafico|imagem|diagrama|ilustracao|foto|fonte)\s*(?:\d+\b|[:—–-])"),
        pattern(r"^(?:observe|considere|leia|use|com base|instrucoes|texto[- ]base|enunciado comum)\b"),
        pattern(r"^(?:(?:gabaritos?|respostas?)(?:\s+(?:oficial|corretas?))?|alternativas?\s+corretas?|opcao\s+correta)\s*[:=—–-]\s*(.*)$"),
        pattern(r"^(?:(?:as?|a)\s+)?(?:alternativas?|opcoes?|opcao)\s+([a-z](?:\s*(?:,|e|/|\+)\s*[a-z])*)\s+(?:(?:e|sao|esta|estao)\s+(?:a[s]?\s+)?(?:corretas?|verdadeiras?))\s*[.!]?$"),
        pattern(r"^(?:as?\s+)?(?:alternativas?|opcoes?|opcao)\s+([a-z](?:\s*(?:,|e|/|\+)\s*[a-z])*)\s+(?:e|esta|sao|estao)\s+(?:incorretas?|falsas?)\s*[.!]?$"),
        pattern(r"^(?:todas(?:\s+as\s+(?:alternativas|opcoes))?)\s+(?:sao|estao)\s+corretas[.!]?$"),
        pattern(r"^(?:cada\s+(?:questao|pergunta|item)|todas(?:\s+as\s+(?:questoes|perguntas))?)\s+val(?:e|em)\s+"),
        r"pontos?|pts?\.?", r"vale|valor\s*[:=]|peso\s*[:=]|pontuacao\s*[:=]", r"exceto|salvo",
    ),
    "en": Catalog(
        r"questions?", EN_ORDINALS,
        pattern(r"^(?:explain|describe|discuss|justify|compare|define|calculate|summarize|solve)\b"),
        pattern(r"^(?:what|which|who|how|when|where|why|select|choose|identify|mark)\b"),
        pattern(r"\b(?:true\s*(?:or|/)\s*false|t\s+or\s+f)\b"),
        pattern(r"\b(?:multiple\s+answers|select\s+all|more\s+than\s+one)\b"),
        pattern(r"^(?:figure|chart|image|diagram|source)\s*(?:\d+\b|[:—–-])"),
        pattern(r"^(?:observe|consider|read|use|based on|instructions)\b"),
        pattern(r"^(?:answer\s*key|correct\s+answers?|answers?|correct\s+option)\s*[:=—–-]\s*(.*)$"),
        pattern(r"^(?:options?|answers?)\s+([a-z](?:\s*(?:,|and|/|\+)\s*[a-z])*)\s+(?:is|are)\s+(?:correct|true)\s*[.!]?$"),
        pattern(r"^(?:options?|answers?)\s+([a-z](?:\s*(?:,|and|/|\+)\s*[a-z])*)\s+(?:is|are)\s+(?:incorrect|false)\s*[.!]?$"),
        pattern(r"^all(?:\s+(?:options|answers))?\s+are\s+correct[.!]?$"),
        pattern(r"^(?:each\s+(?:question|item)|all(?:\s+questions)?)\s+(?:is\s+worth|are\s+worth|worth)\s+"),
        r"points?|pts?\.?", r"is\s+worth|worth|value\s*[:=]|weight\s*[:=]|score\s*[:=]", r"except",
    ),
}

NUMBER = r"(?:\d{1,5}(?:[.,]\d{1,5})?)"
ALT = pattern(r"^(?:\(([a-z])\)\s*|\[([a-z])\]\s*|([a-z])\s*[).:\-–—]\s*|([a-z])\s*(?=\([x ]*\)))")
MARK = pattern(r"^(?:\(([x✓✔ ]*)\)|\[([x✓✔ ]*)\])\s*")
LIST = pattern(r"^[-*•▪]\s+")
ANSWER_PAIR = pattern(r"(\d{1,4})\s*[:=\-.)]?\s*(verdadeiro|falso|true|false|[a-z](?:\s*[/+&]\s*[a-z])*)(?![a-z])")
ANSWER_VALUE = pattern(r"(?:verdadeiro|falso|true|false|[a-z](?:\s*(?:,|/|\+|&|\be\b|\band\b)\s*[a-z])*)[.!]?$")
SIMPLE_QUESTION = pattern(r"^(\d{1,4})\s*[).:—–-]\s*(?!\d)")

# Match the original spelling so character offsets remain valid for styled PDF text.
INLINE_HEADINGS = {
    "pt_br": pattern(r"\b(?:quest[aã]o|pergunta)\s+\d{1,4}\b"),
    "en": pattern(r"\bquestion\s+\d{1,4}\b"),
}
REFERENCE_PREFIX = pattern(r"\b(?:[aà]|da|na|pela|para|sobre|ver|veja|conforme|the|to|see|from|in)\s+$")
INLINE_NUMBER = pattern(r"(?<!\S)(\d{1,3})[.)]\s+(?=[^\W\d])")
INLINE_OPTION = pattern(r"(?<!\S)(?:\(([a-z])\)|([a-z])\))\s*")


def document_language(blocks):
    scores = {}
    for language, catalog in CATALOGS.items():
        score = 0
        for block in blocks:
            line = fold(block.text)
            score += len(INLINE_HEADINGS[language].findall(line)) * 3
            score += any(rule.search(line) for rule in (
                catalog.imperative, catalog.interrogative, catalog.truefalse, catalog.key, catalog.global_score))
        scores[language] = score
    return max(scores, key=scores.get)
