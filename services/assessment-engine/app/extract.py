"""Extract ordered source blocks. Adding a format only requires an extractor."""
import base64
from collections import Counter
from contextlib import closing
from dataclasses import dataclass, field
from io import BytesIO
from math import hypot, sqrt
import re

import pdfplumber
import pypdfium2 as pdfium

from . import config
from .models import ContentBlock, ImageAsset, InterpretationIssue, SourceReference, StyleRun


class ExtractionError(ValueError):
    pass


@dataclass
class Extraction:
    blocks: list[ContentBlock] = field(default_factory=list)
    assets: list[ImageAsset] = field(default_factory=list)
    issues: list[InterpretationIssue] = field(default_factory=list)


def extract_text(text: str) -> Extraction:
    return Extraction([
        ContentBlock(type="paragraph", text=line.strip(),
                     source=SourceReference(id=f"t{index}", line=index, fragment=line))
        for index, line in enumerate(text.splitlines(), 1) if line.strip()
    ])


def bounds(objects):
    return (min(o["x0"] for o in objects), min(o["top"] for o in objects),
            max(o["x1"] for o in objects), max(o["bottom"] for o in objects))


def styled(chars, text):
    # Geometry creates spacing that may not exist as explicit glyphs.
    runs = []
    cursor = 0
    for char in chars:
        glyph = char["text"]
        if not glyph.strip():
            continue
        index = text.find(glyph, cursor)
        if index < 0:
            return []
        font = char.get("fontname", "").lower()
        run = StyleRun(text=text[cursor:index + len(glyph)],
                       bold=any(tag in font for tag in ("bold", "black", "demi")),
                       italic=any(tag in font for tag in ("italic", "oblique")))
        cursor = index + len(glyph)
        if runs and (runs[-1].bold, runs[-1].italic) == (run.bold, run.italic):
            runs[-1].text += run.text
        else:
            runs.append(run)
    if cursor != len(text) or not any(run.bold or run.italic for run in runs):
        return []
    return runs


def reading_lines(page):
    """Split pairs of same-height column lines when a repeatable central gutter exists."""
    lines = page.dedupe_chars().extract_text_lines(return_chars=True)
    candidates = {}
    middle = page.width / 2
    for index, line in enumerate(lines):
        chars = line["chars"]
        for i, (left, right) in enumerate(zip(chars, chars[1:]), 1):
            if left["x1"] < middle < right["x0"] and right["x0"] - left["x1"] >= 24:
                candidates[index] = i
                break
    if len(candidates) < 3:
        return lines
    split = []
    for index, line in enumerate(lines):
        cut = candidates.get(index)
        if cut is None:
            split.append(line)
        else:
            for side in (line["chars"][:cut], line["chars"][cut:]):
                text = pdfplumber.utils.extract_text(side).strip()
                if text:
                    split.append({"text": text, "chars": side})
    return split


def layout_order(blocks, width):
    """Order by vertical position, with a conservative two-column split."""
    text = [b for b in blocks if b.type != "image"]
    left = [b for b in text if b.source.bbox[2] < width * .50]
    right = [b for b in text if b.source.bbox[0] > width * .50]
    if len(left) >= 4 and len(right) >= 4:
        start = max(min(b.source.bbox[1] for b in side) for side in (left, right))
        end = min(max(b.source.bbox[3] for b in side) for side in (left, right))
        cross = [b for b in blocks if b.source.bbox[0] <= width / 2 <= b.source.bbox[2]]
        if end - start >= 40 and all(not start < b.source.bbox[1] < end for b in cross):
            def key(block):
                x, top, _, _ = block.source.bbox
                band = 0 if top < start - 12 else 3 if top > end + 12 else 1 + (x > width / 2)
                return band, top, x
            return sorted(blocks, key=key)
    return sorted(blocks, key=lambda b: (round(b.source.bbox[1] / 4), b.source.bbox[0]))


def visual_regions(page):
    for obj in page.images:
        yield bounds([obj])
    # Merge touching vector paths. Plain rules and tiny isolated marks are filtered.
    clusters = []
    paths = [p for p in page.curves + page.rects + page.lines
             if hypot(p["width"], p["height"]) >= 8]
    if len(paths) > 500:
        yield (0, 0, page.width, page.height)
        return
    for obj in paths:
        x, y, r, bottom = bounds([obj])
        for i in range(len(clusters) - 1, -1, -1):
            a, b, c, d = clusters[i]
            if x <= c + 10 and r >= a - 10 and y <= d + 10 and bottom >= b - 10:
                x, y, r, bottom = min(x, a), min(y, b), max(r, c), max(bottom, d)
                clusters.pop(i)
        clusters.append((x, y, r, bottom))
    for box in clusters:
        if box[2] - box[0] >= 16 and box[3] - box[1] >= 12:
            yield box


def extract_pdf(data: bytes) -> Extraction:
    if len(data) > config.MAX_PDF or not data.startswith(b"%PDF-"):
        raise ExtractionError("invalid_pdf")
    result = Extraction()
    pages = []
    remaining = config.MAX_ASSET_BYTES
    text_size = 0
    try:
        with pdfplumber.open(BytesIO(data), unicode_norm="NFC") as doc, pdfium.PdfDocument(data) as renderer:
            if not doc.pages or len(doc.pages) > config.MAX_PAGES:
                raise ExtractionError("page_limit")
            for index, page in enumerate(doc.pages, 1):
                if min(page.width, page.height) <= 0 or max(page.width, page.height) > 4000:
                    raise ExtractionError("page_dimensions")
                blocks = []
                lines = reading_lines(page)
                if not lines:
                    result.issues.append(InterpretationIssue(code="no_text_layer",
                        source=SourceReference(id=f"p{index}", page=index)))
                for line_no, line in enumerate(lines, 1):
                    text = line["text"].strip()
                    text_size += len(text)
                    if text_size > config.MAX_TEXT:
                        raise ExtractionError("text_limit")
                    ref = SourceReference(id=f"p{index}l{line_no}", page=index, line=line_no,
                                          bbox=bounds(line["chars"]), fragment=text)
                    blocks.append(ContentBlock(type="paragraph", text=text, source=ref,
                                               runs=styled(line["chars"], text)))
                with closing(renderer[index - 1]) as rpage:
                    width, height = rpage.get_size()
                    for visual, region in enumerate(visual_regions(page), 1):
                        x, y, right, bottom = region
                        # Convert pdfplumber reading coordinates to the render page.
                        x, right = (max(0, x) * width / page.width, min(page.width, right) * width / page.width)
                        y, bottom = (max(0, y) * height / page.height, min(page.height, bottom) * height / page.height)
                        ref = SourceReference(id=f"p{index}v{visual}", page=index, bbox=region)
                        if len(result.assets) >= config.MAX_IMAGES or remaining <= 0 or visual > 100:
                            result.issues.append(InterpretationIssue(code="image_limit", source=ref))
                            break
                        if right <= x or bottom <= y:
                            result.issues.append(InterpretationIssue(code="image_unreadable", source=ref))
                            continue
                        # PDFium renders the crop directly. Round padding down to preserve edges.
                        scale = min(2, sqrt(config.MAX_PIXELS / ((right - x + 2) * (bottom - y + 2))))
                        # Cap the native full-page coordinate space used by the rendering backend.
                        scale = min(scale, 8000 / max(width, height))
                        crop = (x, height - bottom, width - right, y)
                        try:
                            with closing(rpage.render(scale=scale, crop=crop)) as bitmap:
                                with bitmap.to_pil() as image, BytesIO() as output:
                                    iw, ih = image.size
                                    if iw * ih > config.MAX_PIXELS:
                                        raise ValueError("pixel limit")
                                    image.save(output, format="PNG")
                                    payload = output.getvalue()
                        except (ValueError, RuntimeError, pdfium.PdfiumError):
                            result.issues.append(InterpretationIssue(code="image_unreadable", source=ref))
                            continue
                        if len(payload) > remaining or len(payload) > 1_500_000:
                            result.issues.append(InterpretationIssue(code="image_limit", source=ref))
                            continue
                        remaining -= len(payload)
                        asset = ImageAsset(id=f"img_{len(result.assets)+1:03}", data=base64.b64encode(payload).decode(),
                                           width=iw, height=ih, source=ref)
                        result.assets.append(asset)
                        blocks.append(ContentBlock(type="image", asset_id=asset.id, source=ref))
                pages.append((blocks, page.width, page.height))
    except ExtractionError:
        raise
    except Exception as exc:
        raise ExtractionError("invalid_pdf") from exc

    def marginal(block, height):
        return block.type == "paragraph" and (
            block.source.bbox[1] < height * .06 or block.source.bbox[3] > height * .94)

    repeat = Counter(text for blocks, _, height in pages for text in {
        b.text for b in blocks if marginal(b, height)
    })
    for blocks, width, height in pages:
        filtered = [b for b in blocks if not (marginal(b, height) and (
            repeat[b.text] >= 2 or re.fullmatch(r"\d+(?:\s*/\s*\d+)?", b.text)))]
        result.blocks.extend(layout_order(filtered, width))
    return result
