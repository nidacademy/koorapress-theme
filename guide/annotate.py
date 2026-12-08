"""Draw numbered purple markers on guide screenshots: shots/*.png -> annotated/*.png"""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

HERE = Path(__file__).parent
PURPLE = (91, 42, 156)
FONT = ImageFont.truetype('/System/Library/Fonts/Supplemental/Arial Bold.ttf', 26)

# image: [(x, y) of the marker centre], numbered from 1 in order
MARKS = {
    '01-upload-theme':    [(640, 271), (1150, 271)],
    '03-welcome':         [(195, 816), (850, 772)],
    '04-importing':       [(195, 581)],
    '05-import-done':     [(195, 836)],
    '06-remove-card':     [(195, 640)],
    '11-kp-overview':     [(190, 392), (1015, 392)],
    '12-kp-leagues':      [(200, 355), (1110, 355), (1385, 234), (1455, 300)],
    '14-aw-dashboard':    [(1095, 92), (952, 345), (1065, 397)],
    '15-aw-generate':     [(195, 237), (405, 649)],
    '16-aw-automation':   [(195, 227), (195, 299)],
    '17-aw-settings':     [(205, 355), (205, 727), (885, 253)],
    '18-cz-main':         [(160, 26), (6 + 20, 247), (150, 974)],
    '21-cz-header':       [(285, 330), (1400, 790)],
}

def marker(d, x, y, n):
    r = 22
    d.ellipse([x - r - 3, y - r - 3, x + r + 3, y + r + 3], fill=(255, 255, 255))
    d.ellipse([x - r, y - r, x + r, y + r], fill=PURPLE)
    d.text((x, y + 1), str(n), fill=(255, 255, 255), font=FONT, anchor='mm')

def main():
  for name, pts in MARKS.items():
      im = Image.open(HERE / 'shots' / f'{name}.png').convert('RGB')
      d = ImageDraw.Draw(im)
      for n, (x, y) in enumerate(pts, 1):
          marker(d, x, y, n)
      im.save(HERE / 'annotated' / f'{name}.png', optimize=True)
      print(name, len(pts))


if __name__ == '__main__':
    main()
