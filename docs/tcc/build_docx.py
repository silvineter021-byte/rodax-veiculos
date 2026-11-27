from pathlib import Path
from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

ROOT = Path(__file__).parent
OUTPUT = ROOT / 'RODAX_TCC_Completo.docx'
SOURCES = [
    ROOT / 'capitulo-1-introducao.md', ROOT / 'capitulo-2-fundamentacao.md',
    ROOT / 'capitulo-3-metodologia.md',
    ROOT / 'capitulo-4-requisitos.md', ROOT / 'capitulo-5-desenvolvimento.md',
    ROOT / 'capitulo-6-banco-de-dados.md', ROOT / 'capitulo-7-testes.md',
    ROOT / 'capitulo-8-resultados.md', ROOT / 'capitulo-9-conclusao.md',
    ROOT / 'referencias.md',
    ROOT / 'inventario-funcionalidades.md', ROOT / 'pendencias-tcc.md',
]

def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement('w:shd'); shd.set(qn('w:fill'), fill); tc_pr.append(shd)

def set_cell_margin(cell, top=90, start=90, bottom=90, end=90):
    tc = cell._tc; tcPr = tc.get_or_add_tcPr(); tcMar = tcPr.first_child_found_in('w:tcMar')
    if tcMar is None:
        tcMar = OxmlElement('w:tcMar'); tcPr.append(tcMar)
    for side, value in [('top', top), ('start', start), ('bottom', bottom), ('end', end)]:
        node = tcMar.find(qn('w:' + side))
        if node is None:
            node = OxmlElement('w:' + side); tcMar.append(node)
        node.set(qn('w:w'), str(value)); node.set(qn('w:type'), 'dxa')

def set_repeat_table_header(row):
    trPr = row._tr.get_or_add_trPr(); el = OxmlElement('w:tblHeader'); el.set(qn('w:val'), 'true'); trPr.append(el)

def format_run(run, size=12, bold=False, color=None, font='Times New Roman'):
    run.font.name = font; run._element.rPr.rFonts.set(qn('w:ascii'), font); run._element.rPr.rFonts.set(qn('w:hAnsi'), font)
    run.font.size = Pt(size); run.bold = bold
    if color: run.font.color.rgb = RGBColor(*color)

def add_text(p, text, style=None):
    if style: p.style = style
    # Minimal inline Markdown treatment for bold and code.
    chunks = text.split('**')
    for i, chunk in enumerate(chunks):
        if not chunk: continue
        if chunk.count('`') >= 2:
            bits = chunk.split('`')
            for j, bit in enumerate(bits):
                if bit:
                    r = p.add_run(bit); format_run(r, 11 if j % 2 else 12, bold=(i % 2 == 1), font='Consolas' if j % 2 else 'Times New Roman')
        else:
            r = p.add_run(chunk); format_run(r, bold=(i % 2 == 1))

def markdown_table(doc, lines):
    rows = [[c.strip() for c in line.strip().strip('|').split('|')] for line in lines if '|' in line]
    if len(rows) < 2: return
    rows = [rows[0]] + [r for r in rows[2:] if len(r) == len(rows[0])]
    table = doc.add_table(rows=1, cols=len(rows[0])); table.style = 'Table Grid'; table.autofit = True
    header = table.rows[0]; set_repeat_table_header(header)
    for i, text in enumerate(rows[0]):
        cell = header.cells[i]; set_cell_shading(cell, '17365D'); set_cell_margin(cell)
        cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
        p = cell.paragraphs[0]; p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run(text); format_run(r, 9, True, (255,255,255))
    for n, row in enumerate(rows[1:]):
        cells = table.add_row().cells
        for i, text in enumerate(row):
            cell = cells[i]; set_cell_margin(cell); cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            if n % 2: set_cell_shading(cell, 'F2F6FA')
            p = cell.paragraphs[0]; r = p.add_run(text.replace('`','')); format_run(r, 8.5)
    doc.add_paragraph()

def add_markdown(doc, path):
    lines = path.read_text(encoding='utf-8').splitlines(); i = 0; in_code = False
    while i < len(lines):
        line = lines[i]
        if line.startswith('```'):
            in_code = not in_code; i += 1; continue
        if in_code:
            p = doc.add_paragraph(); p.paragraph_format.left_indent = Cm(0.7); p.paragraph_format.space_after = Pt(0)
            r = p.add_run(line); format_run(r, 8.5, font='Consolas'); i += 1; continue
        if line.startswith('|') and i + 1 < len(lines) and lines[i+1].startswith('|---'):
            table_lines = [line, lines[i+1]]; i += 2
            while i < len(lines) and lines[i].startswith('|'):
                table_lines.append(lines[i]); i += 1
            markdown_table(doc, table_lines); continue
        if line.startswith('# '):
            p = doc.add_paragraph(style='Heading 1'); add_text(p, line[2:]); p.alignment = WD_ALIGN_PARAGRAPH.LEFT
        elif line.startswith('## '):
            p = doc.add_paragraph(style='Heading 1'); add_text(p, line[3:])
        elif line.startswith('### '):
            p = doc.add_paragraph(style='Heading 2'); add_text(p, line[4:])
        elif line.startswith('- '):
            p = doc.add_paragraph(style='List Bullet'); add_text(p, line[2:])
        elif line.strip():
            p = doc.add_paragraph(); p.paragraph_format.first_line_indent = Cm(1.25); add_text(p, line)
        i += 1

doc = Document()
section = doc.sections[0]
section.top_margin = Cm(3); section.left_margin = Cm(3); section.bottom_margin = Cm(2); section.right_margin = Cm(2)
styles = doc.styles
styles['Normal'].font.name = 'Times New Roman'; styles['Normal']._element.rPr.rFonts.set(qn('w:hAnsi'), 'Times New Roman'); styles['Normal'].font.size = Pt(12)
styles['Normal'].paragraph_format.line_spacing = 1.5; styles['Normal'].paragraph_format.space_after = Pt(0)
for name, size in [('Title', 16), ('Heading 1', 14), ('Heading 2', 12)]:
    style = styles[name]; style.font.name = 'Times New Roman'; style._element.rPr.rFonts.set(qn('w:hAnsi'), 'Times New Roman'); style.font.size = Pt(size); style.font.bold = True; style.font.color.rgb = RGBColor(0,0,0)

for _ in range(7): doc.add_paragraph()
p = doc.add_paragraph(style='Title'); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; add_text(p, 'RODAX Marketplace de Veículos', 'Title')
p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run('Trabalho de Conclusão de Curso'); format_run(r, 14, True)
doc.add_paragraph()
p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run('Curso Técnico em Informática'); format_run(r, 12)
p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run('Colégio Senhor do Bonfim'); format_run(r, 12)
for _ in range(12): doc.add_paragraph()
p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run('Japeri - RJ'); format_run(r, 12)
p = doc.add_paragraph(); p.alignment = WD_ALIGN_PARAGRAPH.CENTER; r = p.add_run('2026'); format_run(r, 12)

for source in SOURCES:
    doc.add_page_break(); add_markdown(doc, source)

doc.save(OUTPUT)
print(OUTPUT)
