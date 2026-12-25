"""Generate the original demo gold bar SVGs in public/image/bars (front and back).

Usage: python3 scripts/make_demo_bar_images.py public/image/bars
"""
import sys, os

OUT = sys.argv[1]
os.makedirs(OUT, exist_ok=True)

BARS = [
    # slug, weight label, serial no, kind (minted/cast)
    ("1g", "1 g", "0001", "minted"),
    ("2-5g", "2.5 g", "0025", "minted"),
    ("5g", "5 g", "0050", "minted"),
    ("10g", "10 g", "0100", "minted"),
    ("20g", "20 g", "0200", "minted"),
    ("1oz", "1 oz", "0311", "minted"),
    ("50g", "50 g", "0500", "minted"),
    ("100g", "100 g", "1000", "minted"),
    ("250g", "250 g", "2500", "cast"),
    ("1kg", "1 kg", "9999", "cast"),
]

DEFS = """<defs>
<radialGradient id="bg" cx="50%" cy="40%" r="75%"><stop offset="0" stop-color="#2a2a2a"/><stop offset="1" stop-color="#0b0b0b"/></radialGradient>
<linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff1a8"/><stop offset=".35" stop-color="#f0c341"/><stop offset=".7" stop-color="#c8941b"/><stop offset="1" stop-color="#f6d66b"/></linearGradient>
<linearGradient id="d" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d3a12a"/><stop offset="1" stop-color="#8d6411"/></linearGradient>
</defs>"""

INK = "#7a560d"


def minted_front(weight, serial):
    return f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 640" role="img" aria-label="Minted Gold {weight} gold bar, front">
{DEFS}
<rect width="480" height="640" fill="url(#bg)"/>
<ellipse cx="240" cy="590" rx="150" ry="16" fill="#000" opacity=".6"/>
<rect x="100" y="60" width="280" height="510" rx="26" fill="url(#g)" stroke="#8d6411" stroke-width="4"/>
<rect x="118" y="78" width="244" height="474" rx="18" fill="none" stroke="{INK}" stroke-width="2" opacity=".7"/>
<g fill="{INK}" font-family="Georgia,serif" text-anchor="middle">
<path d="M240 118l16 28-16 28-16-28z" opacity=".85"/>
<text x="240" y="212" font-size="30" font-weight="bold" letter-spacing="3">MINTED</text>
<text x="240" y="246" font-size="30" font-weight="bold" letter-spacing="3">GOLD</text>
<line x1="150" y1="272" x2="330" y2="272" stroke="{INK}" stroke-width="2"/>
<text x="240" y="352" font-size="64" font-weight="bold">{weight}</text>
<text x="240" y="402" font-size="22" letter-spacing="4">FINE GOLD</text>
<text x="240" y="440" font-size="30" font-weight="bold">999.9</text>
<line x1="150" y1="466" x2="330" y2="466" stroke="{INK}" stroke-width="2"/>
<text x="240" y="500" font-size="16" letter-spacing="2">MG-DEMO-{serial}</text>
<text x="240" y="530" font-size="13" letter-spacing="3">DEMO IMAGE</text>
</g>
</svg>
"""


def minted_back(weight):
    rows = []
    for i, y in enumerate(range(40, 620, 44)):
        x0 = 40 if i % 2 == 0 else 85
        rows.append(''.join(f'<text x="{x0 + k * 90}" y="{y}">MG</text>' for k in range(5)))
    return f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 640" role="img" aria-label="Minted Gold {weight} gold bar, back">
{DEFS}
<rect width="480" height="640" fill="url(#bg)"/>
<ellipse cx="240" cy="590" rx="150" ry="16" fill="#000" opacity=".6"/>
<rect x="100" y="60" width="280" height="510" rx="26" fill="url(#g)" stroke="#8d6411" stroke-width="4"/>
<clipPath id="c"><rect x="118" y="78" width="244" height="474" rx="18"/></clipPath>
<g clip-path="url(#c)"><g fill="{INK}" opacity=".35" font-family="Georgia,serif" font-size="26" font-weight="bold" transform="rotate(-20 240 315)">
{''.join(rows)}
</g></g>
<rect x="118" y="78" width="244" height="474" rx="18" fill="none" stroke="{INK}" stroke-width="2" opacity=".7"/>
</svg>
"""


def cast_front(weight, serial):
    return f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 480" role="img" aria-label="Minted Gold {weight} cast gold bar">
{DEFS}
<rect width="640" height="480" fill="url(#bg)"/>
<ellipse cx="320" cy="380" rx="240" ry="26" fill="#000" opacity=".6"/>
<polygon points="110,340 530,340 490,375 70,375" fill="url(#d)"/>
<polygon points="160,120 480,120 530,340 110,340" fill="url(#g)" stroke="#8d6411" stroke-width="3"/>
<polygon points="480,120 530,340 490,375 520,330" fill="#7d5a0e"/>
<g fill="{INK}" font-family="Georgia,serif" text-anchor="middle">
<text x="320" y="178" font-size="26" font-weight="bold" letter-spacing="4">MINTED GOLD</text>
<text x="320" y="240" font-size="50" font-weight="bold">{weight}</text>
<text x="320" y="280" font-size="22" letter-spacing="3">FINE GOLD 999.9</text>
<text x="320" y="312" font-size="15" letter-spacing="2">MG-DEMO-{serial} · DEMO IMAGE</text>
</g>
</svg>
"""


def cast_side(weight):
    return f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 480" role="img" aria-label="Minted Gold {weight} cast gold bar, side view">
{DEFS}
<rect width="640" height="480" fill="url(#bg)"/>
<ellipse cx="320" cy="360" rx="260" ry="24" fill="#000" opacity=".6"/>
<polygon points="100,200 540,200 580,340 60,340" fill="url(#g)" stroke="#8d6411" stroke-width="3"/>
<polygon points="60,340 580,340 560,355 80,355" fill="#7d5a0e"/>
<text x="320" y="290" fill="{INK}" font-family="Georgia,serif" font-size="22" text-anchor="middle" letter-spacing="3" opacity=".8">MINTED GOLD · {weight}</text>
</svg>
"""


def squash(svg):
    return "".join(line.strip() for line in svg.splitlines()) + "\n"


for slug, weight, serial, kind in BARS:
    if kind == "minted":
        front, back = minted_front(weight, serial), minted_back(weight)
    else:
        front, back = cast_front(weight, serial), cast_side(weight)
    for name, svg in (("front", front), ("back", back)):
        with open(os.path.join(OUT, f"{slug}-{name}.svg"), "w") as f:
            f.write(squash(svg))
print("ok")
