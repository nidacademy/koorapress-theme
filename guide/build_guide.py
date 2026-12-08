"""Build the KooraPress user guide PDF.

    python3 annotate.py      # numbered markers on the screenshots
    python3 build_guide.py   # -> KooraPress-Guide.pdf

Screenshots live in shots/ (clean) and annotated/ (with markers).
"""
from pathlib import Path
from PIL import Image, ImageDraw
from annotate import MARKS, marker
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.platypus import (Flowable, BaseDocTemplate, Frame, PageTemplate, Paragraph, Spacer, Image as RLImage,
                                PageBreak, Table, TableStyle, KeepTogether, NextPageTemplate, CondPageBreak)
from reportlab.platypus.tableofcontents import TableOfContents

HERE = Path(__file__).parent
OUT = HERE / 'KooraPress-Guide.pdf'
TMP = HERE / '.jpg'
TMP.mkdir(exist_ok=True)

PURPLE = colors.HexColor('#5b2a9c')
DARK = colors.HexColor('#1b1230')
SOFT = colors.HexColor('#6b6380')
LINE = colors.HexColor('#e4e0ee')
TINT = colors.HexColor('#f3f0fa')
YELLOW = colors.HexColor('#fff8d6')
PAGE_W, PAGE_H = A4
MARGIN = 20 * mm
TEXT_W = PAGE_W - 2 * MARGIN

VERSIONS = 'KooraPress Theme 2.0.17 · KooraPress Core 3.3.81 · KooraPress Plugin 1.4.2'

# ---------- styles ----------
base = dict(fontName='Helvetica', fontSize=10, leading=14.5, textColor=DARK)
S = {
    'body': ParagraphStyle('body', **base, spaceAfter=6),
    'small': ParagraphStyle('small', **{**base, 'fontSize': 8.5, 'leading': 12, 'textColor': SOFT}),
    'cap': ParagraphStyle('cap', **{**base, 'fontSize': 8.5, 'leading': 12, 'textColor': SOFT}, spaceBefore=3, spaceAfter=10),
    'part': ParagraphStyle('part', fontName='Helvetica-Bold', fontSize=26, leading=32, textColor=PURPLE, spaceAfter=6),
    'partnum': ParagraphStyle('partnum', fontName='Helvetica-Bold', fontSize=9, leading=12, textColor=PURPLE, spaceAfter=4),
    'partsub': ParagraphStyle('partsub', **{**base, 'fontSize': 12, 'leading': 17, 'textColor': SOFT}, spaceAfter=18),
    'h2': ParagraphStyle('h2', fontName='Helvetica-Bold', fontSize=15, leading=19, textColor=DARK, spaceBefore=12, spaceAfter=5),
    'h3': ParagraphStyle('h3', fontName='Helvetica-Bold', fontSize=11.5, leading=15, textColor=PURPLE, spaceBefore=10, spaceAfter=4),
    'step': ParagraphStyle('step', **base, leftIndent=18, bulletIndent=0, spaceAfter=4),
    'bullet': ParagraphStyle('bullet', **base, leftIndent=14, bulletIndent=2, spaceAfter=3),
    'note': ParagraphStyle('note', **{**base, 'fontSize': 9.5, 'leading': 13.5}),
    'cell': ParagraphStyle('cell', **{**base, 'fontSize': 9, 'leading': 12.5}),
    'cellb': ParagraphStyle('cellb', **{**base, 'fontName': 'Helvetica-Bold', 'fontSize': 9, 'leading': 12.5}),
    'toc1': ParagraphStyle('toc1', fontName='Helvetica-Bold', fontSize=9.8, leading=13, spaceBefore=5, textColor=DARK),
    'toc2': ParagraphStyle('toc2', fontName='Helvetica', fontSize=8.6, leading=11.2, leftIndent=14, textColor=SOFT),
}

story = []
_head = [None]
P = lambda t, s='body': story.append(Paragraph(t, S[s]))


def part(num, title, sub):
    story.append(NextPageTemplate('normal'))
    story.append(PageBreak() if num == 0 else CondPageBreak(110 * mm))
    story.append(Spacer(1, 6 * mm if num == 0 else 10 * mm))
    story.append(Rule())
    story.append(Spacer(1, 5 * mm))
    story.append(Paragraph(f'PART {num}', S['partnum']))
    h = Paragraph(title, S['part'])
    h._toc = (0, f'Part {num} · {title}')
    story.append(h)
    story.append(Paragraph(sub, S['partsub']))


def h2(t):
    story.append(CondPageBreak(45 * mm))
    h = Paragraph(t, S['h2'])
    h._toc = (1, t)
    story.append(h)
    _head[0] = len(story) - 1


def h3(t):
    story.append(CondPageBreak(30 * mm))
    P(t, 'h3')


def steps(items):
    for i, t in enumerate(items, 1):
        story.append(Paragraph(t, S['step'], bulletText=f'{i}.'))


def bullets(items):
    for t in items:
        story.append(Paragraph(t, S['bullet'], bulletText='•'))


def box(text, kind='tip'):
    label = {'tip': 'Tip', 'note': 'Note', 'warn': 'Important'}[kind]
    bg = {'tip': TINT, 'note': colors.HexColor('#f5f5f7'), 'warn': YELLOW}[kind]
    t = Table([[Paragraph(f'<b>{label}.</b> {text}', S['note'])]], colWidths=[TEXT_W])
    t.setStyle(TableStyle([('BACKGROUND', (0, 0), (-1, -1), bg), ('LEFTPADDING', (0, 0), (-1, -1), 10),
                           ('RIGHTPADDING', (0, 0), (-1, -1), 10), ('TOPPADDING', (0, 0), (-1, -1), 7),
                           ('BOTTOMPADDING', (0, 0), (-1, -1), 7), ('LINEBEFORE', (0, 0), (0, -1), 3, PURPLE)]))
    story.append(Spacer(1, 4))
    story.append(t)
    story.append(Spacer(1, 8))


def table(rows, widths, head=True):
    data = [[Paragraph(c, S['cellb' if (head and r == 0) or c_i == 0 else 'cell']) for c_i, c in enumerate(row)]
            for r, row in enumerate(rows)]
    t = Table(data, colWidths=[w * TEXT_W for w in widths], repeatRows=1 if head else 0)
    st = [('VALIGN', (0, 0), (-1, -1), 'TOP'), ('LINEBELOW', (0, 0), (-1, -1), 0.5, LINE),
          ('TOPPADDING', (0, 0), (-1, -1), 5), ('BOTTOMPADDING', (0, 0), (-1, -1), 5),
          ('LEFTPADDING', (0, 0), (-1, -1), 6), ('RIGHTPADDING', (0, 0), (-1, -1), 6)]
    if head:
        st += [('BACKGROUND', (0, 0), (-1, 0), TINT)]
    t.setStyle(TableStyle(st))
    story.append(t)
    story.append(Spacer(1, 10))


_fig = [0]

# Crop boxes (x0, y0, x1, y1) in screenshot pixels: drop the WordPress sidebar and empty areas.
CROPS = {
    '01-upload-theme':    (168, 36, 1600, 480),
    '02-theme-installed': (180, 36, 960, 250),
    '03-welcome':         (165, 36, 1200, 955),
    '04-importing':       (165, 36, 1200, 955),
    '05-import-done':     (165, 36, 1200, 955),
    '06-remove-card':     (165, 36, 1200, 700),
    '07-front-top':       (0, 0, 1600, 800),
    '08-front-hero':      (0, 360, 1600, 930),
    '09-plugins-active':  (180, 36, 1600, 480),
    '11-kp-overview':     (160, 36, 1545, 998),
    '12-kp-leagues':      (165, 36, 1545, 730),
    '14-aw-dashboard':    (165, 36, 1580, 760),
    '15-aw-generate':     (165, 36, 1580, 870),
    '16-aw-automation':   (165, 36, 1320, 840),
    '17-aw-settings':     (165, 36, 1580, 998),
}

def shot(name, legend):
    """Cropped JPEG of a screenshot; returns (path, width_px, height_px)."""
    im = Image.open(HERE / 'shots' / f'{name}.png').convert('RGB')
    box = CROPS.get(name)
    if box and box[1] == 36 and box[0] < 178:
        # admin shot: paint the sliver of the WordPress sidebar left inside the crop
        ImageDraw.Draw(im).rectangle([box[0], 36, 177, im.height], fill=im.getpixel((190, im.height - 60)))
    if legend:
        d = ImageDraw.Draw(im)
        for n, (x, y) in enumerate(MARKS.get(name, []), 1):
            marker(d, x, y, n)
    if box:
        im = im.crop(box)
    jpg = TMP / f'{name}{"-a" if legend else ""}.jpg'
    im.save(jpg, quality=90)
    return jpg, im.size


class Rule(Flowable):
    def wrap(self, aw, ah):
        self.w = aw
        return aw, 3

    def draw(self):
        self.canv.setFillColor(PURPLE)
        self.canv.rect(0, 0, 18 * mm, 3, fill=1, stroke=0)


class Badge(Flowable):
    """Small numbered circle, like the markers on the screenshots."""
    def __init__(self, n):
        super().__init__()
        self.n = n

    def wrap(self, aw, ah):
        return 5.2 * mm, 5.2 * mm

    def draw(self):
        c = self.canv
        r = 2.4 * mm
        c.setFillColor(PURPLE)
        c.circle(r + 0.2 * mm, r + 0.2 * mm, r, fill=1, stroke=0)
        c.setFillColor(colors.white)
        c.setFont('Helvetica-Bold', 7.5)
        c.drawCentredString(r + 0.2 * mm, r + 0.2 * mm - 2.6, str(self.n))


def legend_table(legend, width):
    rows = [[Badge(i), Paragraph(t, S['cell'])] for i, t in enumerate(legend, 1)]
    lt = Table(rows, colWidths=[7 * mm, width - 7 * mm])
    lt.setStyle(TableStyle([('VALIGN', (0, 0), (-1, -1), 'TOP'), ('LEFTPADDING', (0, 0), (-1, -1), 0),
                            ('TOPPADDING', (0, 0), (-1, -1), 1.5), ('BOTTOMPADDING', (0, 0), (-1, -1), 1.5),
                            ('TOPPADDING', (1, 0), (1, -1), 2.5)]))
    return lt


class FigBlock(Flowable):
    """Heading/intro + screenshot + caption + legend, kept on one page.
    When the page has less room than the full block, the screenshot shrinks (down to MIN_SCALE)
    instead of the whole block jumping to the next page."""
    MIN_SCALE = 0.72

    def __init__(self, before, jpg, dw, dh, after):
        super().__init__()
        self.before, self.after = before, after
        self.jpg, self.dw, self.dh = jpg, dw, dh
        self._tocs = [f._toc for f in before if hasattr(f, '_toc')]

    def _parts(self, aw):
        h = 0
        for f in self.before + self.after:
            _, fh = f.wrap(aw, 10 ** 6)
            h += fh + f.getSpaceBefore() + f.getSpaceAfter()
        return h

    def wrap(self, aw, ah):
        self.aw = aw
        fixed = self._parts(aw) + 8
        self.scale = 1.0
        room = ah - fixed
        if self.dh > room and room >= self.dh * self.MIN_SCALE:
            self.scale = room / self.dh
        self.height = fixed + self.dh * self.scale
        return aw, self.height

    def split(self, aw, ah):
        return []

    def draw(self):
        c = self.canv
        y = self.height
        for f in self.before:
            _, fh = f.wrap(self.aw, 10 ** 6)
            y -= f.getSpaceBefore() + fh
            f.drawOn(c, 0, y)
            y -= f.getSpaceAfter()
        w, h = self.dw * self.scale, self.dh * self.scale
        y -= 4 + h
        c.drawImage(str(self.jpg), 0, y, width=w, height=h)
        c.setStrokeColor(LINE)
        c.setLineWidth(0.6)
        c.rect(0, y, w, h, fill=0, stroke=1)
        y -= 4
        for f in self.after:
            _, fh = f.wrap(self.aw, 10 ** 6)
            y -= f.getSpaceBefore() + fh
            f.drawOn(c, 0, y)
            y -= f.getSpaceAfter()


def fig(name, caption, legend=None, width=1.0):
    """Screenshot with a caption and an optional numbered legend that matches the markers."""
    _fig[0] += 1
    jpg, (w, h) = shot(name, legend)
    dw = TEXT_W * width
    dh = dw * h / w
    max_h = 140 * mm
    if dh > max_h:
        dw, dh = dw * max_h / dh, max_h
    after = [Paragraph(f'<b>Figure {_fig[0]}.</b> {caption}', S['cap'])]
    if legend:
        after += [legend_table(legend, TEXT_W), Spacer(1, 8)]
    before = []
    i = _head[0]
    if i is not None and len(story) - i <= 4 and all(isinstance(f, Paragraph) for f in story[i:]):
        before = story[i:]
        del story[i:]
    _head[0] = None
    story.append(FigBlock(before, jpg, dw, dh, after))


def fig_side(name, caption, right, img_frac=0.40, legend=None):
    """Narrow screenshot on the left, text or a table on the right."""
    _fig[0] += 1
    jpg, (w, h) = shot(name, legend)
    iw = TEXT_W * img_frac
    img = RLImage(str(jpg), width=iw, height=iw * h / w)
    framed = Table([[img]], colWidths=[iw + 1.2])
    framed.setStyle(TableStyle([('BOX', (0, 0), (-1, -1), 0.6, LINE)] +
                               [(k, (0, 0), (-1, -1), 0.6) for k in ('LEFTPADDING', 'RIGHTPADDING', 'TOPPADDING', 'BOTTOMPADDING')]))
    left = [framed, Paragraph(f'<b>Figure {_fig[0]}.</b> {caption}', S['cap'])]
    rw = TEXT_W - iw - 7 * mm
    t = Table([[left, right(rw)]], colWidths=[iw + 7 * mm, rw])
    t.setStyle(TableStyle([('VALIGN', (0, 0), (-1, -1), 'TOP')] +
                          [(k, (0, 0), (-1, -1), 0) for k in ('LEFTPADDING', 'RIGHTPADDING', 'TOPPADDING', 'BOTTOMPADDING')]))
    _head[0] = None
    story.append(t)
    story.append(Spacer(1, 6))


def mini_table(rows, widths, rw):
    data = [[Paragraph(c, S['cellb' if r == 0 or ci == 0 else 'cell']) for ci, c in enumerate(row)] for r, row in enumerate(rows)]
    t = Table(data, colWidths=[f * rw for f in widths])
    t.setStyle(TableStyle([('VALIGN', (0, 0), (-1, -1), 'TOP'), ('LINEBELOW', (0, 0), (-1, -1), 0.5, LINE),
                           ('BACKGROUND', (0, 0), (-1, 0), TINT), ('TOPPADDING', (0, 0), (-1, -1), 4),
                           ('BOTTOMPADDING', (0, 0), (-1, -1), 4), ('LEFTPADDING', (0, 0), (-1, -1), 5),
                           ('RIGHTPADDING', (0, 0), (-1, -1), 5)]))
    return t


# ---------- page decoration ----------
def on_cover(c, doc):
    c.saveState()
    c.setFillColor(PURPLE)
    c.rect(0, 0, PAGE_W, PAGE_H, fill=1, stroke=0)
    c.setFillColor(colors.HexColor('#4a2283'))
    c.circle(PAGE_W - 30 * mm, PAGE_H - 40 * mm, 70 * mm, fill=1, stroke=0)
    c.circle(20 * mm, 30 * mm, 45 * mm, fill=1, stroke=0)
    mark = HERE.parent / 'build/koorapress-core/assets/koorapress-mark.png'
    if mark.exists():
        c.drawImage(str(mark), MARGIN, PAGE_H - 75 * mm, width=28 * mm, height=28 * mm, mask='auto')
    c.setFillColor(colors.white)
    c.setFont('Helvetica-Bold', 40)
    c.drawString(MARGIN, PAGE_H - 115 * mm, 'KooraPress')
    c.setFont('Helvetica', 20)
    c.drawString(MARGIN, PAGE_H - 128 * mm, 'User guide: install, set up, customize')
    c.setFont('Helvetica', 11)
    c.setFillColor(colors.HexColor('#d8d0ea'))
    c.drawString(MARGIN, PAGE_H - 142 * mm, 'For the KooraPress Theme, KooraPress Core and the KooraPress Plugin (AI writer)')
    c.drawString(MARGIN, 30 * mm, VERSIONS)
    c.drawString(MARGIN, 24 * mm, 'Nid Academy · December 2026')
    c.restoreState()


def on_page(c, doc):
    c.saveState()
    c.setStrokeColor(LINE)
    c.line(MARGIN, PAGE_H - 13 * mm, PAGE_W - MARGIN, PAGE_H - 13 * mm)
    c.setFont('Helvetica', 8)
    c.setFillColor(SOFT)
    c.drawString(MARGIN, PAGE_H - 11 * mm, 'KooraPress user guide')
    part = getattr(doc, '_part', '')
    if part:
        c.setFillColor(PURPLE)
        c.drawRightString(PAGE_W - MARGIN, PAGE_H - 11 * mm, part)
    c.drawRightString(PAGE_W - MARGIN, 10 * mm, str(doc.page))
    c.restoreState()


class Doc(BaseDocTemplate):
    def __init__(self, path):
        super().__init__(str(path), pagesize=A4, leftMargin=MARGIN, rightMargin=MARGIN,
                         topMargin=20 * mm, bottomMargin=18 * mm, title='KooraPress user guide',
                         author='Nid Academy', subject=VERSIONS)
        fr = Frame(MARGIN, 18 * mm, TEXT_W, PAGE_H - 38 * mm, id='f')
        self.addPageTemplates([PageTemplate('cover', [fr], onPage=on_cover),
                               PageTemplate('normal', [fr], onPageEnd=on_page)])

    def afterFlowable(self, fl):
        for toc in getattr(fl, '_tocs', []):
            self._toc_entry(toc)
        if hasattr(fl, '_toc'):
            self._toc_entry(fl._toc)

    def _toc_entry(self, toc):
        level, text = toc
        if level == 0:
            self._part = text if text.startswith('Part') else ''
        key = f'h{self.seq.nextf("toc")}'
        self.canv.bookmarkPage(key)
        self.canv.addOutlineEntry(text, key, level=level, closed=level > 0)
        self.notify('TOCEntry', (level, text, self.page, key))


# =====================================================================
# Cover, checklist, contents
# =====================================================================
story.append(Spacer(1, 1))
story.append(NextPageTemplate('normal'))
story.append(PageBreak())

h = Paragraph('Quick start: from nothing to a running site', S['h2'])
h._toc = (0, 'Quick start checklist')
story.append(h)
P('If you only read one page, read this one. Each line points to the section with the details.')
table([
    ['', 'Step', 'Where'],
    ['1', 'Have a WordPress site and an administrator login.', 'Part 0'],
    ['2', 'Appearance → Themes → Add New Theme → Upload Theme, choose <b>koorapress-X.Y.Z.zip</b>, Install Now.', '1.1'],
    ['3', 'Click <b>Activate</b>. KooraPress Core installs itself and the welcome screen opens.', '1.2'],
    ['4', 'Click <b>Import demo content</b> and keep the page open for 1–3 minutes.', '1.4'],
    ['5', 'Click <b>View the site</b>. You now have news, leagues, teams, pages, menus and live scores.', '1.6'],
    ['6', 'Customizer → Site Identity: your logo, site icon and social accounts.', '2.6'],
    ['7', 'Customizer → Ready designs and Colours: pick a look, then your brand colour. Publish.', '3.2'],
    ['8', 'KooraPress → Leagues: switch off leagues you do not cover, drag the rest into order.', '2.2'],
    ['9', 'Replace the sample posts with your own (or use Remove demo content).', '1.8'],
    ['10', 'Optional: install the KooraPress Plugin and add an OpenRouter key to write articles with AI.', 'Part 4'],
], [0.06, 0.76, 0.18])
box('Nothing in steps 6–8 is permanent until you press Publish in the Customizer or Save on a screen. '
    'You can try things freely.', 'tip')

story.append(PageBreak())
story.append(Paragraph('Contents', S['h2']))
toc = TableOfContents()
toc.levelStyles = [S['toc1'], S['toc2']]
toc.tableStyle = TableStyle([('VALIGN', (0, 0), (-1, -1), 'TOP'), ('LEFTPADDING', (0, 0), (-1, -1), 0),
                             ('RIGHTPADDING', (0, 0), (-1, -1), 0), ('TOPPADDING', (0, 0), (-1, -1), 0),
                             ('BOTTOMPADDING', (0, 0), (-1, -1), 0)])
toc.dotsMinLevel = 0
story.append(toc)

# =====================================================================
part(0, 'Before you start', 'What KooraPress is, what you need, and the words this guide uses.')

h2('0.1 What you get')
P('KooraPress turns WordPress into an Arabic football news site: news, leagues, teams, live scores, '
  'standings and a phone-friendly design. It comes in three pieces:')
table([
    ['Piece', 'What it does', 'Do I need it?'],
    ['KooraPress Theme', 'The look of the site: header, footer, page layouts. It also installs and updates KooraPress Core for you.', 'Yes'],
    ['KooraPress Core', 'A plugin with everything else: leagues and teams, live score blocks, the KooraPress dashboard, '
                        'the Customizer options, ready designs, ads and the demo content.', 'Yes (installed automatically)'],
    ['KooraPress Plugin', 'The AI writer. Writes Arabic news articles from your RSS feeds or keywords, with images, '
                          'and can publish on a schedule.', 'Optional'],
], [0.22, 0.56, 0.22])
P('Live scores, fixtures and tables come from the free <b>ProScores</b> widget (a separate WordPress.org plugin). '
  'The demo import installs it for you.')

h2('0.2 What you need')
bullets([
    'A WordPress site where you are an <b>administrator</b>. KooraPress was tested on WordPress 7.1 with PHP 8.3.',
    'Hosting where WordPress can install plugins by itself (most hosts). If WordPress asks you for FTP details '
    'when you install a plugin, the automatic steps fall back to a button; see 1.2.',
    'The theme file, <b>koorapress-X.Y.Z.zip</b> (X.Y.Z is the version number). Do not unzip it.',
    'For the AI writer only: the <b>koora-autowriter.zip</b> plugin file and an <b>OpenRouter</b> account with a few dollars '
    'of credit (openrouter.ai). Article costs are shown in Part 4.',
])
box('Start on a fresh site if you can. The demo content only imports on a site that has no posts, leagues or teams yet, '
    'so it never mixes with your own content.', 'note')

h2('0.3 How to read this guide')
bullets([
    'Menu paths are written like this: <b>KooraPress → Leagues</b> means open KooraPress in the left menu, then Leagues.',
    'Purple numbered circles on a screenshot match the numbered list under it.',
    'The site itself is in Arabic; the dashboard and every KooraPress screen are in English. '
    'Your own address appears as <b>yoursite.com</b> in the screenshots.',
    'Words like <i>block</i>, <i>Customizer</i> and <i>featured image</i> are explained in the Glossary at the end.',
])

# =====================================================================
part(1, 'Installing', 'Theme, Core, demo content and the AI writer plugin, in about five minutes.')

h2('1.1 Upload the theme')
steps([
    'In the dashboard, open <b>Appearance → Themes</b> and click <b>Add New Theme</b>, then <b>Upload Theme</b>.',
    'Click <b>Choose File</b> and pick <b>koorapress-X.Y.Z.zip</b>.',
    'Click <b>Install Now</b> and wait for “Theme installed successfully”.',
])
fig('01-upload-theme', 'Appearance → Themes → Add New Theme → Upload Theme.',
    ['Choose File: pick the theme zip exactly as you downloaded it.', 'Install Now: uploads and unpacks the theme.'])
fig('02-theme-installed', 'The theme is installed. Click Activate.', width=0.85)

h2('1.2 Activate: KooraPress Core installs itself')
P('Click <b>Activate</b>. On the next page load the theme installs <b>KooraPress Core</b> (the plugin bundled inside the '
  'theme), activates it and opens the KooraPress welcome screen. You do not have to install anything else by hand.')
bullets([
    'If an <b>older</b> KooraPress Core is already installed, the theme replaces it with the newer copy. It never installs an older one.',
    'If your host does not let WordPress install plugins by itself (it asks for FTP details), or the install fails, '
    'a window appears with one button: <b>Install</b>, <b>Activate</b> or <b>Update KooraPress Core</b>. Click it.',
    'Only an administrator sees these steps. Visitors never do.',
])

h2('1.3 The welcome screen')
P('Right after activation you land on <b>KooraPress → Demo content</b> with a green line “KooraPress Core is installed and active”. '
  'From here you choose: start with the demo, or skip it and build the site yourself.')
fig('03-welcome', 'The welcome screen on a fresh site.',
    ['Import demo content: fills the site with a complete, working example (recommended).',
     'Skip, I’ll add my own content: goes to the KooraPress Overview. You can come back to Demo content later while the site is still empty.'])

h2('1.4 Import the demo content')
steps([
    'Click <b>Import demo content</b>.',
    'Keep the page open. Each step turns green when it is done; the photo step takes the longest because your site downloads the photos.',
    'When all eight steps are green, click <b>View the site</b>.',
])
fig('04-importing', 'The import in progress: three steps done, photos downloading.',
    ['The step running now is yellow. Finished steps are green and show what they added.'])
box('If a step fails (for example the connection drops), the button changes to <b>Continue the import</b>. Click it: '
    'finished steps are not repeated and nothing is added twice.', 'tip')
fig('05-import-done', 'Import finished.', ['View the site opens the home page in the same tab.'])

h2('1.5 What the demo sets up')
table([
    ['Step', 'What it adds or changes'],
    ['Logo and icon', 'The KooraPress logo and site icon (replace them with yours in 2.6).'],
    ['Categories and countries', 'A category for every league, plus general categories, and the countries used for flags.'],
    ['Leagues, teams and posts', '36 sample Arabic news posts, 20 leagues and 12 teams.'],
    ['Post photos from Pexels', 'Downloads one photo per post from Pexels, a free stock photo site. If a photo cannot be downloaded, a bundled picture is used instead.'],
    ['Pages and home page', 'Home page, News page, Today’s matches, Standings and League list. Sets the home page.'],
    ['Menus', 'The header menu (with the leagues and teams drop-downs) and the footer menu.'],
    ['Plugins from WordPress.org', 'Installs and activates ProScores (live scores). On LiteSpeed servers it also installs LiteSpeed Cache.'],
    ['Look, language and settings', 'The Premium design and its colours, header and footer layout, ads switches, cookie banner, '
                                    'site language Arabic, time zone Riyadh, date format and link format. <b>Your site title is kept.</b>'],
], [0.3, 0.7])
P('Your own dashboard stays in the language you use now; only the public site switches to Arabic.')

h2('1.6 The result')
P('The home page has the live-score strip with day tabs, a breaking-news ticker, the main story, the top competitions, '
  'news sections per league and the most-read box. Every part can be changed in the Customizer (Part 3).')
fig('07-front-top', 'Top of the home page on a computer. The grey box is an ad space; it shows a placeholder until you add ad code (3.8).')
fig('08-front-hero', 'Further down: match strip, news ticker, top competitions and the main story.')
fig_side('10-front-phone', 'The home page on a phone.', lambda rw: [
    Paragraph('<b>On phones</b>', S['h3']),
    Paragraph('The same home page fits a phone screen: the menu folds into a button, the live-score strip shows one '
              'match at a time and the news stacks in one column.', S['body']),
    Paragraph('The <b>bottom navigation bar</b> (Home, Matches, News, Standings, Search) works like an app. '
              'While it is on, the footer is hidden on phones. Both are set in the Customizer (3.6).', S['body']),
    Paragraph('Check your changes on a phone with the <b>Mobile</b> button at the bottom of the Customizer.', S['body']),
], img_frac=0.30)

h2('1.7 Skipping the demo')
P('If you click <b>Skip</b>, nothing is added. The look still starts from the Premium design. Build the site in this order: '
  'leagues (2.2), teams (2.4), categories and posts (2.9), then the menus (2.7). '
  'The Demo content screen stays available while the site has no posts, leagues or teams.')

h2('1.8 Removing the demo content')
P('When you are ready to replace the samples, open <b>KooraPress → Demo content</b> and use the <b>Remove demo content</b> card.')
fig('06-remove-card', 'Demo content after the import.',
    ['Remove demo content: asks you to confirm, then deletes the sample content for good.'])
bullets([
    'Deleted: the sample posts, pages, leagues, teams, menus, photos and logo, then any demo category or country left empty.',
    '<b>Kept</b>: anything you edited after the import (and its photo), all your own content, the look, the site settings and the plugins.',
    'The home page setting, logo and icon are reset if they pointed at deleted items.',
])
box('Deleting is permanent; there is no Trash for it. If you edited a sample post to make it your own, it is kept automatically.', 'warn')

h2('1.9 Check your plugins')
P('Open <b>Plugins → Installed Plugins → Active</b>. After the demo you should see these:')
fig('09-plugins-active', 'Active plugins after the demo import (LiteSpeed Cache only appears on LiteSpeed servers).')
box('Leave KooraPress Core active. Without it the theme shows only a notice asking you to install it.', 'note')

h2('1.10 Installing the KooraPress Plugin (AI writer)')
steps([
    'Open <b>Plugins → Add Plugin</b> and click <b>Upload Plugin</b>.',
    'Choose <b>koora-autowriter.zip</b>, click <b>Install Now</b>, then <b>Activate Plugin</b>.',
    'A new menu, <b>KooraPress Plugin</b>, appears. Continue with Part 4 to add your key.',
])

h2('1.11 Updates')
P('KooraPress checks for new versions of the theme, Core and the AI writer on its release page, and they appear in '
  '<b>Dashboard → Updates</b> like any other theme or plugin. When the theme is updated it also brings the matching '
  'Core version and updates Core on the next admin page load.')
box('Take a backup before big updates (your host’s backup tool is fine). Updating never removes your content or settings.', 'tip')

# =====================================================================
part(2, 'First setup', 'Leagues, teams, names, logo, menus and your first posts.')

h2('2.1 The KooraPress dashboard')
P('Open <b>KooraPress</b> in the left menu. The tabs along the top are Overview, Leagues, Teams, Arabic Names, '
  'League links and Demo content.')
fig('11-kp-overview', 'KooraPress → Overview.',
    ['Needs attention: leagues that are not linked to the live-score widget yet (see 2.5), each with a Link league button.',
     'Quick actions: add a league or team, open the Standings and League list pages, edit Arabic names.'])
P('The figures at the top count your leagues (and how many are linked), the leagues in the header menu and on the '
  'Standings page, your teams, the leagues the scores widget has shown so far, and the team crests learned from league tables.')

h2('2.2 Leagues')
P('A <b>league</b> (competition) has its own page with its news, matches and table, a place in the header menu, and a row '
  'on the Standings page. Manage them in <b>KooraPress → Leagues</b>.')
fig('12-kp-leagues', 'KooraPress → Leagues.',
    ['Drag a row by its handle to change the order everywhere on the site (menu, lists, Standings).',
     'Switches: On site (the league exists on the site at all), Menu (in the League list drop-down) and Tables page (on the Standings page).',
     'Add league: opens the form in figure 13.',
     'Edit changes name, logo, country or widget link; × deletes the league.'])
P('The badge in the Scores &amp; tables column tells you whether the league is linked to the scores widget: '
  '<b>Linked</b> (you or the demo linked it), <b>Linked automatically</b> (KooraPress matched it by itself) or a link button when it is not linked yet.')
box('Changes on this screen save straight away. The header menu, Standings and League list pages update by themselves.', 'note')

h2('2.3 Adding a league')
ADD_LEAGUE = [
    ['Field', 'What to enter'],
    ['Name in Arabic', 'The league name visitors see, written in Arabic.'],
    ['Logo', 'A square PNG or SVG. Without one, the league shows its country flag from the scores widget, then the emoji.'],
    ['Emoji', 'A fallback picture used only when there is no logo or flag.'],
    ['Country', 'The country name in Arabic; used for the flag and to group leagues.'],
    ['League in the scores widget', 'Type the English name the widget uses (e.g. Saudi Arabia | Pro League) and pick it. '
                                    'Only leagues the widget has already shown can be picked; leave it empty and link it later.'],
    ['Show in the menu / on Standings', 'Adds the league to the League list drop-down and the Standings page.'],
]
fig_side('13-kp-add-league', 'The Add league form.', lambda rw: mini_table(ADD_LEAGUE, [0.36, 0.64], rw), img_frac=0.42)

h2('2.4 Teams')
P('<b>KooraPress → Teams</b> works the same way as Leagues: add a team with its Arabic name, crest and league. '
  'Each team gets its own page with its news, fixtures and results. Teams marked for the menu appear in the header’s Teams drop-down.')

h2('2.5 Live scores: league links and Arabic names')
P('Scores, fixtures and tables come from the free ProScores widget and load in the visitor’s browser, so they are always current '
  'without any work on your side. KooraPress adds two things on top:')
bullets([
    '<b>League links</b>: to show a league’s matches and table on its page, KooraPress must know which widget league it is. '
    'The widget only lists leagues that have matches yesterday, today or tomorrow, so a league can only be linked once '
    'it has shown up. KooraPress learns them as visitors view the scores and links matching leagues automatically. '
    'Anything still unlinked is listed under <b>Needs attention</b> on the Overview.',
    '<b>Arabic Names</b>: the widget gives team and league names in English. KooraPress translates them to Arabic on the page. '
    'Open <b>KooraPress → Arabic Names</b> to add or correct a translation.',
])
box('A brand-new site has no learned leagues yet. Open the Today’s matches page once; after that, leagues playing that day '
    'appear in the lists and can be linked.', 'tip')

h2('2.6 Site name, logo and icon')
steps([
    'Open <b>Appearance → Customize → Site Identity</b>.',
    'General tab: Site title, Tagline, Logo (with crop tool), Footer logo, Site icon (the small picture in browser tabs), '
    'Dark mode logo, and your social accounts, email and About text. Social icons in the header and footer use these accounts.',
    'Design tab: logo text font, size and colour if you show the site name next to (or instead of) the logo.',
    'Click <b>Publish</b>.',
])

h2('2.7 Menus')
P('The header menu has the main pages plus two drop-downs that fill themselves: <b>League list</b> (leagues with the Menu switch on) '
  'and <b>Teams</b>. To add or reorder other links, open <b>Appearance → Menus</b> (or Customizer → Menus). '
  'The footer menu holds pages such as Privacy policy.')

h2('2.8 Pages the site uses')
table([
    ['Page', 'What it shows'],
    ['Home', 'Live-score strip, ticker, main story, competitions, news per league, most read. Set in Settings → Reading.'],
    ['News', 'All posts, newest first. This is the “Posts page” in Settings → Reading.'],
    ['Today’s matches', 'The full scores list with day tabs (yesterday, today, tomorrow, live).'],
    ['Standings', 'Tables of the leagues with the Tables page switch on.'],
    ['League list', 'All linked leagues, grouped by region.'],
], [0.33, 0.67])
P('On the site these pages carry Arabic titles. They are built from KooraPress blocks. You can edit them in the block editor like any page; to add a scores list, '
  'a standings table, a competitions list or an ad space to another page, insert the matching KooraPress block.')

h2('2.9 Writing your first post')
steps([
    'Open <b>Posts → Add Post</b>. Write the headline and the article in Arabic.',
    'In the right panel, tick the league’s category (each league has one) and, if you like, the general category.',
    'Set a <b>Featured image</b>. It is used on cards, the home page and when the post is shared.',
    'Publish. The post appears on the home page, the News page and its league page.',
])
box('Ads inside the article are added automatically (3.8). To hide them on one post, use the switches in the post’s sidebar.', 'note')

# =====================================================================
part(3, 'Customizing', 'Change the look of every part of the site in the Customizer, with a live preview.')

h2('3.1 The Customizer')
P('Open <b>Appearance → Customize</b>. On the left are the settings; on the right is a live preview of your site. '
  'Nothing changes for visitors until you click <b>Publish</b>.')
fig('18-cz-main', 'The Customizer.',
    ['Publish: saves your changes for everyone. It says Published while there is nothing new to save.',
     'Sections, in the order of the page from top to bottom, then the site-wide looks.',
     'Preview on a computer, tablet or phone.'])
bullets([
    'Every KooraPress section has two tabs: <b>General</b> (what is shown) and <b>Design</b> (how it looks).',
    'When a section is open, round <b>pen buttons</b> appear on the parts of the preview it controls. Click one to jump to that option.',
    'Opening a section moves the preview to a page where the change is visible (for example Article page opens a post).',
    'Colour pickers have <b>Default</b>, <b>Clear</b> and <b>Transparent</b> buttons.',
])

h2('3.2 Ready designs')
P('A ready design changes the whole look at once: layout, card style, font and colours. Your content stays the same.')
DESIGNS = [
    ['Design', 'Look'],
    ['Premium (default)', 'League hub: big main story with the top competitions beside it, a title bar and six stories per league, most-read box beside every section. Purple, Tajawal.'],
    ['Sports Portal', 'News portal: day tabs, a match strip with the league above each match, four stories per row. Blue.'],
    ['Classic', 'The original layout: main story with two beside it, news grid with a sidebar. Yellow.'],
    ['Stadium Night', 'Cinema: full-width main story, stories two per row, league chips. Dark, headlines on photos.'],
    ['Pitch Green', 'Sidebar first: leagues and sidebar on the right, news on the left. Green.'],
    ['Sports Daily', 'Newspaper: split front-page story, news as lists with the photo beside the headline. Red.'],
    ['Clean Light', 'Magazine: no sidebar beside the news, wide card grids. Blue, airy.'],
]
fig_side('19-cz-designs', 'Customizer → Ready designs. The design in use is marked In use.',
         lambda rw: mini_table(DESIGNS, [0.3, 0.7], rw), img_frac=0.36)
P('<b>When you pick a design, change</b> lets you apply only part of a design, for example the layout but keep your colours.')
box('Pick the design first, then fine-tune colours and fonts. Picking a design later overwrites those choices again.', 'tip')

h2('3.3 Colours')
fig_side('20-cz-colours', 'Customizer → Colours → Design.', lambda rw: [
    Paragraph('<b>General → Colour preset</b>: one click sets brand, text, page, card and line colours.', S['bullet'], bulletText='•'),
    Paragraph('<b>Design</b>: Brand colour (score badges, buttons, active tabs), Text on brand colour, Live &amp; alerts, Text, '
              'Page background, Cards, Lines, Headlines, Links, Soft text, Dates, and the Win / Draw / Loss colours.', S['bullet'], bulletText='•'),
    Paragraph('Many page sections also have their own <b>Page background colour</b> in their Design tab.', S['bullet'], bulletText='•'),
    Paragraph('Every colour picker has <b>Default</b>, <b>Clear</b> and <b>Transparent</b> buttons. Changes show in the preview '
              'at once; visitors see them after <b>Publish</b>.', S['bullet'], bulletText='•'),
], img_frac=0.36)

h2('3.4 Fonts, cards and titles')
table([
    ['Section', 'What you can change'],
    ['Layout &amp; style', 'Page width, spacing, news cards per row, sidebar position, corner rounding, other pages’ background.'],
    ['Fonts &amp; text', 'Text and headline font (Tajawal, Cairo, IBM Plex, Noto Kufi, Almarai, Readex, El Messiri, Rubik), weights and sizes.'],
    ['Cards &amp; photos', 'Card look (ten styles), photo shape, card background and border, reading time and author on cards.'],
    ['News page cards', 'The same options, only for the News page.'],
    ['Titles &amp; buttons', 'Section title style and accent, button shape and colours.'],
    ['Reading extras', 'Back-to-top button, reading progress bar, breadcrumbs, dark mode (off, automatic, button or both).'],
], [0.25, 0.75])

h2('3.5 Header and footer builders')
P('Open <b>Header</b> (or <b>Footer</b>) and click <b>Open</b> next to the builder. A panel opens under the preview.')
fig('21-cz-header', 'Customizer → Header with the header builder open.',
    ['Header builder: Open shows the builder; Design holds colours, height and logo size.',
     'Drag items between the left, centre and right zones. Separate layouts for Desktop and Tablet / Mobile. The gear opens an item’s settings, × removes it.'])
P('Items include Logo, Menu links, Menu button, Search, Live button, Button, HTML / text, Login link, Social icons, App badges, '
  'About &amp; contact, Today’s date and News ticker. Header options also include a sticky header that shrinks while scrolling. '
  'The footer builder works the same way and has the Copyright line ({site} and {year} are filled in for you).')

h2('3.6 Phones: menu and bottom bar')
bullets([
    '<b>Phone menu</b>: button style and label, side panel or full screen, logo and search inside the menu, folded sub-menus, fonts and colours. Opening this section switches the preview to phone size.',
    '<b>Phone bottom bar</b>: the app-style bar at the bottom of phones (Home, Matches, News, Standings, Search). '
    'While it is on, the footer is hidden on phones.',
])

h2('3.7 Page by page')
table([
    ['Section', 'Controls'],
    ['Home page', 'Main story layout, leagues box, news ticker, live strip (including Only my leagues), section order and counts, background.'],
    ['Match lists', 'The scores lists: style, colours, Only my leagues.'],
    ['Match page', 'What a single match page shows (details, discussion) and its look.'],
    ['League tables', 'Table zones (top and bottom places), short columns, row height, colours.'],
    ['League &amp; team pages', 'Header, tabs, team crests row, news box, table and fixtures switches.'],
    ['News &amp; category pages', 'Card layout, summary, pagination or Load more.'],
    ['Article page', 'Featured image, caption, reading time, related news count and position, author box.'],
    ['Sharing', 'Which share buttons appear and how they look.'],
    ['Comments', 'Comments on posts and match discussion on or off, form style.'],
    ['Sidebar', 'Most read, trending, ad positions, sticky sidebar.'],
    ['Search &amp; 404', 'Texts and latest news on the not-found page, search box style.'],
    ['Cookie banner', 'Text, buttons, position and colours.'],
], [0.27, 0.73])

h2('3.8 Ads')
P('Open <b>Customizer → Ads</b>. Paste the ad code from your ad network (for example Google AdSense) into the size you want; '
  'empty sizes show nothing to visitors.')
table([
    ['Ad size', 'Where it appears'],
    ['Leaderboard 970×250', 'Top of pages and between sections (replaced by the mobile banner on phones).'],
    ['Mobile banner 320×100', 'Replaces the leaderboard on phones.'],
    ['Rectangle 300×250', 'Sidebar and inside articles.'],
    ['Skyscraper 300×600', 'Sidebar on long pages (stays in view while scrolling on computers).'],
    ['In-article', 'Inside news articles. Placement: <b>spread</b> (how many, after which paragraph, gap, one after the last paragraph) or <b>exact</b> paragraph numbers. Articles under four paragraphs get none.'],
    ['In-feed', 'Between news cards in lists and between home page sections.'],
    ['Under the leagues list', 'Home page, below the competitions list.'],
], [0.3, 0.7])
bullets([
    'Each ad space can be switched off per post or page with the switches in the editor sidebar.',
    'To put an ad in a specific place on a page, add the <b>Ad slot</b> block and pick its size.',
    'Ads load just before they scroll into view, so they do not slow down the page.',
])

# =====================================================================
part(4, 'The AI writer', 'KooraPress Plugin: write Arabic football news with AI, one at a time or automatically.')

h2('4.1 How it works')
P('The AI writer reads news from your RSS feeds (or a keyword you give it), asks an AI model through <b>OpenRouter</b> to write an '
  'original Arabic article in a news voice, adds headings, internal links to your league and team pages, images and SEO details, '
  'and saves it as a draft, scheduled or published post.')
box('AI calls cost money on your OpenRouter account. A typical news article costs a fraction of a cent with small models and a few '
    'cents with large ones. Set a <b>Monthly budget</b> (4.2) and the writer pauses when it is reached. Keep new automations on '
    '<b>Draft</b> until you trust the results.', 'warn')

h2('4.2 Settings: your key, budget and images')
steps([
    'Create a key at <b>openrouter.ai/keys</b> and add credit to your OpenRouter account.',
    'Open <b>KooraPress Plugin → Settings</b>, paste the key into <b>API key</b> and click <b>Save settings</b>. “Key saved” appears; the key is never shown again.',
    'Set a <b>Monthly budget</b> in dollars (0 = no limit).',
    'Turn on at least one image provider (Pollinations and Pexels have free tiers) and order them with the arrows.',
])
fig('17-aw-settings', 'KooraPress Plugin → Settings.',
    ['API key: stored in your database, never in files. Leave the box empty to keep the saved key.',
     'Monthly budget: writing pauses when this month’s spend reaches it.',
     'Image providers: tried from top to bottom until one returns a picture.'])
P('Further down, <b>Default models</b> picks the text and image models, and the <b>Model switcher</b> can try free models first, '
  'then paid ones, when a model fails or is slow. <b>Link rules</b> and <b>My links</b> control internal and external links.')

h2('4.3 The writer’s dashboard')
fig('14-aw-dashboard', 'KooraPress Plugin → Dashboard.',
    ['The two automation switches (Fetch feeds and Bulk keywords). Off means nothing is written automatically.',
     'Write top story: writes an article from the best story in the queue now.',
     'Generation: articles being written in the background, with time and cost when done.'])
P('The cards at the top show articles written today, AI spend this month against your budget, reports waiting in your feeds '
  'and when the feeds were last fetched.')

h2('4.4 Write one article (Generate)')
P('<b>KooraPress Plugin → Generate</b> walks you through five steps: Topic, AI models, Article, Links, Review &amp; generate.')
fig('15-aw-generate', 'Generate, step 1: Topic.',
    ['The five steps. You can go back at any time; nothing is written until the last step.',
     'Facts from: Latest news (your feeds plus a news search), My notes (facts you paste) or No sources (only for timeless topics).'])
bullets([
    '<b>Topic</b>: a short keyword, e.g. a club or a match. Short works better than a full headline; it also becomes the SEO focus keyword.',
    '<b>AI models</b>: keep the defaults or pick a stronger model for an important article.',
    '<b>Article</b>: type (news, report, opinion…), length and the Arabic voice (<b>Sport News</b>).',
    '<b>Links</b>: internal links to your league and team pages, and your own links.',
    '<b>Review &amp; generate</b>: check and send. The article is written in the background; watch it in the Generation panel.',
])

h2('4.5 RSS feeds')
P('<b>KooraPress Plugin → RSS Feeds</b> lists the news sources the writer reads. Add the RSS address of sports sites you follow, '
  'switch feeds on or off, and click Refresh on the dashboard to fetch new stories.')

h2('4.6 Automation')
P('Two automations run independently, each with its own switch, hours, limits and settings: <b>Fetch feeds</b> writes the top '
  'stories from your feeds, <b>Bulk keywords</b> works through a list of keywords you paste.')
fig('16-aw-automation', 'KooraPress Plugin → Automation.',
    ['Pick the automation to set up.', 'Six steps: Feeds (or Keywords), AI models, Article, Links, Publishing, Review &amp; turn on.'])
bullets([
    '<b>Publishing</b>: Draft, Publish or Schedule, articles per day and the hours the writer may work.',
    'Articles that come out much shorter than asked are saved as drafts for you to check.',
    'Turn the automation on in the last step, or with its switch at the top of every screen.',
])

h2('4.7 Schedule, Prompts and Logs')
bullets([
    '<b>Schedule</b>: weekly posting times for each automation. Saving moves posts already scheduled; missed times are caught up.',
    '<b>Prompts</b>: every instruction the AI gets, editable. Change them only if you know what you want; each has a reset.',
    '<b>Logs</b>: what happened on every run, with errors. The first place to look when something did not get written.',
])
box('Scheduled writing relies on WordPress cron, which only runs when someone visits the site. On a quiet site ask your host '
    'for a server cron job that opens <b>yoursite.com/wp-cron.php</b> every 5 minutes.', 'tip')

# =====================================================================
part(5, 'Running the site', 'Everyday tasks, speed, backups and quick fixes.')

h2('5.1 A normal day')
bullets([
    'Check the drafts from the AI writer (Posts → Drafts), edit and publish the good ones.',
    'Look at <b>KooraPress → Overview → Needs attention</b> and link new leagues when they appear.',
    'Glance at the writer’s Dashboard: spend against budget and any failed runs in Logs.',
])

h2('5.2 Speed and cache')
P('On LiteSpeed servers the demo installs <b>LiteSpeed Cache</b>, which keeps ready copies of your pages. After changing the look '
  'or menus, use <b>LiteSpeed Cache → Purge All</b> (also in the top bar) so visitors see the change at once. Live scores are not '
  'affected by the cache; they always load fresh in the browser.')

h2('5.3 Backups and updates')
bullets([
    'Use your host’s daily backups, or a backup plugin, and keep at least a week of copies.',
    'Install theme, Core and plugin updates from Dashboard → Updates. The theme keeps Core at the matching version.',
    'Your posts, leagues, teams and Customizer settings are in the database; updates never touch them.',
])

h2('5.4 Quick fixes')
table([
    ['Problem', 'What to do'],
    ['A league page shows no matches or table', 'The league is not linked yet. Overview → Needs attention → Link league. It can only be linked after the widget has shown it (2.5).'],
    ['Team names in English in the scores', 'Add the Arabic name in KooraPress → Arabic Names.'],
    ['A change does not show on the site', 'Did you click Publish in the Customizer? Then purge the cache (5.2) and reload.'],
    ['The demo button is missing', 'The demo only imports on an empty site. Remove posts, leagues and teams first, or build without it.'],
    ['The import stopped', 'Click Continue the import. Finished steps are not repeated.'],
    ['“KooraPress Core is not active”', 'Click the button in the notice, or activate it in Plugins.'],
    ['The AI writer wrote nothing', 'Check the automation switch, the budget, the API key (“Key saved”) and Logs. Scheduled work needs WP-Cron (4.7).'],
    ['Articles too short or too close to the source', 'Use a stronger text model, give a short keyword, and keep Latest news as the source.'],
], [0.33, 0.67])

# =====================================================================
story.append(CondPageBreak(90 * mm))
story.append(Spacer(1, 10 * mm))
story.append(Rule())
story.append(Spacer(1, 5 * mm))
h = Paragraph('Glossary', S['part'])
h._toc = (0, 'Glossary')
story.append(h)
story.append(Spacer(1, 6))
table([
    ['Word', 'Meaning'],
    ['Block', 'A building piece of a page in the WordPress editor (paragraph, image, scores list, ad slot…).'],
    ['Category', 'A group of posts. Every league has one, so its news shows on its page.'],
    ['Core', 'KooraPress Core, the plugin that holds the features. Installed by the theme.'],
    ['Customizer', 'Appearance → Customize: change the look with a live preview, then Publish.'],
    ['Draft', 'A saved post that visitors cannot see yet.'],
    ['Featured image', 'The main picture of a post, used on cards and when shared.'],
    ['League link', 'The connection between your league and the same league in the scores widget.'],
    ['OpenRouter', 'A service that gives one key for many AI models (Claude, GPT, Gemini, DeepSeek…). The AI writer uses it.'],
    ['ProScores', 'The free live-scores widget the site uses for matches, results and tables.'],
    ['Purge (cache)', 'Throw away saved copies of pages so the newest version is shown.'],
    ['RSS feed', 'A web address that lists a site’s latest news; the AI writer reads them.'],
    ['Ready design', 'A complete look (layout, font, colours) you can apply in one click.'],
    ['WP-Cron', 'WordPress’s built-in timer that runs scheduled jobs when the site is visited.'],
], [0.22, 0.78])
P('Questions or problems: contact Nid Academy through the KooraPress page where you downloaded the theme.', 'small')

doc = Doc(OUT)
story.insert(0, NextPageTemplate('cover'))
doc.multiBuild(story)
print(OUT, OUT.stat().st_size // 1024, 'KB')
