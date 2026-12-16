"""Generate the illustrated SEB installation guide bundled with local_exam_seb.

Run from any directory with:

    python manual/generate_manual.py

The generated PDF is committed because Moodle serves it directly from the
plugin. ReportLab is needed only when the guide is redesigned.
"""

from pathlib import Path

from reportlab.lib.colors import HexColor, white
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase.pdfmetrics import stringWidth
from reportlab.pdfgen import canvas


ROOT = Path(__file__).resolve().parent
OUTPUT = ROOT / "pt_br" / "manual-instalacao-seb.pdf"
WIDTH, HEIGHT = A4

PRIMARY = HexColor("#A52A2A")
PRIMARY_DARK = HexColor("#641B1F")
PRIMARY_MID = HexColor("#C74444")
PRIMARY_LIGHT = HexColor("#FAECEC")
PRIMARY_SOFT = HexColor("#F4D8D8")
INK = HexColor("#24364A")
MUTED = HexColor("#5F7185")
LINE = HexColor("#E4CACA")
PAPER = HexColor("#FFFDFD")
SUCCESS = HexColor("#2F855A")
SUCCESS_LIGHT = HexColor("#E8F5EE")
WINDOW = HexColor("#F0F0F0")
WINDOW_LINE = HexColor("#C8C8C8")


def wrap_text(text, font, size, max_width):
    """Wrap one string using ReportLab font metrics."""
    words = text.split()
    lines = []
    current = ""
    for word in words:
        candidate = word if not current else f"{current} {word}"
        if stringWidth(candidate, font, size) <= max_width:
            current = candidate
        else:
            if current:
                lines.append(current)
            current = word
    if current:
        lines.append(current)
    return lines


def draw_wrapped(c, text, x, y, max_width, font="Helvetica", size=10,
                 color=INK, leading=None):
    """Draw wrapped text and return the next baseline."""
    leading = leading or size * 1.35
    c.setFont(font, size)
    c.setFillColor(color)
    for line in wrap_text(text, font, size, max_width):
        c.drawString(x, y, line)
        y -= leading
    return y


def draw_header(c, kicker, page):
    c.setFillColor(PRIMARY_DARK)
    c.rect(0, HEIGHT - 46, WIDTH, 46, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 8.5)
    c.drawString(40, HEIGHT - 29, "Moodle Security  |  GUIA DE INSTALAÇÃO DO SEB")
    c.setFillColor(PRIMARY_SOFT)
    c.drawRightString(WIDTH - 40, HEIGHT - 29, kicker)
    c.setStrokeColor(LINE)
    c.line(40, 33, WIDTH - 40, 33)
    c.setFillColor(MUTED)
    c.setFont("Helvetica", 7.2)
    c.drawString(40, 20, "Manual de instalação do Safe Exam Browser para Windows")
    c.drawRightString(WIDTH - 40, 20, f"{page}  |  Moodle Security")


def draw_check(c, x, y, color=PRIMARY, negative=False):
    c.setFillColor(color)
    c.circle(x, y, 6.2, stroke=0, fill=1)
    c.setStrokeColor(white)
    c.setLineWidth(1.7)
    if negative:
        c.line(x - 2.3, y - 2.3, x + 2.3, y + 2.3)
        c.line(x - 2.3, y + 2.3, x + 2.3, y - 2.3)
    else:
        c.line(x - 2.8, y, x - 0.5, y - 2.3)
        c.line(x - 0.5, y - 2.3, x + 3.1, y + 2.8)


def draw_bullets(c, bullets, x, y, width, size=9.2, leading=12.5,
                 color=PRIMARY, text_color=INK):
    for bullet in bullets:
        lines = wrap_text(bullet, "Helvetica", size, width - 22)
        # Text is positioned by its baseline. Place the marker on the visual
        # centre of the complete line block, including wrapped bullets.
        icon_y = y - ((len(lines) - 1) * leading / 2) + size * 0.28
        draw_check(c, x + 6, icon_y, color=color)
        c.setFont("Helvetica", size)
        c.setFillColor(text_color)
        for line in lines:
            c.drawString(x + 20, y, line)
            y -= leading
        y -= 4
    return y


def draw_number(c, number, x, y, radius=16):
    c.setFillColor(PRIMARY)
    c.circle(x, y, radius, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 11)
    c.drawCentredString(x, y - 4, str(number))


def draw_seb_mark(c, x, y, size=64, light=False):
    """Draw a compact product mark used consistently throughout the guide."""
    fg = white if light else PRIMARY
    bg = PRIMARY_MID if light else PRIMARY_LIGHT
    c.setFillColor(bg)
    c.circle(x + size / 2, y + size / 2, size / 2, stroke=0, fill=1)
    c.setStrokeColor(fg)
    c.setLineWidth(max(2, size * 0.04))
    c.roundRect(x + size * 0.25, y + size * 0.20, size * 0.50,
                size * 0.38, size * 0.07, stroke=1, fill=0)
    c.arc(x + size * 0.33, y + size * 0.39, x + size * 0.67,
          y + size * 0.76, 0, 180)
    c.setFillColor(fg)
    c.circle(x + size * 0.5, y + size * 0.39, size * 0.04, stroke=0, fill=1)


def draw_download_icon(c, x, y, size=90):
    c.setStrokeColor(PRIMARY)
    c.setFillColor(PRIMARY)
    c.setLineWidth(5)
    c.line(x + size / 2, y + size * 0.72, x + size / 2, y + size * 0.29)
    c.line(x + size / 2, y + size * 0.29, x + size * 0.32, y + size * 0.47)
    c.line(x + size / 2, y + size * 0.29, x + size * 0.68, y + size * 0.47)
    c.roundRect(x + size * 0.18, y + size * 0.12, size * 0.64,
                size * 0.13, 5, stroke=1, fill=0)


def draw_cursor(c, x, y, color=PRIMARY):
    c.setFillColor(color)
    path = c.beginPath()
    path.moveTo(x, y)
    path.lineTo(x + 3, y - 18)
    path.lineTo(x + 8, y - 13)
    path.lineTo(x + 13, y - 24)
    path.lineTo(x + 18, y - 21)
    path.lineTo(x + 13, y - 11)
    path.lineTo(x + 21, y - 10)
    path.close()
    c.drawPath(path, stroke=0, fill=1)


def draw_callout(c, number, text, x, y, width):
    size = 9.2
    leading = 12
    lines = wrap_text(text, "Helvetica-Bold", size, width - 36)
    first_baseline = y + 2
    marker_y = first_baseline - ((len(lines) - 1) * leading / 2) + size * 0.28
    draw_number(c, number, x + 14, marker_y, radius=13)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", size)
    line_y = first_baseline
    for line in lines:
        c.drawString(x + 36, line_y, line)
        line_y -= leading


def draw_step_copy(c, title, body, x, center_y, width):
    """Draw a title and description as one vertically centred group."""
    title_size = 12
    body_size = 8.2
    body_leading = 11
    body_lines = wrap_text(body, "Helvetica", body_size, width)
    body_first_offset = -20
    visual_top = title_size * 0.75
    visual_bottom = -title_size * 0.20

    for index in range(len(body_lines)):
        baseline = body_first_offset - index * body_leading
        visual_top = max(visual_top, baseline + body_size * 0.75)
        visual_bottom = min(visual_bottom, baseline - body_size * 0.20)

    title_y = center_y - (visual_top + visual_bottom) / 2
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", title_size)
    c.drawString(x, title_y, title)
    draw_wrapped(c, body, x, title_y + body_first_offset, width,
                 size=body_size, color=MUTED, leading=body_leading)


def draw_course_card_mock(c, x, y, w, h):
    c.setFillColor(white)
    c.setStrokeColor(LINE)
    c.roundRect(x, y, w, h, 9, stroke=1, fill=1)
    c.setFillColor(PRIMARY)
    c.roundRect(x, y, 5, h, 2, stroke=0, fill=1)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 10)
    c.drawString(x + 14, y + h - 23, "Safe Exam Browser")
    c.setFillColor(MUTED)
    c.setFont("Helvetica", 6.8)
    c.drawString(x + 14, y + h - 38, "Software necessário para as avaliações protegidas.")
    c.setFillColor(PRIMARY)
    c.roundRect(x + 14, y + 31, w - 28, 29, 5, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 7.7)
    c.drawCentredString(x + w / 2, y + 42,
                        "Baixar Safe Exam Browser para Windows")
    c.setFillColor(PRIMARY)
    c.setFont("Helvetica-Bold", 6.8)
    c.drawString(x + 14, y + 14, "Ver manual de instalação (PDF)")
    draw_cursor(c, x + w - 38, y + 53)


def draw_download_mock(c, x, y, w, h):
    c.setFillColor(white)
    c.setStrokeColor(WINDOW_LINE)
    c.roundRect(x, y, w, h, 8, stroke=1, fill=1)
    c.setFillColor(HexColor("#E8EDF3"))
    c.roundRect(x + 10, y + h - 25, w - 20, 16, 8, stroke=0, fill=1)
    c.setFillColor(MUTED)
    c.setFont("Helvetica", 6.5)
    c.drawString(x + 20, y + h - 19, "localhost:8088/course/view.php")
    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(x + 18, y + 16, w - 36, h - 54, 7, stroke=1, fill=1)
    c.setFillColor(PRIMARY_LIGHT)
    c.roundRect(x + 29, y + 29, 30, 30, 5, stroke=0, fill=1)
    draw_download_icon(c, x + 34, y + 33, size=20)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 5.9)
    c.drawString(x + 68, y + 52, "SEB_3.10.2.920_")
    c.drawString(x + 68, y + 43, "SetupBundle.exe")
    c.setFillColor(MUTED)
    c.setFont("Helvetica", 5.8)
    c.drawString(x + 68, y + 32, "Download concluído")
    c.setFillColor(PRIMARY)
    c.roundRect(x + w - 87, y + 31, 54, 23, 4, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 6.6)
    c.drawCentredString(x + w - 60, y + 39, "Abrir")
    draw_cursor(c, x + w - 62, y + 55)


def draw_uac_mock(c, x, y, w, h):
    c.setFillColor(HexColor("#2B579A"))
    c.setStrokeColor(HexColor("#1F416F"))
    c.roundRect(x, y, w, h, 5, stroke=1, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 9.2)
    c.drawString(x + 16, y + h - 27, "Controle de Conta de Usuário")
    c.setFont("Helvetica", 8.1)
    draw_wrapped(c, "Deseja permitir que este aplicativo faça alterações no seu dispositivo?",
                 x + 16, y + h - 52, w - 32, size=8.1, color=white, leading=10.5)
    c.setFont("Helvetica-Bold", 9.5)
    c.drawString(x + 16, y + 48, "Safe Exam Browser")
    c.setFont("Helvetica", 6.7)
    c.drawString(x + 16, y + 34, "Fornecedor verificado: ETH Zurich")
    c.setFillColor(white)
    c.roundRect(x + w - 116, y + 10, 46, 23, 3, stroke=0, fill=1)
    c.setFillColor(HexColor("#DDE9F7"))
    c.roundRect(x + w - 62, y + 10, 46, 23, 3, stroke=0, fill=1)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 7)
    c.drawCentredString(x + w - 93, y + 18, "Não")
    c.drawCentredString(x + w - 39, y + 18, "Sim")
    draw_cursor(c, x + w - 43, y + 35, color=white)


def draw_installer_window(c, x, y, w, h, screen="install"):
    """Reproduce the relevant WiX installer screens used by SEB 3.10.2."""
    c.setFillColor(HexColor("#D5D5D5"))
    c.roundRect(x + 4, y - 4, w, h, 5, stroke=0, fill=1)
    c.setFillColor(WINDOW)
    c.setStrokeColor(HexColor("#8A8A8A"))
    c.roundRect(x, y, w, h, 4, stroke=1, fill=1)
    c.setFillColor(white)
    c.rect(x + 1, y + h - 74, w - 2, 54, stroke=0, fill=1)
    c.setFillColor(HexColor("#F5F5F5"))
    c.rect(x + 1, y + h - 20, w - 2, 19, stroke=0, fill=1)
    c.setFillColor(INK)
    c.setFont("Helvetica", 7)
    c.drawString(x + 8, y + h - 14, "Safe Exam Browser Installation")
    c.drawRightString(x + w - 8, y + h - 14, "—   □   ×")
    draw_seb_mark(c, x + 10, y + h - 67, size=42)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 13)
    c.drawString(x + 61, y + h - 44, "Safe Exam Browser")
    c.setFont("Helvetica", 7.5)
    c.drawString(x + 61, y + h - 59, "Version 3.10.2.920")

    if screen == "install":
        c.setFont("Helvetica", 7.3)
        c.setFillColor(INK)
        draw_wrapped(c,
                     "This setup bundle will install Safe Exam Browser version 3.10.2.920 and all required components on your computer.",
                     x + 12, y + h - 94, w - 24, size=7.3, color=INK, leading=9.4)
        c.drawString(x + 12, y + h - 129,
                     "Please read the following license agreement carefully:")
        c.setFillColor(white)
        c.setStrokeColor(WINDOW_LINE)
        c.rect(x + 12, y + 76, w - 24, h - 226, stroke=1, fill=1)
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 5.7)
        license_lines = [
            "MOZILLA PUBLIC LICENSE Version 2.0",
            "Safe Exam Browser - License Terms and Conditions",
            "This Source Code Form is subject to the terms of the MPL, v. 2.0.",
            "Please review the complete agreement before installing the software.",
        ]
        line_y = y + h - 158
        for line in license_lines:
            c.drawString(x + 19, line_y, line)
            line_y -= 11
        c.setStrokeColor(HexColor("#666666"))
        c.rect(x + 13, y + 47, 10, 10, stroke=1, fill=0)
        c.setStrokeColor(PRIMARY)
        c.setLineWidth(1.8)
        c.line(x + 15, y + 52, x + 18, y + 49)
        c.line(x + 18, y + 49, x + 23, y + 56)
        c.setFillColor(INK)
        c.setFont("Helvetica", 7.2)
        c.drawString(x + 29, y + 48,
                     "I agree to the license terms and conditions")
        draw_window_button(c, "Install", x + w - 130, y + 15, 55, 24, primary=True)
        draw_window_button(c, "Close", x + w - 69, y + 15, 55, 24)
        c.setStrokeColor(PRIMARY)
        c.setLineWidth(2)
        c.roundRect(x + 8, y + 42, w - 150, 21, 4, stroke=1, fill=0)
        c.roundRect(x + w - 134, y + 11, 63, 32, 4, stroke=1, fill=0)
        draw_number(c, 3, x + 8, y + 65, radius=11)
        draw_number(c, 4, x + w - 130, y + 47, radius=11)
    elif screen == "progress":
        c.setFillColor(INK)
        c.setFont("Helvetica", 12)
        c.drawString(x + 12, y + h - 105, "Setup Progress")
        c.setFont("Helvetica", 7.3)
        c.drawString(x + 12, y + h - 140, "Processing:")
        c.drawString(x + 79, y + h - 140, "Safe Exam Browser")
        c.setFillColor(white)
        c.setStrokeColor(WINDOW_LINE)
        c.rect(x + 12, y + h - 165, w - 24, 13, stroke=1, fill=1)
        c.setFillColor(PRIMARY)
        c.rect(x + 13, y + h - 164, (w - 26) * 0.72, 11, stroke=0, fill=1)
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 6.7)
        c.drawString(x + 12, y + h - 183,
                     "Installing required components. Please wait...")
        draw_window_button(c, "Cancel", x + w - 69, y + 15, 55, 24)
    elif screen == "success":
        c.setFillColor(SUCCESS)
        c.setFont("Helvetica", 12)
        c.drawString(x + 12, y + h - 107,
                     "Installation Successfully Completed")
        draw_check(c, x + 24, y + h - 142, color=SUCCESS)
        c.setFillColor(INK)
        c.setFont("Helvetica", 7.4)
        c.drawString(x + 40, y + h - 145,
                     "Safe Exam Browser is ready to use.")
        draw_window_button(c, "Close", x + w - 69, y + 15, 55, 24, primary=True)
        c.setStrokeColor(PRIMARY)
        c.setLineWidth(2)
        c.roundRect(x + w - 73, y + 11, 63, 32, 4, stroke=1, fill=0)
        draw_number(c, 6, x + w - 67, y + 47, radius=11)


def draw_window_button(c, label, x, y, w, h, primary=False):
    c.setFillColor(PRIMARY if primary else HexColor("#E4E4E4"))
    c.setStrokeColor(PRIMARY_DARK if primary else HexColor("#A0A0A0"))
    c.roundRect(x, y, w, h, 2, stroke=1, fill=1)
    c.setFillColor(white if primary else INK)
    c.setFont("Helvetica-Bold", 7)
    c.drawCentredString(x + w / 2, y + 8, label)


def draw_cover(c):
    c.setFillColor(PRIMARY_DARK)
    c.rect(0, 0, WIDTH, HEIGHT, stroke=0, fill=1)
    c.setFillColor(PRIMARY)
    c.circle(WIDTH + 18, HEIGHT - 18, 145, stroke=0, fill=1)
    c.circle(-28, 55, 98, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 9)
    c.drawString(48, HEIGHT - 66, "Moodle Security  |  GUIA RÁPIDO PARA WINDOWS")
    c.setFont("Helvetica-Bold", 31)
    c.drawString(48, HEIGHT - 136, "Instale o SEB,")
    c.drawString(48, HEIGHT - 174, "passo a passo")
    draw_wrapped(c,
                 "Veja onde clicar desde o download até o fim da instalação do Safe Exam Browser.",
                 48, HEIGHT - 213, 330, size=12, color=PRIMARY_SOFT, leading=16)
    c.setFillColor(PRIMARY_MID)
    c.roundRect(48, HEIGHT - 300, 226, 31, 15, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 8.3)
    c.drawCentredString(161, HEIGHT - 289, "FAÇA ISSO ANTES DA PROVA")
    draw_seb_mark(c, 365, 405, size=118, light=True)
    draw_download_icon(c, 377, 286, size=94)
    c.setFillColor(PRIMARY_DARK)
    c.setStrokeColor(PRIMARY_SOFT)
    c.setLineWidth(1.5)
    c.roundRect(48, 110, 330, 166, 15, stroke=1, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 11)
    c.drawString(67, 246, "Este guia mostra como:")
    draw_bullets(c, [
        "baixar o instalador correto pelo Moodle Security",
        "abrir o arquivo executável baixado",
        "aceitar os termos e iniciar a instalação",
        "autorizar a instalação no Windows",
        "concluir e voltar ao curso",
    ], 67, 219, 286, size=9.1, leading=13, color=PRIMARY_MID,
       text_color=white)
    c.setFillColor(PRIMARY_SOFT)
    c.setFont("Helvetica", 8)
    c.drawString(48, 74, "Versão homologada 3.10.2.920  |  Windows 10 e 11")


def draw_overview(c):
    draw_header(c, "VISÃO GERAL", 2)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 23)
    c.drawString(40, HEIGHT - 86, "O caminho completo")
    draw_wrapped(c, "São seis ações simples. Não abra o SEB sozinho antes de terminar.",
                 40, HEIGHT - 111, WIDTH - 80, size=9.5, color=MUTED)

    steps = [
        (1, "Baixar", "Use o botão do Moodle Security"),
        (2, "Abrir", "Execute o arquivo .exe"),
        (3, "Aceitar", "Marque a licença"),
        (4, "Instalar", "Clique em Install"),
        (5, "Permitir", "Clique em Sim no Windows"),
        (6, "Concluir", "Espere e clique em Close"),
    ]
    positions = [(40, 470), (220, 470), (400, 470),
                 (40, 290), (220, 290), (400, 290)]
    for (number, title, subtitle), (x, y) in zip(steps, positions):
        c.setFillColor(PRIMARY_LIGHT if number % 2 else PAPER)
        c.setStrokeColor(LINE)
        c.roundRect(x, y, 155, 145, 13, stroke=1, fill=1)
        draw_number(c, number, x + 24, y + 121, radius=15)
        if number == 1:
            draw_download_icon(c, x + 52, y + 58, size=52)
        else:
            draw_seb_mark(c, x + 54, y + 57, size=50)
        c.setFillColor(INK)
        c.setFont("Helvetica-Bold", 10.5)
        c.drawCentredString(x + 77.5, y + 39, title)
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 7.2)
        c.drawCentredString(x + 77.5, y + 23, subtitle)

    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(40, 73, WIDTH - 80, 155, 14, stroke=1, fill=1)
    c.setFillColor(PRIMARY)
    c.setFont("Helvetica-Bold", 12)
    c.drawString(60, 179, "Antes de começar")
    draw_bullets(c, [
        "Use Windows 10 ou Windows 11.",
        "Mantenha a internet conectada durante toda a instalação.",
        "Use somente SEB_3.10.2.920_SetupBundle.exe, baixado pelo Moodle Security.",
    ], 60, 152, WIDTH - 120, size=8.8, leading=12.2)


def draw_download_page(c):
    draw_header(c, "ETAPAS 1 E 2", 3)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 22)
    c.drawString(40, HEIGHT - 86, "Baixe e abra o instalador")
    draw_wrapped(c, "Faça cada ação na ordem. O nome do arquivo precisa ser o mostrado abaixo.",
                 40, HEIGHT - 111, WIDTH - 80, size=9.5, color=MUTED)

    cards = [(1, 430, 245), (2, 160, 245)]
    for number, y, h in cards:
        c.setFillColor(PAPER)
        c.setStrokeColor(LINE)
        c.roundRect(40, y, WIDTH - 80, h, 13, stroke=1, fill=1)
        draw_number(c, number, 66, y + h - 26, radius=15)

    draw_step_copy(c, "Clique no botão vermelho",
                   "Na página do curso, use o download oferecido pelo Moodle Security.",
                   91, 430 + 245 / 2, 175)
    draw_course_card_mock(c, 290, 470, 250, 165)

    draw_step_copy(c, "Abra o arquivo baixado",
                   "Clique em Abrir. Se o aviso sumir, use Ctrl+J ou a pasta Downloads.",
                   91, 160 + 245 / 2, 175)
    draw_download_mock(c, 290, 200, 250, 165)
    c.setFillColor(PRIMARY_LIGHT)
    c.roundRect(40, 80, WIDTH - 80, 52, 10, stroke=0, fill=1)
    c.setFillColor(PRIMARY_DARK)
    c.setFont("Helvetica-Bold", 8.4)
    c.drawCentredString(WIDTH / 2, 101,
                        "O nome correto é SEB_3.10.2.920_SetupBundle.exe")


def draw_install_page(c):
    draw_header(c, "ETAPAS 3, 4 E 5", 4)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 22)
    c.drawString(40, HEIGHT - 86, "Aceite, instale e autorize")
    draw_wrapped(c, "O instalador aparece em inglês. Siga a ordem destacada abaixo.",
                 40, HEIGHT - 111, WIDTH - 80, size=9.5, color=MUTED)

    draw_installer_window(c, 60, 360, 475, 310, screen="install")
    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(40, 78, 230, 245, 13, stroke=1, fill=1)
    draw_callout(c, 3,
                 "Marque “I agree to the license terms and conditions”.",
                 60, 286, 185)
    draw_callout(c, 4,
                 "Depois clique em “Install”.",
                 60, 217, 185)
    c.setFillColor(PRIMARY_LIGHT)
    c.roundRect(60, 104, 190, 62, 8, stroke=0, fill=1)
    c.setFillColor(PRIMARY_DARK)
    draw_wrapped(c,
                 "Não clique em Close antes de a instalação terminar.",
                 74, 143, 162, font="Helvetica-Bold", size=8,
                 color=PRIMARY_DARK, leading=10.5)

    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(285, 78, 270, 245, 13, stroke=1, fill=1)
    draw_callout(c, 5, "Quando o Windows pedir autorização, clique em Sim.",
                 305, 286, 225)
    draw_uac_mock(c, 300, 103, 240, 145)


def draw_finish_page(c):
    draw_header(c, "ETAPA 6", 5)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 22)
    c.drawString(40, HEIGHT - 86, "Aguarde, conclua e volte ao Moodle Security")
    draw_wrapped(c, "Não feche o instalador enquanto a barra estiver avançando.",
                 40, HEIGHT - 111, WIDTH - 80, size=9.5, color=MUTED)

    draw_installer_window(c, 40, 443, 250, 225, screen="progress")
    draw_installer_window(c, 305, 443, 250, 225, screen="success")
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 10.5)
    c.drawString(40, 419, "6. Espere a barra terminar")
    c.drawString(305, 419, "Depois clique em Close")

    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(40, 250, WIDTH - 80, 135, 13, stroke=1, fill=1)
    c.setFillColor(PRIMARY)
    c.setFont("Helvetica-Bold", 12)
    c.drawString(60, 343, "Se aparecer algo diferente")
    draw_bullets(c, [
        "Restart: salve seu trabalho, reinicie o Windows e depois volte ao Moodle Security.",
        "Modify Setup ou Uninstall: o SEB já está instalado; clique em Close.",
        "Setup Failed: confira a internet e o espaço livre e execute o arquivo novamente.",
    ], 60, 317, WIDTH - 120, size=8.6, leading=11.8, color=PRIMARY)

    c.setFillColor(PRIMARY_DARK)
    c.roundRect(40, 80, WIDTH - 80, 135, 14, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 14)
    c.drawCentredString(WIDTH / 2, 177, "Instalação concluída")
    final_text = (
        "Volte ao curso, abra o questionário e clique em Iniciar a avaliação. "
        "Não abra o SEB separadamente."
    )
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 9.4)
    final_y = 149
    for line in wrap_text(final_text, "Helvetica-Bold", 9.4, WIDTH - 150):
        c.drawCentredString(WIDTH / 2, final_y, line)
        final_y -= 13
    c.setFillColor(PRIMARY_SOFT)
    c.setFont("Helvetica", 7.2)
    c.drawCentredString(WIDTH / 2, 101,
                        "Guia preparado para SEB_3.10.2.920_SetupBundle.exe")


def generate():
    OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    c = canvas.Canvas(str(OUTPUT), pagesize=A4, pageCompression=1)
    c.setTitle("Instalação do Safe Exam Browser - passo a passo")
    c.setSubject("Guia ilustrado para instalar o SEB 3.10.2.920 no Windows")
    c.setAuthor("Moodle Security")

    draw_cover(c)
    c.showPage()
    draw_overview(c)
    c.showPage()
    draw_download_page(c)
    c.showPage()
    draw_install_page(c)
    c.showPage()
    draw_finish_page(c)
    c.showPage()
    c.save()
    print(OUTPUT)


if __name__ == "__main__":
    generate()
