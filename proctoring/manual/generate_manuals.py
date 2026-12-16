"""Generate the localized pre-exam manuals shipped with the Proctoring plugin.

Run from any directory with:

    python manual/generate_manuals.py

The generated files are committed because the Moodle endpoint serves them
directly. ReportLab is only needed when the manuals are redesigned.
"""

from pathlib import Path

from reportlab.lib.colors import HexColor, white
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase.pdfmetrics import stringWidth
from reportlab.pdfgen import canvas


ROOT = Path(__file__).resolve().parent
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
WARNING = HexColor("#C2413B")


CONTENT = {
    "pt_br": {
        "meta_title": "Guia visual da prova online",
        "meta_subject": "Orientações de acesso e monitoramento da prova online",
        "brand": "Moodle  |  GUIA RÁPIDO DA PROVA ONLINE",
        "footer": "Manual de orientações para a prova online",
        "cover_title": ["Sua prova,", "passo a passo"],
        "cover_subtitle": "Veja como entrar, preparar a câmera e fazer a avaliação sem complicação.",
        "cover_badge": "LEIA ANTES DE COMEÇAR",
        "learn_title": "Neste guia, você vai ver como:",
        "learn": [
            "entrar na prova pelo Moodle",
            "preparar o computador e o ambiente",
            "liberar a câmera e seguir as verificações",
            "entender os cuidados durante a prova",
        ],
        "cover_note": "Leitura rápida  |  5 etapas  |  Só o que você precisa saber",
        "overview_kicker": "VISÃO GERAL",
        "overview_title": "Seu caminho até a prova",
        "overview_intro": "Veja o caminho completo. Depois, cada etapa aparece com orientações simples.",
        "steps": [
            ("Moodle", "Acesse pelo Moodle", "browser"),
            ("Ambiente", "Prepare o local", "room"),
            ("Câmera", "Libere o acesso", "camera"),
            ("Verificações", "Siga o que aparecer", "checklist"),
            ("Prova", "Faça a avaliação", "exam"),
        ],
        "rule_title": "Regra simples",
        "rule_text": "Entre pelo Moodle e prepare tudo antes de clicar em Iniciar a avaliação.",
        "prepare_kicker": "ETAPAS 1 E 2",
        "prepare_title": "Entre pelo Moodle e prepare o ambiente",
        "prepare_intro": "Faça isso antes de iniciar. Assim, você evita interrupções durante a prova.",
        "prepare_cards": [
            {
                "number": "1",
                "icon": "browser",
                "title": "Entre na prova pelo Moodle",
                "body": "Abra o Moodle, entre no curso e escolha a avaliação.",
                "bullets": [
                    "Use sua conta institucional.",
                    "Leia os avisos da página antes de continuar.",
                    "Não procure a prova por outro endereço.",
                ],
            },
            {
                "number": "2",
                "icon": "room",
                "title": "Organize o computador e o ambiente",
                "body": "Deixe tudo pronto antes de clicar em iniciar.",
                "bullets": [
                    "Use computador ou notebook e mantenha-o ligado na energia.",
                    "Escolha um lugar silencioso, bem iluminado e com internet estável.",
                    "Fique sozinho e afaste celular, tablet, fones e relógio inteligente.",
                ],
            },
        ],
        "start_callout": "Tudo pronto? Clique em Iniciar a avaliação.",
        "checks_kicker": "ETAPAS 3 E 4",
        "checks_title": "Prepare a câmera e siga as conferências",
        "checks_intro": "A tela mostra o que fazer. Termine uma etapa antes de seguir para a próxima.",
        "checks_cards": [
            {
                "number": "3",
                "icon": "camera",
                "label": "ROSTO BEM VISIVEL",
                "title": "Permita e ajuste a câmera",
                "body": "Quando o Moodle ou o navegador pedir, clique em Permitir.",
                "bullets": [
                    "Deixe o rosto inteiro visível.",
                    "Mantenha a lente limpa e descoberta.",
                    "Evite ficar de costas para a luz.",
                ],
            },
            {
                "number": "4",
                "icon": "checklist",
                "label": "SIGA UMA ETAPA POR VEZ",
                "title": "Faça as verificações",
                "body": "A tela pode pedir rosto, documento ou compartilhamento de tela.",
                "bullets": [
                    "Mostre o documento somente quando for pedido.",
                    "Siga cada orientação que aparecer na tela.",
                    "Espere a confirmação antes de continuar.",
                ],
            },
        ],
        "exam_kicker": "ETAPA 5",
        "exam_title": "Durante a prova, mantenha tudo estável",
        "exam_intro": "O monitoramento pode registrar imagens e alertas conforme as regras da avaliação.",
        "exam_card_title": "Faça a prova",
        "exam_card_bullets": [
            "Fique no enquadramento da câmera.",
            "Mantenha a atenção na avaliação.",
            "Finalize pelo botão mostrado na tela.",
        ],
        "helps_title": "O que ajuda",
        "helps": [
            "Ficar sozinho no ambiente.",
            "Manter rosto e ombros visíveis.",
            "Seguir os avisos apresentados na tela.",
        ],
        "avoid_title": "O que não fazer",
        "avoid": [
            "Usar celular ou outros dispositivos.",
            "Deixar outra pessoa aparecer na câmera.",
            "Sair do lugar ou cobrir a câmera.",
        ],
        "warning": "Se os avisos se repetirem, a prova pode ser analisada ou interrompida.",
        "closing": "Tudo certo? Feche este manual, volte ao Moodle e inicie a avaliação.",
    },
    "en": {
        "meta_title": "Online exam visual guide",
        "meta_subject": "Online exam access and monitoring guidance",
        "brand": "Moodle  |  QUICK ONLINE EXAM GUIDE",
        "footer": "Online exam instructions manual",
        "cover_title": ["Your exam,", "step by step"],
        "cover_subtitle": "See how to sign in, prepare your camera and take the exam without complications.",
        "cover_badge": "READ BEFORE YOU START",
        "learn_title": "This guide shows you how to:",
        "learn": [
            "open the exam through Moodle",
            "prepare your computer and room",
            "allow the camera and complete checks",
            "follow the rules during the exam",
        ],
        "cover_note": "Quick read  |  5 steps  |  Only what you need to know",
        "overview_kicker": "OVERVIEW",
        "overview_title": "Your path to the exam",
        "overview_intro": "See the full path first. Each step is explained on the following pages.",
        "steps": [
            ("Moodle", "Access through Moodle", "browser"),
            ("Room", "Prepare the space", "room"),
            ("Camera", "Allow access", "camera"),
            ("Checks", "Follow the screen", "checklist"),
            ("Exam", "Take the assessment", "exam"),
        ],
        "rule_title": "Simple rule",
        "rule_text": "Enter through Moodle and prepare everything before selecting Start assessment.",
        "prepare_kicker": "STEPS 1 AND 2",
        "prepare_title": "Enter through Moodle and prepare your space",
        "prepare_intro": "Do this before you start to avoid interruptions during the exam.",
        "prepare_cards": [
            {
                "number": "1",
                "icon": "browser",
                "title": "Open the exam through Moodle",
                "body": "Open Moodle, enter the course and select the assessment.",
                "bullets": [
                    "Use your institutional account.",
                    "Read the page notices before continuing.",
                    "Do not look for the exam at another address.",
                ],
            },
            {
                "number": "2",
                "icon": "room",
                "title": "Prepare your computer and room",
                "body": "Get everything ready before selecting start.",
                "bullets": [
                    "Use a desktop or laptop and keep it connected to power.",
                    "Choose a quiet, well-lit place with a stable internet connection.",
                    "Stay alone and put away phones, tablets, headphones and smartwatches.",
                ],
            },
        ],
        "start_callout": "Ready? Select Start assessment.",
        "checks_kicker": "STEPS 3 AND 4",
        "checks_title": "Prepare the camera and complete the checks",
        "checks_intro": "The screen tells you what to do. Finish one step before moving to the next.",
        "checks_cards": [
            {
                "number": "3",
                "icon": "camera",
                "label": "KEEP YOUR FACE VISIBLE",
                "title": "Allow and adjust the camera",
                "body": "When Moodle or your browser asks, select Allow.",
                "bullets": [
                    "Keep your whole face visible.",
                    "Keep the camera lens clean and uncovered.",
                    "Avoid sitting with a bright light behind you.",
                ],
            },
            {
                "number": "4",
                "icon": "checklist",
                "label": "FOLLOW ONE STEP AT A TIME",
                "title": "Complete the checks",
                "body": "The screen may request your face, ID or screen sharing.",
                "bullets": [
                    "Show your ID only when requested.",
                    "Follow each instruction shown on screen.",
                    "Wait for confirmation before continuing.",
                ],
            },
        ],
        "exam_kicker": "STEP 5",
        "exam_title": "Keep everything stable during the exam",
        "exam_intro": "Monitoring may record images and alerts according to the assessment rules.",
        "exam_card_title": "Take the exam",
        "exam_card_bullets": [
            "Stay in the camera frame.",
            "Keep your attention on the assessment.",
            "Submit using the button shown on screen.",
        ],
        "helps_title": "What helps",
        "helps": [
            "Stay alone in the room.",
            "Keep your face and shoulders visible.",
            "Follow any notice shown on screen.",
        ],
        "avoid_title": "What not to do",
        "avoid": [
            "Using a phone or another device.",
            "Allowing another person into the camera frame.",
            "Leaving your seat or covering the camera.",
        ],
        "warning": "Repeated alerts may cause the exam to be reviewed or interrupted.",
        "closing": "All set? Close this guide, return to Moodle and start the assessment.",
    },
    "es": {
        "meta_title": "Guía visual del examen en línea",
        "meta_subject": "Orientaciones de acceso y supervisión del examen en línea",
        "brand": "Moodle  |  GUÍA RÁPIDA DEL EXAMEN EN LÍNEA",
        "footer": "Manual de orientaciones para el examen en línea",
        "cover_title": ["Tu examen,", "paso a paso"],
        "cover_subtitle": "Mira cómo entrar, preparar la cámara y realizar el examen sin complicaciones.",
        "cover_badge": "LEE ANTES DE COMENZAR",
        "learn_title": "En esta guía verás cómo:",
        "learn": [
            "entrar al examen por Moodle",
            "preparar la computadora y el ambiente",
            "permitir la cámara y completar las verificaciones",
            "seguir las reglas durante el examen",
        ],
        "cover_note": "Lectura rápida  |  5 pasos  |  Solo lo que necesitas saber",
        "overview_kicker": "VISTA GENERAL",
        "overview_title": "Tu camino hasta el examen",
        "overview_intro": "Mira primero el recorrido completo. Después, cada paso aparece con orientaciones simples.",
        "steps": [
            ("Moodle", "Accede por Moodle", "browser"),
            ("Ambiente", "Prepara el lugar", "room"),
            ("Cámara", "Permite el acceso", "camera"),
            ("Verificaciones", "Sigue la pantalla", "checklist"),
            ("Examen", "Realiza la evaluación", "exam"),
        ],
        "rule_title": "Regla sencilla",
        "rule_text": "Entra por Moodle y prepara todo antes de seleccionar Iniciar la evaluación.",
        "prepare_kicker": "PASOS 1 Y 2",
        "prepare_title": "Entra por Moodle y prepara el ambiente",
        "prepare_intro": "Haz esto antes de comenzar para evitar interrupciones durante el examen.",
        "prepare_cards": [
            {
                "number": "1",
                "icon": "browser",
                "title": "Entra al examen por Moodle",
                "body": "Abre Moodle, entra al curso y selecciona la evaluación.",
                "bullets": [
                    "Usa tu cuenta institucional.",
                    "Lee los avisos de la página antes de continuar.",
                    "No busques el examen en otra dirección.",
                ],
            },
            {
                "number": "2",
                "icon": "room",
                "title": "Prepara la computadora y el ambiente",
                "body": "Deja todo listo antes de seleccionar iniciar.",
                "bullets": [
                    "Usa una computadora o portátil y mantenla conectada a la energía.",
                    "Elige un lugar silencioso, bien iluminado y con internet estable.",
                    "Quédate solo y aleja celulares, tabletas, auriculares y relojes inteligentes.",
                ],
            },
        ],
        "start_callout": "¿Todo listo? Selecciona Iniciar la evaluación.",
        "checks_kicker": "PASOS 3 Y 4",
        "checks_title": "Prepara la cámara y completa las verificaciones",
        "checks_intro": "La pantalla te muestra qué hacer. Termina un paso antes de seguir al próximo.",
        "checks_cards": [
            {
                "number": "3",
                "icon": "camera",
                "label": "MANTEN EL ROSTRO VISIBLE",
                "title": "Permite y ajusta la cámara",
                "body": "Cuando Moodle o el navegador lo pida, selecciona Permitir.",
                "bullets": [
                    "Mantén todo el rostro visible.",
                    "Mantén la lente limpia y descubierta.",
                    "Evita sentarte de espaldas a una luz fuerte.",
                ],
            },
            {
                "number": "4",
                "icon": "checklist",
                "label": "SIGUE UN PASO A LA VEZ",
                "title": "Completa las verificaciones",
                "body": "La pantalla puede pedir rostro, documento o compartir la pantalla.",
                "bullets": [
                    "Muestra el documento solo cuando se solicite.",
                    "Sigue cada orientación que aparezca en pantalla.",
                    "Espera la confirmación antes de continuar.",
                ],
            },
        ],
        "exam_kicker": "PASO 5",
        "exam_title": "Mantén todo estable durante el examen",
        "exam_intro": "La supervisión puede registrar imágenes y alertas según las reglas de la evaluación.",
        "exam_card_title": "Realiza el examen",
        "exam_card_bullets": [
            "Quédate dentro del encuadre de la cámara.",
            "Mantén la atención en la evaluación.",
            "Finaliza con el botón mostrado en pantalla.",
        ],
        "helps_title": "Lo que ayuda",
        "helps": [
            "Quedarte solo en el ambiente.",
            "Mantener rostro y hombros visibles.",
            "Seguir los avisos mostrados en pantalla.",
        ],
        "avoid_title": "Lo que no debes hacer",
        "avoid": [
            "Usar un celular u otro dispositivo.",
            "Dejar que otra persona aparezca en la cámara.",
            "Salir del lugar o cubrir la cámara.",
        ],
        "warning": "Si las alertas se repiten, el examen puede ser revisado o interrumpido.",
        "closing": "¿Todo listo? Cierra esta guía, vuelve a Moodle e inicia la evaluación.",
    },
}


def wrap_text(text, font, size, max_width):
    """Wrap a string to the requested width using ReportLab font metrics."""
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


def draw_wrapped(c, text, x, y, max_width, font="Helvetica", size=10, color=INK, leading=None):
    """Draw wrapped text from top to bottom and return the next y position."""
    leading = leading or size * 1.35
    c.setFont(font, size)
    c.setFillColor(color)
    for line in wrap_text(text, font, size, max_width):
        c.drawString(x, y, line)
        y -= leading
    return y


def draw_check(c, x, y, color=PRIMARY, negative=False):
    c.setFillColor(color)
    c.circle(x, y, 6, stroke=0, fill=1)
    c.setStrokeColor(white)
    c.setLineWidth(1.7)
    if negative:
        c.line(x - 2.5, y - 2.5, x + 2.5, y + 2.5)
        c.line(x - 2.5, y + 2.5, x + 2.5, y - 2.5)
    else:
        c.line(x - 3, y, x - 0.5, y - 2.5)
        c.line(x - 0.5, y - 2.5, x + 3.5, y + 3)


def draw_bullets(c, bullets, x, y, max_width, color=PRIMARY, negative=False, size=9.2, leading=12.2):
    for bullet in bullets:
        lines = wrap_text(bullet, "Helvetica", size, max_width - 24)
        # ReportLab positions text by its baseline. Keep the marker on the
        # visual centre of the complete line block instead of below it.
        icon_y = y - ((len(lines) - 1) * leading / 2) + size * 0.28
        draw_check(c, x + 6, icon_y, color=color, negative=negative)
        c.setFont("Helvetica", size)
        c.setFillColor(INK)
        line_y = y
        for line in lines:
            c.drawString(x + 20, line_y, line)
            line_y -= leading
        y = line_y - 3
    return y


def draw_number(c, number, x, y, radius=18):
    c.setFillColor(PRIMARY)
    c.circle(x, y, radius, stroke=0, fill=1)
    c.setFont("Helvetica-Bold", 12)
    c.setFillColor(white)
    c.drawCentredString(x, y - 4, number)


def draw_icon(c, kind, x, y, size=74, color=PRIMARY):
    """Draw a compact vector icon inside the supplied square."""
    c.setStrokeColor(color)
    c.setFillColor(color)
    c.setLineWidth(2.4)
    left = x
    bottom = y

    if kind == "browser":
        c.roundRect(left + 5, bottom + 12, size - 10, size - 24, 7, stroke=1, fill=0)
        c.line(left + 5, bottom + size - 25, left + size - 5, bottom + size - 25)
        for offset in (13, 21, 29):
            c.circle(left + offset, bottom + size - 19, 2, stroke=0, fill=1)
        c.setFont("Helvetica-Bold", 11)
        c.drawString(left + 18, bottom + 27, "Moodle")
        c.setLineWidth(1.5)
        c.line(left + 18, bottom + 23, left + size - 15, bottom + 23)
    elif kind == "room":
        c.line(left + 8, bottom + 35, left + size / 2, bottom + size - 8)
        c.line(left + size / 2, bottom + size - 8, left + size - 8, bottom + 35)
        c.line(left + 14, bottom + 35, left + 14, bottom + 8)
        c.line(left + size - 14, bottom + 35, left + size - 14, bottom + 8)
        c.line(left + 22, bottom + 23, left + size - 20, bottom + 23)
        c.roundRect(left + 29, bottom + 25, size - 56, 17, 3, stroke=1, fill=0)
        c.line(left + 27, bottom + 21, left + 24, bottom + 8)
        c.line(left + size - 23, bottom + 21, left + size - 20, bottom + 8)
    elif kind == "camera":
        c.roundRect(left + 5, bottom + 9, size - 10, size - 18, 8, stroke=1, fill=0)
        c.setFillColor(PRIMARY_SOFT)
        c.circle(left + size / 2, bottom + 42, 12, stroke=0, fill=1)
        c.setFillColor(color)
        c.circle(left + size / 2, bottom + 44, 9, stroke=0, fill=1)
        c.roundRect(left + size / 2 - 15, bottom + 16, 30, 18, 8, stroke=0, fill=1)
        c.setLineWidth(2)
        for dx, dy, sx, sy in ((12, 54, 12, 46), (12, 54, 20, 54), (size - 12, 54, size - 20, 54),
                                (size - 12, 54, size - 12, 46), (12, 17, 12, 25), (12, 17, 20, 17),
                                (size - 12, 17, size - 20, 17), (size - 12, 17, size - 12, 25)):
            c.line(left + dx, bottom + dy, left + sx, bottom + sy)
    elif kind == "checklist":
        c.roundRect(left + 8, bottom + 12, size - 25, size - 24, 6, stroke=1, fill=0)
        c.setLineWidth(1.7)
        for row in (bottom + 48, bottom + 36, bottom + 24):
            c.rect(left + 16, row - 3, 7, 7, stroke=1, fill=0)
            c.line(left + 18, row, left + 20, row - 2)
            c.line(left + 20, row - 2, left + 24, row + 3)
            c.line(left + 29, row, left + size - 23, row)
        c.roundRect(left + size - 30, bottom + 8, 27, 20, 5, stroke=1, fill=0)
        c.line(left + size - 24, bottom + 14, left + size - 9, bottom + 23)
        c.line(left + size - 9, bottom + 23, left + size - 13, bottom + 22)
    elif kind == "exam":
        c.circle(left + 28, bottom + 51, 10, stroke=0, fill=1)
        c.roundRect(left + 15, bottom + 25, 26, 20, 9, stroke=0, fill=1)
        c.setStrokeColor(INK)
        c.setLineWidth(3)
        c.line(left + 8, bottom + 18, left + size - 5, bottom + 18)
        c.line(left + 13, bottom + 18, left + 9, bottom + 4)
        c.line(left + size - 10, bottom + 18, left + size - 6, bottom + 4)
        c.setFillColor(PRIMARY_SOFT)
        c.setStrokeColor(color)
        c.roundRect(left + 33, bottom + 24, 31, 23, 4, stroke=1, fill=1)


def draw_header(c, data, kicker, page_number):
    c.setFillColor(PRIMARY_DARK)
    c.rect(0, HEIGHT - 46, WIDTH, 46, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 8.5)
    c.drawString(40, HEIGHT - 28, data["brand"])
    c.setFillColor(HexColor("#F2B8B8"))
    c.drawRightString(WIDTH - 40, HEIGHT - 28, kicker)
    c.setStrokeColor(LINE)
    c.setLineWidth(0.7)
    c.line(40, 32, WIDTH - 40, 32)
    c.setFont("Helvetica", 7.5)
    c.setFillColor(MUTED)
    c.drawString(40, 18, data["footer"])
    c.drawRightString(WIDTH - 40, 18, f"{page_number}  |  Moodle")


def draw_cover(c, data):
    c.setFillColor(PRIMARY_DARK)
    c.rect(0, 0, WIDTH, HEIGHT, stroke=0, fill=1)
    c.setFillColor(PRIMARY)
    c.circle(WIDTH + 5, HEIGHT - 10, 145, stroke=0, fill=1)
    c.circle(-15, 95, 95, stroke=0, fill=1)

    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 9)
    c.drawString(48, HEIGHT - 68, data["brand"])
    c.setFont("Helvetica-Bold", 30)
    c.drawString(48, HEIGHT - 135, data["cover_title"][0])
    c.drawString(48, HEIGHT - 174, data["cover_title"][1])
    draw_wrapped(c, data["cover_subtitle"], 48, HEIGHT - 210, 330, size=11.5,
                 color=HexColor("#F7DEDE"), leading=16)

    c.setFillColor(PRIMARY_MID)
    c.roundRect(48, HEIGHT - 300, 190, 28, 14, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 8)
    c.drawCentredString(143, HEIGHT - 290, data["cover_badge"])

    # Candidate at a desk.
    c.setFillColor(HexColor("#F1C39B"))
    c.circle(441, HEIGHT - 380, 22, stroke=0, fill=1)
    c.setFillColor(PRIMARY)
    c.circle(441, HEIGHT - 354, 24, stroke=0, fill=1)
    c.roundRect(412, HEIGHT - 435, 58, 50, 20, stroke=0, fill=1)
    c.setStrokeColor(HexColor("#E4A879"))
    c.setLineWidth(10)
    c.line(466, HEIGHT - 406, 495, HEIGHT - 438)
    c.setFillColor(INK)
    c.rect(414, HEIGHT - 361, 54, 8, stroke=0, fill=1)
    c.setFillColor(HexColor("#F5DADA"))
    c.setStrokeColor(PRIMARY_MID)
    c.setLineWidth(2.5)
    c.roundRect(366, HEIGHT - 452, 85, 55, 6, stroke=1, fill=1)
    c.setFillColor(INK)
    c.rect(348, HEIGHT - 462, 145, 8, stroke=0, fill=1)

    c.setFillColor(HexColor("#5C191D"))
    c.setStrokeColor(HexColor("#F0BBBB"))
    c.setLineWidth(1.7)
    c.roundRect(48, 112, 330, 162, 14, stroke=1, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 11)
    c.drawString(67, 245, data["learn_title"])
    y = 223
    for item in data["learn"]:
        lines = wrap_text(item, "Helvetica", 9.2, 260)
        draw_check(c, 74, y - ((len(lines) - 1) * 6) + 2.6, color=PRIMARY_MID)
        c.setFont("Helvetica", 9.2)
        c.setFillColor(HexColor("#FBEAEA"))
        line_y = y
        for line in lines:
            c.drawString(91, line_y, line)
            line_y -= 12
        y = line_y - 19

    c.setFont("Helvetica", 8)
    c.setFillColor(HexColor("#F4CFCF"))
    c.drawString(48, 69, data["cover_note"])


def draw_overview(c, data):
    draw_header(c, data, data["overview_kicker"], 2)
    c.setFont("Helvetica-Bold", 24)
    c.setFillColor(INK)
    c.drawString(40, HEIGHT - 88, data["overview_title"])
    draw_wrapped(c, data["overview_intro"], 40, HEIGHT - 112, WIDTH - 80, size=9.5, color=MUTED)

    cards = [
        (40, 470, 160, 200),
        (218, 470, 160, 200),
        (396, 470, 160, 200),
        (129, 245, 160, 200),
        (307, 245, 160, 200),
    ]
    for index, ((title, subtitle, icon), (x, y, w, h)) in enumerate(zip(data["steps"], cards), 1):
        c.setFillColor(PRIMARY_LIGHT if index % 2 else PAPER)
        c.setStrokeColor(LINE)
        c.setLineWidth(1)
        c.roundRect(x, y, w, h, 14, stroke=1, fill=1)
        draw_number(c, str(index), x + 24, y + h - 25, radius=17)
        draw_icon(c, icon, x + 43, y + 73, size=74, color=PRIMARY)
        c.setFillColor(INK)
        c.setFont("Helvetica-Bold", 11)
        c.drawCentredString(x + w / 2, y + 50, title)
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 8.2)
        c.drawCentredString(x + w / 2, y + 33, subtitle)

    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.roundRect(40, 72, WIDTH - 80, 105, 14, stroke=1, fill=1)
    c.setFillColor(PRIMARY)
    c.setFont("Helvetica-Bold", 11)
    c.drawString(60, 143, data["rule_title"])
    draw_wrapped(c, data["rule_text"], 60, 119, WIDTH - 120, size=9.4, color=INK, leading=13)


def draw_detail_card(c, card, x, y, w, h, label=None):
    c.setFillColor(PAPER)
    c.setStrokeColor(LINE)
    c.setLineWidth(1)
    c.roundRect(x, y, w, h, 14, stroke=1, fill=1)

    icon_w = 150
    c.setFillColor(PRIMARY_LIGHT)
    c.roundRect(x + 12, y + 12, icon_w, h - 24, 12, stroke=0, fill=1)
    draw_number(c, card["number"], x + 31, y + h - 32, radius=17)
    icon_shift = 13 if label else 0
    draw_icon(c, card["icon"], x + 49, y + h / 2 - 38 + icon_shift, size=76, color=PRIMARY)

    if label:
        c.setFillColor(PRIMARY)
        c.roundRect(x + 31, y + 26, 112, 22, 11, stroke=0, fill=1)
        c.setFillColor(white)
        c.setFont("Helvetica-Bold", 6.8)
        c.drawCentredString(x + 87, y + 34, label)

    text_x = x + 182
    text_width = w - 202
    body_leading = 12.5
    bullet_leading = 11.8
    body_lines = wrap_text(card["body"], "Helvetica", 9.2, text_width)
    bullet_lines = [
        wrap_text(bullet, "Helvetica", 9.1, text_width - 24)
        for bullet in card["bullets"]
    ]

    # Work with baseline offsets and their real visual bounds. This keeps the
    # complete title/body/list group centred even when a translation wraps.
    body_first_offset = -25
    bullet_first_offset = body_first_offset - len(body_lines) * body_leading - 8
    visual_top = 15 * 0.75
    visual_bottom = -15 * 0.20

    for index in range(len(body_lines)):
        baseline = body_first_offset - index * body_leading
        visual_top = max(visual_top, baseline + 9.2 * 0.75)
        visual_bottom = min(visual_bottom, baseline - 9.2 * 0.20)

    baseline = bullet_first_offset
    for lines in bullet_lines:
        for index in range(len(lines)):
            line_baseline = baseline - index * bullet_leading
            visual_top = max(visual_top, line_baseline + 9.1 * 0.75)
            visual_bottom = min(visual_bottom, line_baseline - 9.1 * 0.20)
        baseline -= len(lines) * bullet_leading + 3

    title_y = y + h / 2 - (visual_top + visual_bottom) / 2

    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 15)
    c.drawString(text_x, title_y, card["title"])
    body_y = draw_wrapped(c, card["body"], text_x, title_y - 25, text_width,
                          size=9.2, color=MUTED, leading=body_leading)
    draw_bullets(c, card["bullets"], text_x, body_y - 8, text_width,
                 size=9.1, leading=bullet_leading)


def draw_prepare(c, data):
    draw_header(c, data, data["prepare_kicker"], 3)
    c.setFont("Helvetica-Bold", 23)
    c.setFillColor(INK)
    c.drawString(40, HEIGHT - 88, data["prepare_title"])
    draw_wrapped(c, data["prepare_intro"], 40, HEIGHT - 113, WIDTH - 80, size=9.5, color=MUTED)

    draw_detail_card(c, data["prepare_cards"][0], 40, 449, WIDTH - 80, 210)
    draw_detail_card(c, data["prepare_cards"][1], 40, 215, WIDTH - 80, 210)

    c.setFillColor(PRIMARY_DARK)
    c.roundRect(40, 67, WIDTH - 80, 76, 14, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 13)
    c.drawCentredString(WIDTH / 2, 98, data["start_callout"])


def draw_checks(c, data):
    draw_header(c, data, data["checks_kicker"], 4)
    c.setFont("Helvetica-Bold", 22)
    c.setFillColor(INK)
    c.drawString(40, HEIGHT - 88, data["checks_title"])
    draw_wrapped(c, data["checks_intro"], 40, HEIGHT - 113, WIDTH - 80, size=9.5, color=MUTED)

    draw_detail_card(c, data["checks_cards"][0], 40, 410, WIDTH - 80, 248,
                     label=data["checks_cards"][0]["label"])
    draw_detail_card(c, data["checks_cards"][1], 40, 137, WIDTH - 80, 248,
                     label=data["checks_cards"][1]["label"])


def draw_exam(c, data):
    draw_header(c, data, data["exam_kicker"], 5)
    c.setFont("Helvetica-Bold", 22)
    c.setFillColor(INK)
    c.drawString(40, HEIGHT - 88, data["exam_title"])
    draw_wrapped(c, data["exam_intro"], 40, HEIGHT - 113, WIDTH - 80, size=9.5, color=MUTED)

    c.setFillColor(PRIMARY_LIGHT)
    c.roundRect(40, 505, WIDTH - 80, 168, 16, stroke=0, fill=1)
    draw_icon(c, "exam", 77, 548, size=94, color=PRIMARY)
    draw_number(c, "5", 235, 625, radius=18)
    c.setFillColor(INK)
    c.setFont("Helvetica-Bold", 16)
    c.drawString(265, 620, data["exam_card_title"])
    draw_bullets(c, data["exam_card_bullets"], 260, 589, 265, size=9.4, leading=12.2)

    box_y = 235
    box_h = 220
    box_w = 246
    c.setFillColor(SUCCESS_LIGHT)
    c.roundRect(40, box_y, box_w, box_h, 15, stroke=0, fill=1)
    c.setFillColor(SUCCESS)
    c.setFont("Helvetica-Bold", 13)
    helps_title_y = box_y + box_h / 2 + 29
    c.drawString(60, helps_title_y, data["helps_title"])
    draw_bullets(c, data["helps"], 60, helps_title_y - 36, box_w - 40,
                 color=SUCCESS, size=9, leading=12)

    c.setFillColor(PRIMARY_LIGHT)
    c.roundRect(310, box_y, box_w, box_h, 15, stroke=0, fill=1)
    c.setFillColor(PRIMARY_MID)
    c.setFont("Helvetica-Bold", 13)
    avoid_title_y = box_y + box_h / 2 + 50
    c.drawString(330, avoid_title_y, data["avoid_title"])
    warning_y = draw_bullets(c, data["avoid"], 330, avoid_title_y - 36, box_w - 40,
                             color=PRIMARY_MID, negative=True, size=9, leading=12)
    draw_wrapped(c, data["warning"], 330, warning_y - 8, box_w - 40,
                 font="Helvetica-Bold", size=8.4, color=WARNING, leading=11)

    c.setFillColor(PRIMARY_DARK)
    c.roundRect(40, 67, WIDTH - 80, 105, 14, stroke=0, fill=1)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 11)
    lines = wrap_text(data["closing"], "Helvetica-Bold", 11, WIDTH - 130)
    y = 123 + (len(lines) - 1) * 6
    for line in lines:
        c.drawCentredString(WIDTH / 2, y, line)
        y -= 15


def generate(language, data):
    output = ROOT / language / "manual-instrucoes-prova.pdf"
    output.parent.mkdir(parents=True, exist_ok=True)
    c = canvas.Canvas(str(output), pagesize=A4, pageCompression=1)
    c.setTitle(data["meta_title"])
    c.setAuthor("Moodle")
    c.setSubject(data["meta_subject"])

    draw_cover(c, data)
    c.showPage()
    draw_overview(c, data)
    c.showPage()
    draw_prepare(c, data)
    c.showPage()
    draw_checks(c, data)
    c.showPage()
    draw_exam(c, data)
    c.showPage()
    c.save()
    return output


if __name__ == "__main__":
    for lang, localized_content in CONTENT.items():
        print(generate(lang, localized_content))
