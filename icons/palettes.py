#!/usr/bin/env python3
"""Farbpaletten von Neutron Design: laden und auf Kontrast prüfen (WCAG 2.1 AA).

Aufruf:  python3 palettes.py      -> Kontrast-Bericht aller Paletten
Quelle:  palettes.json  ({id, name, light{…}, dark{…}, accent2, talk_hue})
"""
import json, os, sys

HERE = os.path.dirname(os.path.abspath(__file__))
ROLES = ["shell", "panel", "weak", "border", "text", "text-weak",
         "primary", "primary-hover", "element", "element-hover", "on-accent",
         "soft", "soft-hover", "soft-text"]

# (Vordergrund, Hintergrund, Mindestkontrast, wofür)
PAIRS = [
    ("text", "panel", 4.5, "Text auf Inhalt"),
    ("text", "shell", 4.5, "Text auf Seitenleiste"),
    ("text-weak", "panel", 4.5, "schwacher Text auf Inhalt"),
    ("text-weak", "shell", 4.5, "schwacher Text auf Seitenleiste"),
    ("text-weak", "weak", 4.5, "schwacher Text auf schwacher Fläche"),
    ("on-accent", "element", 4.5, "Text auf Akzent-Knopf"),
    ("on-accent", "element-hover", 4.5, "Text auf Akzent-Knopf (Hover)"),
    ("soft-text", "soft", 4.5, "Text auf sanftem Akzent"),
    ("soft-text", "soft-hover", 4.5, "Text auf sanftem Akzent (Hover)"),
    ("primary", "panel", 3.0, "Akzent (Symbole, Ränder) auf Inhalt"),
    ("primary", "shell", 3.0, "Akzent auf Seitenleiste"),
    ("element", "panel", 3.0, "Akzent-Knopf auf Inhalt"),
]


def _lum(hexcol):
    h = hexcol.lstrip("#")
    if len(h) == 3:
        h = "".join(c * 2 for c in h)
    def ch(v):
        v = int(v, 16) / 255
        return v / 12.92 if v <= 0.04045 else ((v + 0.055) / 1.055) ** 2.4
    r, g, b = (ch(h[i:i + 2]) for i in (0, 2, 4))
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


def contrast(a, b):
    la, lb = sorted((_lum(a), _lum(b)), reverse=True)
    return (la + 0.05) / (lb + 0.05)


def load():
    data = json.load(open(os.path.join(HERE, "palettes.json"), encoding="utf-8"))
    for p in data:
        for mode in ("light", "dark"):
            missing = [r for r in ROLES if r not in p[mode]]
            if missing:
                raise SystemExit(f"Palette {p['id']} ({mode}): Rollen fehlen: {', '.join(missing)}")
    return data


def check(p):
    """Liste der Verstöße: (Modus, Beschreibung, Kontrast, Minimum)."""
    bad = []
    for mode in ("light", "dark"):
        c = p[mode]
        for fg, bg, need, what in PAIRS:
            r = contrast(c[fg], c[bg])
            if r < need:
                bad.append((mode, what, r, need))
    return bad


if __name__ == "__main__":
    ok = True
    for p in load():
        print(f"\n{p['id']} – {p['name']['de']}")
        for mode in ("light", "dark"):
            c = p[mode]
            line = []
            for fg, bg, need, what in PAIRS:
                r = contrast(c[fg], c[bg])
                mark = "" if r >= need else " ✗"
                line.append(f"{fg}/{bg} {r:.1f}{mark}")
            print(f"  {mode:5}: " + ", ".join(line))
        if check(p):
            ok = False
    sys.exit(0 if ok else 1)
