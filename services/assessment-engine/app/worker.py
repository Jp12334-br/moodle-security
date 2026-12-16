"""Read raw PDF bytes over stdin, and emit validated JSON on stdout."""
import sys

from . import config
from .extract import ExtractionError, extract_pdf
from .models import Model, ContentBlock, ImageAsset, InterpretationIssue


class Output(Model):
    blocks: list[ContentBlock]
    assets: list[ImageAsset]
    issues: list[InterpretationIssue]


def main():
    try:
        result = extract_pdf(sys.stdin.buffer.read(config.MAX_PDF + 1))
        sys.stdout.buffer.write(Output(**vars(result)).model_dump_json().encode())
    except ExtractionError as exc:
        sys.stderr.write(str(exc))
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
