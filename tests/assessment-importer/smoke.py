"""HTTP smoke test against a disposable Moodle instance."""
import argparse
from html import unescape
from html.parser import HTMLParser
import json
from pathlib import Path
import re
import subprocess
import xml.etree.ElementTree as ET

import httpx
from PIL import Image
from reportlab.lib.utils import ImageReader
from reportlab.pdfgen.canvas import Canvas


def make_pdf(path):
    pdf = Canvas(str(path))
    image = ImageReader(Image.new("RGB", (45, 35), "teal"))
    pdf.setFont("Helvetica-Bold", 12)
    pdf.drawString(60, 745, "Questao 1: Observe.")
    pdf.drawImage(image, 70, 675)
    pdf.drawString(60, 650, "Figura 1: Componente")
    pdf.setFont("Helvetica-Oblique", 12)
    pdf.drawString(60, 625, "A) Opcao azul")
    pdf.drawImage(image, 71, 575)
    pdf.drawString(60, 530, "B) Opcao verde")
    pdf.drawString(60, 500, "Gabarito: A")
    pdf.showPage()
    pdf.drawString(60, 700, "Questao 2: Explique o diagrama.")
    pdf.save()


class FormParser(HTMLParser):
    def __init__(self, html):
        super().__init__(convert_charrefs=True)
        self.forms = []
        self.form = None
        self.control = None
        self.option = False
        self.feed(html)

    def handle_starttag(self, tag, entries):
        attrs = dict(entries)
        if tag == "form":
            self.form = {}
            self.forms.append(self.form)
        if self.form is None:
            return
        name = attrs.get("name")
        if tag == "input" and name and "disabled" not in attrs:
            kind = attrs.get("type", "text")
            if kind not in {"button", "reset", "submit", "file"}:
                if kind not in {"checkbox", "radio"} or "checked" in attrs:
                    self.form[name] = attrs.get("value", "")
        elif tag in {"select", "textarea"} and name:
            self.control = name
            self.option = False
            self.form[name] = ""
        elif tag == "option" and self.control and (not self.option or "selected" in attrs):
            self.form[self.control] = attrs.get("value", "")
            self.option = True

    def handle_data(self, text):
        if self.control and not self.option:
            self.form[self.control] += text

    def handle_endtag(self, tag):
        if tag in {"textarea", "select"}:
            self.control = None
        elif tag == "form":
            self.form = None


def form(response, control):
    for candidate in FormParser(response.text).forms:
        if control in candidate:
            return candidate
    heading = response.text.split("<title>", 1)[-1].split("</title>", 1)[0]
    errors = re.findall(r'<div[^>]+class="[^"]*(?:alert-danger|errormessage)[^"]*"[^>]*>(.*?)</div>', response.text, re.S)
    detail = " ".join(re.sub(r"<[^>]+>", "", error).strip() for error in errors)
    raise AssertionError(f"Missing field {control}, HTTP {response.status_code}, page {heading}. {detail}")


def run(args):
    root = Path(__file__).resolve().parents[2]
    compose = ["docker", "compose", "--env-file", args.env, "-p", args.project, "-f", "compose.yaml"]
    if args.override:
        compose += ["-f", args.override]
    test_env = dict(line.split("=", 1) for line in Path(args.env).read_text(encoding="ascii").splitlines()
                    if "=" in line)
    base = test_env["MOODLE_URL"]
    pdf = root / ".tmp" / f"{args.project}.pdf"
    make_pdf(pdf)

    def docker(*command):
        return subprocess.check_output(compose + list(command), cwd=root, text=True)

    def php(*options):
        return docker("exec", "-T", "-u", "www-data", "moodle", "php", "/tmp/assessment-fixture.php", *options)

    docker("cp", str(root / "tests/assessment-importer/fixture.php"), "moodle:/tmp/assessment-fixture.php")
    docker("cp", str(pdf), "moodle:/tmp/assessment-fixture.pdf")
    f = json.loads(php())
    url = f"/question/bank/assessmentimporter/index.php?cmid={f['cmid']}"

    def sign_in(client, username):
        login = form(client.get("/login/index.php"), "logintoken")
        login.update(username=username, password=test_env["MOODLE_ADMIN_PASSWORD"])
        response = client.post("/login/index.php", data=login)
        response.raise_for_status()
        if "/login/index.php" in response.url.path:
            errors = re.findall(r'<div[^>]+class="[^"]*alert-danger[^"]*"[^>]*>(.*?)</div>', response.text, re.S)
            detail = " ".join(re.sub(r"<[^>]+>", "", error).strip() for error in errors)
            raise AssertionError(f"Disposable Moodle login failed. {detail}")

    options = dict(base_url=base, verify=False, follow_redirects=True, timeout=75, trust_env=False)
    with httpx.Client(**options) as student:
        sign_in(student, f["student"])
        denied = student.get(url)
        assert denied.status_code in {200, 403, 404}
        assert not any("language" in fields for fields in FormParser(denied.text).forms)
        print("Verified student cannot access the importer")
    with httpx.Client(**options) as client:
        sign_in(client, f["teacher"])
        start = client.get(url)
        submission = form(start, "language")
        submission.update(language="pt_br", title="Assessment smoke", text=(
            "Questão 1: Qual cor? A) Azul B) Vermelho\nPeso: 3,5\nGabarito: A "
            "Questão 2: Explique [b]literal[/b] <script>texto</script>.\n"
            "Questão 3: A água molha. Verdadeiro ou falso?\nResposta correta: V\nValor: 2\n"
            "Questão 4: Marque todas as opções.\nA (X) Cores\nB (X) Formas\nC ( ) Pedras\nValor: 1"
        ))
        review_page = client.post(url, data=submission)
        edit = form(review_page, "revision")
        assert edit["q1_score"] == "3.5" and edit["q2_score"] == "0"
        assert edit["q3_truth"] == "true" and edit["q4_type"] == "multiple"
        assert "&lt;script&gt;texto&lt;/script&gt;" in review_page.text

        noapproval = client.post(url, data=dict(edit, **{"import": "1", "quiz": "1"}))
        assert "Confirm the review before importing" in noapproval.text
        edit = form(noapproval, "revision")
        export = client.post(url, data=dict(edit, download="1"))
        if "xml" not in export.headers.get("content-type", ""):
            form(export, "expected XML download")
        questions = ET.fromstring(export.content).findall("question")
        assert [q.attrib["type"] for q in questions] == ["multichoice", "essay", "truefalse", "multichoice"]
        edit = form(client.get(url), "revision")
        done = client.post(url, data=dict(edit, **{"import": "1", "quiz": "1", "checked": "1"}))
        if done.url.path != "/mod/quiz/edit.php" or not done.is_success:
            form(done, "expected quiz editor")

        submission = form(client.get(url), "language")
        submission.update(language="pt_br", pdf=str(f["pdfitem"]))
        with_pdf = client.post(url, data=submission)
        edit = form(with_pdf, "revision")
        assert "[[img:" in edit["q1_body"] and "[[img:" in edit["q1_alt_A"]
        assert "[b]" in edit["q1_body"] and "[i]" in edit["q1_alt_A"]
        assert "[caption]" in edit["q1_body"]
        images = set(re.findall(r'<img\b[^>]*src="([^"]*draftfile\.php[^"]*)"', with_pdf.text))
        assert len(images) == 2
        for image in images:
            preview = client.get(unescape(image))
            assert preview.status_code == 200 and preview.headers["content-type"].startswith("image/png")
        done = client.post(url, data=dict(edit, **{"import": "1", "checked": "1", "quiz": "0"}))
        if done.url.path != "/question/edit.php" or not done.is_success:
            form(done, "expected question bank")
        print(php("assert", str(f["course"]), str(f["cmid"])).strip())

        docker("stop", "assessment-engine")
        try:
            assert client.get(url).status_code == 200
            submission = form(client.get(url), "language")
            submission.update(language="pt_br", text="Questão 1: Explique a ação.")
            response = client.post(url, data=submission)
            assert "The interpretation service could not process this request" in response.text
            assert client.get("/login/index.php").status_code == 200
            print("Verified graceful service outage and Moodle availability")
        finally:
            docker("start", "assessment-engine")


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--project", required=True)
    parser.add_argument("--env", required=True)
    parser.add_argument("--override")
    run(parser.parse_args())
