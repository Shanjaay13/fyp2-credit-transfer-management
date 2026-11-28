"""Render fictional, private credit-transfer evidence for the local portal walkthrough."""
import json
from pathlib import Path
import sys
from xml.sax.saxutils import escape

from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.utils import ImageReader
from reportlab.platypus import Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle

root = Path(sys.argv[1]).resolve()
logo = ImageReader(sys.argv[2])
logo_width, logo_height = logo.getSize()
ink = colors.HexColor("#243348")
muted = colors.HexColor("#526176")
line = colors.HexColor("#CFD7E2")
title_style = ParagraphStyle("Heading", fontName="Helvetica-Bold", fontSize=20, leading=24, spaceAfter=12, textColor=ink)
body_style = ParagraphStyle("Body", fontName="Helvetica", fontSize=10, leading=15, spaceAfter=10, textColor=ink)
label_style = ParagraphStyle("Label", parent=body_style, fontName="Helvetica-Bold")
heading_style = ParagraphStyle("Table heading", parent=label_style, textColor=colors.white)


def para(text, style=body_style):
    return Paragraph(escape(str(text)), style)


def table(rows, widths, has_header=False):
    data = [
        [para(value, heading_style if has_header and i == 0 else body_style) for value in row]
        for i, row in enumerate(rows)
    ]
    out = Table(data, colWidths=widths, repeatRows=1 if has_header else 0, hAlign="LEFT")
    out.setStyle(TableStyle([
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 8),
        ("RIGHTPADDING", (0, 0), (-1, -1), 8),
        ("TOPPADDING", (0, 0), (-1, -1), 7),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 7),
        ("LINEBELOW", (0, 0), (-1, -1), 0.5, line),
        ("BACKGROUND", (0, 0), (-1, 0), ink if has_header else colors.HexColor("#F0F4F8")),
    ]))
    return out


def header(canvas, doc):
    canvas.saveState()
    canvas.drawImage(logo, 44, A4[1] - 91, width=145, height=145 * logo_height / logo_width, mask="auto")
    canvas.setFillColor(colors.HexColor("#8C2D22"))
    canvas.setFont("Helvetica-Bold", 9)
    canvas.drawRightString(A4[0] - 44, A4[1] - 67, "FICTIONAL TEST DOCUMENT")
    canvas.setStrokeColor(line)
    canvas.line(44, 44, A4[0] - 44, 44)
    canvas.setFillColor(muted)
    canvas.setFont("Helvetica", 8)
    canvas.drawString(44, 29, "Raffles Academic Hub | Fictional exercise copy | No official issue or signature")
    canvas.drawRightString(A4[0] - 44, 29, str(doc.page))
    canvas.restoreState()


def evidence(record, width):
    kind = record["kind"]
    subjects = record["subjects"]
    prior = [("Prior institution", record["institution"]), ("Prior qualification", record["qualification"])]
    if kind == "transcript":
        rows = [["Prior code", "Prior module", "Credits", "Original grade"]]
        grades = ("B+", "B", "A-", "B+", "B")
        rows.extend([row.get("source_code", f"WB{101 + i}"), row["name"], row["credits"], row.get("grade", grades[i % len(grades)])]
                    for i, row in enumerate(subjects))
        return [table(prior, [145, width - 145]), Spacer(1, 12), table(rows, [65, width - 200, 55, 80], True),
                Spacer(1, 10), para("Grading scale for this exercise: 4.00 GPA. Verify authentic results against the issuing institution before using an operational case.")]
    if kind == "syllabus":
        focus = ("Explain core concepts and apply them to a worked problem.", "Analyse a realistic dataset or scenario and justify the method used.",
                 "Evaluate implementation choices and document the results.")
        return [
            *[element for i, row in enumerate(subjects) for element in [
                para(f"WB{101 + i}  {row['name']}", label_style),
                table([["Credits and level", f"{row['credits']} credits · prior diploma"],
                       ["Learning outcomes", focus[i % len(focus)] + " Communicate findings with supporting evidence."],
                       ["Content and learning hours", "Core theory (14 h), supervised practice (14 h), independent study (12 h)."],
                       ["Assessment", "Applied coursework 60%; written assessment 40%."]], [155, width - 155]),
                Spacer(1, 10)]],
        ]
    if kind == "credit_transfer":
        rows = [["Prior module", "Receiving module", "Credits requested"]]
        rows.extend([f"WB{101 + i} {row['name']}", f"{row['code']} {row['name']}", row["credits"]] for i, row in enumerate(subjects[:2]))
        return [table(prior, [145, width - 145]), Spacer(1, 12), table(rows, [195, width - 270, 75], True),
                Spacer(1, 8), para("Applicant request for academic review. Verify the original grade and course equivalence before recording a recommendation.")]
    if kind == "application_checklist":
        return [table([["Document group", "Check at intake"], ["Registration", "Application for admission and payment schedule"],
                       ["Academic qualifications", "Official transcript and previous qualification evidence"],
                       ["Credit transfer", "Exemption request and module outlines where needed"],
                       ["Finance", "Payment proof and finance record before activation"]],
                      [145, width - 145], True)]
    if kind == "registration_plan":
        rows = [["Teaching term", "Receiving module", "Credits"]]
        rows.extend([row["term"], row["code"] + " " + row["name"], row["credits"]] for row in subjects)
        return [table(rows, [90, width - 145, 55], True), Spacer(1, 10), para("Reviewed schedule on file for the fictional registration.")]
    if kind == "payment":
        return [table([["Finance reference", record["payment"]],
                       ["Verification", "Recorded for a fictitious enrolment. No payment was taken."]], [145, width - 145])]
    return [table([["Programme applied for", record["programme_name"]], ["Entry route", "Credit transfer" if record["institution"] else "Standard admission"],
                   ["Prior institution", record["institution"] or "Recorded separately when applicable"],
                   ["Supporting information", "See the case checklist and documents."]], [145, width - 145])]


for record in json.load(sys.stdin):
    path = (root / record["path"]).resolve()
    if not path.is_relative_to(root):
        raise ValueError("Output must remain in private file storage")
    path.parent.mkdir(parents=True, exist_ok=True)
    doc = SimpleDocTemplate(str(path), pagesize=A4, leftMargin=44, rightMargin=44, topMargin=108,
                            bottomMargin=57, title=record["title"], author="Raffles Academic Hub test data")
    width = doc.width
    identity = [
        ["Applicant / student", record["name"]],
        ["Case reference", record["reference"]],
        ["Receiving programme", f"{record['programme']} · {record['programme_name']}"],
        ["Admission intake", record["intake"]],
    ]
    if record["student_id"]:
        identity.append(["Student ID", record["student_id"]])
    doc.build([para(record["title"], title_style), table(identity, [145, width - 145]),
               Spacer(1, 18), *evidence(record, width)], onFirstPage=header, onLaterPages=header)
