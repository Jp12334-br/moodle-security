"""Compare versioned engine output to labeled assessment fixtures."""
import argparse
import json
from pathlib import Path

from .models import ProcessingResult


def observed(result: ProcessingResult) -> dict[str, set[tuple]]:
    actual = {kind: set() for kind in ("questions", "alternatives", "answers", "images")}
    for question in result.assessment.questions:
        number = question.number
        actual["questions"].add((number, question.type))
        for block in question.content:
            if block.asset_id:
                actual["images"].add((number, "statement", block.asset_id))
        for alternative in question.alternatives:
            actual["alternatives"].add((number, alternative.id))
            if question.answer_key_explicit and alternative.correct:
                actual["answers"].add((number, alternative.id))
            for block in alternative.content:
                if block.asset_id:
                    actual["images"].add((number, alternative.id, block.asset_id))
        if question.true_answer is not None:
            actual["answers"].add((number, str(question.true_answer).lower()))
    for block in result.assessment.context:
        if block.asset_id:
            actual["images"].add((None, "shared", block.asset_id))
    return actual


def score(result: ProcessingResult, labels: dict) -> dict:
    report = {}
    for kind, detected in observed(result).items():
        expected = {tuple(entry) for entry in labels.get(kind, [])}
        correct = len(expected & detected)
        report[kind] = {
            "correct": correct, "extra": len(detected - expected), "missed": len(expected - detected),
            "precision": correct / len(detected) if detected else None,
            "recall": correct / len(expected) if expected else None,
        }
    report["processing"] = result.metrics.model_dump()
    return report


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("result", type=Path, help="Result JSON from any engine implementation")
    parser.add_argument("labels", type=Path, help="Human-labeled question, option, key and image tuples")
    args = parser.parse_args()
    result = ProcessingResult.model_validate_json(args.result.read_bytes())
    print(json.dumps(score(result, json.loads(args.labels.read_bytes())), indent=2))


if __name__ == "__main__":
    main()
