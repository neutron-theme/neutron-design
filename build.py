#!/usr/bin/env python3
"""Builds the Nextcloud app "neutron_theme" (Neutron Design).

Sources: app/ (PHP, templates, JS, l10n), design/neutron.css, icons/ (generator + Lucide/MDI data).
Result:  build/neutron_theme/ and build/neutron_theme.tar.gz
Usage:   python3 build.py
"""
import base64, json, os, re, shutil, subprocess, sys, tarfile

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = HERE
SRC = os.path.join(HERE, "app")
CSS_SRC = os.path.join(HERE, "design", "neutron.css")
GEN = os.path.join(HERE, "icons")
BUILD = os.path.join(HERE, "build")
THEME = os.path.join(BUILD, "_icons")
APP = os.path.join(BUILD, "neutron_theme")
# Platzhalter für den Web-Pfad von img/ – setzt die App zur Laufzeit ein
# (ImagesCssController), weil Apps in /apps, /custom_apps oder anderswo liegen können.
IMG_WEB = "__NEUTRON_IMG__"
# Teile, die nur bei Neutron-Violett als Primärfarbe gelten, stehen zwischen diesen
# Markierungen und landen in css/neutron-violet.css (siehe E1 in plan-appstore.md).
VIOLET = re.compile(r"/\* @violett-start \*/(.*?)/\* @violett-ende \*/", re.S)
violet_parts = []


def split_violet(text):
    violet_parts.extend(m.strip() for m in VIOLET.findall(text))
    return VIOLET.sub("", text)


def out(rel):
    p = os.path.join(APP, rel)
    os.makedirs(os.path.dirname(p), exist_ok=True)
    return p


shutil.rmtree(BUILD, ignore_errors=True)
shutil.copytree(SRC, APP, ignore=shutil.ignore_patterns(".DS_Store", "* [0-9].*", "* [0-9]"))  # ohne Sync-Konfliktkopien („x 2.svg“)

# ---------- Icons erzeugen (Lucide -> Neutron-Icons und Icon-CSS) ----------
# Zuerst die Zuordnungstabelle (mdi-lucide.json): build.py braucht sie für die Inline-Symbole.
subprocess.run([sys.executable, os.path.join(GEN, "match.py")], check=True, stdout=subprocess.DEVNULL)
subprocess.run([sys.executable, os.path.join(GEN, "generate.py"), os.path.join(GEN, "vendor", "lucide-0.460.0", "icons"), THEME],
               check=True, stdout=subprocess.DEVNULL)

# ---------- Grund-Design: Schrift als eigene Datei ----------
css = open(CSS_SRC, encoding="utf-8").read()
m = re.search(r'url\("data:font/woff2;base64,([A-Za-z0-9+/=]+)"\)', css)
if not m:
    raise SystemExit("eingebettete Inter-Schrift nicht gefunden")
with open(out("fonts/inter.woff2"), "wb") as f:
    f.write(base64.b64decode(m.group(1)))
css = css[:m.start()] + 'url("../fonts/inter.woff2")' + css[m.end():]
css = css.replace(', eingebettet ----------', ' ----------', 1)
css = css.replace('   Für die App "Custom CSS" (theming_customcss)\n', '   Teil der App "Neutron-Design" (neutron_theme)\n', 1)
css = split_violet(css)
with open(out("css/neutron.css"), "w", encoding="utf-8") as f:
    f.write(css)

# ---------- Icon-CSS ----------
icons = open(os.path.join(THEME, "core/css/server.css"), encoding="utf-8").read()
icons = icons.replace("url(../img/", "url(../img/core/")
icons = split_violet(icons)
with open(out("css/neutron-icons.css"), "w", encoding="utf-8") as f:
    f.write(icons)

# ---------- Bilder ----------
shutil.copytree(os.path.join(THEME, "core/img"), os.path.join(APP, "img/core"))
for app in sorted(os.listdir(os.path.join(THEME, "apps"))):
    src = os.path.join(THEME, "apps", app, "img")
    if os.path.isdir(src):
        shutil.copytree(src, os.path.join(APP, "img/apps", app))
# Nicht Teil der App (Branding/Einstellungen der jeweiligen Instanz):
# Willkommensdatei (skeleton) und Neutron-App-Icons bleiben im privaten Paket.
for fn in ("manifest.json", "neutron-app-192.png", "neutron-app-512.png"):
    p = os.path.join(APP, "img/core", fn)
    if os.path.exists(p):
        os.remove(p)

# ---------- Bild-Ersetzung per CSS ----------
# Nextcloud 35 bindet Icons auf zwei Arten ein:
#   <img src=".../apps/<app>/img/<datei>">              (Einstellungen, Konto-Menü)
#   style="--app-icon-url: url(.../apps/<app>/img/…)"   (App-Menü in der Kopfzeile)
# Für jedes Neutron-Bild gibt es eine Regel pro Art. Die Pfadangabe beginnt mit
# "/img/" bzw. "apps/", damit "app.svg" nicht zu "app-dark.svg" passt.
# Elemente mit --app-icon-url (App-Menü, aktuelle App) und die App-Reihenfolge mit <svg><image>
APP_ICON_EL = (".app-icon__img", ".app-menu__current-app-glyph")
APP_ORDER = "li.order-selector-element"
rules = ["/* Neutron-Design: Nextcloud-Bilder durch Neutron-Bilder ersetzen (erzeugt von build-app.py) */"]
violet_rules = []
for base, _, files in sorted(os.walk(os.path.join(APP, "img"))):
    for fn in sorted(files):
        if not fn.endswith(".svg"):
            continue
        rel = os.path.relpath(os.path.join(base, fn), os.path.join(APP, "img")).replace(os.sep, "/")
        part = rel.split("/")
        if len(part) == 1:                         # eigenes App-Symbol (img/app.svg), kein Ersatz
            continue
        if part[:2] == ["core", "neutron-legacy"]:  # ältere Kern-Symbole: eigene Variablen, siehe unten
            continue
        if part[0] == "core":                      # core/<ordner>/<datei>
            nc = "/core/img/" + "/".join(part[1:])
        else:                                      # apps/<app>/<datei>
            nc = f"apps/{part[1]}/img/" + "/".join(part[2:])
        url = f"url(../img/{rel})"
        # In einer CSS-Variablen wird url() dort aufgelöst, wo Nextcloud sie
        # verwendet, nicht hier. Daher dort der Web-Pfad der App (zur Laufzeit gesetzt).
        abs_url = f"url({IMG_WEB}/{rel})"
        target = violet_rules if "/filetypes/folder" in nc else rules   # violette Ordner nur bei Violett
        target.append(f'img[src*="{nc}"] {{ content: {abs_url}; }}')
        # Nur die zwei Elemente, an denen Nextcloud --app-icon-url setzt – ein freies [style*=…]
        # müsste jedes Element mit style-Attribut durchsuchen (teuer bei großen Listen).
        target.append(", ".join(f"{el}[style*='{nc}{end}']" for el in APP_ICON_EL for end in ('\"', '?'))
                      + f" {{ --app-icon-url: {abs_url} !important; }}")
        # Schnellaktionen im App-Menü („Ereignis“, „Textdokument“): eigene Variable
        target.append(", ".join(f".app-action-icon__img[style*='{nc}{end}']" for end in ('\"', '?'))
                      + f" {{ --app-action-icon-url: {abs_url} !important; }}")
        if part[0] == "apps":
            # <svg><image href="…/apps/<app>/img/…"> (z. B. Theming → Default app priority):
            # Bild ausblenden, Neutron-Symbol als Maske in Textfarbe auf das umgebende svg
            target.append(f'{APP_ORDER} > svg > image[*|href*="{nc}"] {{ visibility: hidden; }}')
            target.append(f'{APP_ORDER} > svg:has(> image[*|href*="{nc}"]) {{ background-color: currentColor; '
                          f'mask: {abs_url} center / contain no-repeat; }}')
# Schnellaktion „Textdokument“ der Text-App: Symbol als eingebettete Daten-URL ohne Pfad;
# erkannt am festen Base64-Ausschnitt ihres Pfads („M19 3H5c-1.1 0-2 .9-2 2v14c0 …“)
rules.append(".app-action-icon__img[style*='Ik0xOSAzSDVjLTEuMSAwLTIgLjktMiAydjE0YzAg'] "
             f"{{ --app-action-icon-url: url({IMG_WEB}/apps/office/app.svg) !important; }}")
# App-eigene Symbol-Klassen (icon-<app>, z. B. im Nachrichtenmenü von Talk):
# die Apps setzen background-image direkt auf ihre Bilddatei, nicht über img/style
for app in ("deck", "tasks"):
    rules.append(f"html .icon-{app} {{ background-image: url({IMG_WEB}/apps/{app}/{app}-dark.svg); }}")
    rules.append(f"html .icon-{app}-white, html .icon-{app}.icon-white {{ background-image: url({IMG_WEB}/apps/{app}/{app}.svg); }}")
# Ältere Kern-Symbole (CSS-Klassen icon-<name>): Nextcloud setzt sie als Variablen
# --original-icon-<name>-dark/-white auf :root; html:root gewinnt unabhängig von der Reihenfolge.
legacy_dir = os.path.join(APP, "img/core/neutron-legacy")
legacy = [f"--original-icon-{fn[:-4]}: url({IMG_WEB}/core/neutron-legacy/{fn});"
          for fn in sorted(os.listdir(legacy_dir)) if fn.endswith(".svg")]
rules.append("/* Ältere Kern-Symbole (icon-<name>) */")
rules.append("html:root { " + " ".join(legacy) + " }")
# Ordner (icon-folder, z. B. Suche): gefüllter Neutron-Ordner – nur bei Violett, sonst Nextcloud-Ordner
violet_rules.append(f"html:root {{ --original-icon-folder-dark: url({IMG_WEB}/core/filetypes/folder.svg); "
                    f"--original-icon-folder-white: url({IMG_WEB}/core/filetypes/folder.svg); }}")
# Talk-Startseite: die Karten-Bilder (img/dashboard/*.webp) sind fest blau; Farbton zu Neutron-Violett drehen
violet_rules.append(".talk-dashboard-wrapper .dashboard-section::before { filter: hue-rotate(42deg) saturate(1.05); }")
# … schmal oder mit Liste zeichnet Talk das Bild weich und überschreibt damit den Filter: beides zusammen setzen
violet_rules.append("html body .talk-dashboard-wrapper .dashboard-section--background.dashboard-section--veiled::before "
                    "{ filter: blur(var(--dashboard-section-blur, 10px)) hue-rotate(42deg) saturate(1.05); }")
# … im Dunkelmodus haben sie einen fast schwarzen Grund in anderem Farbton, der beim Drehen kippt
# (weinrot, grün). „lighten“ lässt nur die helleren Figuren durch, darunter liegt die Palettenfläche.
# Talk setzt auf der Karte selbst isolation: isolate, das Mischen bleibt also in der Karte.
_dark = ("body[data-theme-dark]", "body[data-theme-dark-highcontrast]")
def _talk_dark(bodies):
    return (", ".join(f"{b} .talk-dashboard-wrapper .dashboard-section--background" for b in bodies)
            + " { background-color: var(--pn-weak); }\n"
            + ", ".join(f"{b} .talk-dashboard-wrapper .dashboard-section--background::before" for b in bodies)
            + " { mix-blend-mode: lighten; }")
violet_rules.append(_talk_dark(_dark))
violet_rules.append("@media (prefers-color-scheme: dark) {\n" + _talk_dark(("body[data-theme-default]",)) + "\n}")
# Teams-Banner: das Bild (teams-illustration.svg) ist fest blau; gleicher Farbton wie bei Talk
violet_rules.append('[class*="home-view__banner-illustration-image"] { filter: hue-rotate(42deg) saturate(1.05); }')
# neutron-images.css und neutron-palette-*.css werden über eine Route ausgeliefert,
# die __NEUTRON_IMG__ durch den echten Pfad ersetzt (ImagesCssController).
with open(out("css/neutron-images.css"), "w", encoding="utf-8") as f:
    f.write("\n".join(rules) + "\n")
# ---------- Farbpaletten (Theme-Engine, siehe plan-theme-engine.md) ----------
# palettes.json: je Palette die Rohwerte für Hell und Dunkel. Der Bau prüft den Kontrast
# (WCAG AA) und schreibt je Palette css/neutron-palette-<id>.css: Rohwerte + die
# @violett-Teile (Zuordnung zu Nextclouds --color-primary-*, Ordner, Talk-Bilder).
# Geladen wird eine Palette, wenn Nextclouds Hauptfarbe ihrem Akzent (light.element) entspricht.
sys.path.insert(0, GEN)
import palettes as _pal
PALETTES = _pal.load()
for _p in PALETTES:
    _bad = _pal.check(_p)
    if _bad:
        raise SystemExit(f"Palette {_p['id']}: Kontrast zu gering: " +
                         "; ".join(f"{m} {w} {r:.2f} < {n}" for m, w, r, n in _bad))
# Standardwerte in neutron.css (gelten bei jeder anderen Hauptfarbe) = Palette „neutron“
_base = open(out("css/neutron.css"), encoding="utf-8").read()
_neutron = next(p for p in PALETTES if p["id"] == "neutron")
for _mode, _k in (("light", "l"), ("dark", "d")):
    for _role in ("shell", "panel", "weak", "border", "text", "text-weak"):
        _want = _neutron[_mode][_role].lower()
        _m = re.search(rf"--pn-{_k}-{_role}:\s*(#[0-9a-fA-F]+)", _base)
        if not _m or _m.group(1).lower() != _want:
            raise SystemExit(f"neutron.css --pn-{_k}-{_role} weicht von palettes.json ab ({_want})")
    _h = _neutron[_mode]["panel"].lstrip("#")
    _rgb = f"{int(_h[0:2], 16)}, {int(_h[2:4], 16)}, {int(_h[4:6], 16)}"
    if not re.search(rf"--pn-{_k}-panel-rgb:\s*{_rgb};", _base):
        raise SystemExit(f"neutron.css --pn-{_k}-panel-rgb muss {_rgb} sein")
FOLDER_DARK = ("#5b38f0", "#9b82ff", "#7b5cff")      # Farben im Ordner-Symbol (build.py)
FOLDER_LIGHT = ("#b9a8ff", "#d6cdff", "#c3b5ff")
template = [p.replace("url(../img/", f"url({IMG_WEB}/") for p in violet_parts] + violet_rules
palette_index = []
for p in PALETTES:
    pid = p["id"]
    raw = []
    for mode, k in (("light", "l"), ("dark", "d")):
        raw += [f"--pn-{k}-{role}: {p[mode][role]};" for role in _pal.ROLES]
        _h = p[mode]["panel"].lstrip("#")                 # für rgba(var(--color-main-background-rgb), …)
        raw.append(f"--pn-{k}-panel-rgb: {int(_h[0:2], 16)}, {int(_h[2:4], 16)}, {int(_h[4:6], 16)};")
        # Weiße Symbole auf dem Akzent: bei dunkler Knopfschrift abdunkeln (Ablauf-Karten u. a.)
        raw.append(f"--pn-{k}-on-accent-filter: "
                   + ("none;" if _pal.contrast(p[mode]["on-accent"], "#000000") > 10 else "brightness(0);"))
    raw.append(f"--pn-accent-2: {p['accent2']};")
    body = "\n".join(template).replace("hue-rotate(42deg)", f"hue-rotate({p['talk_hue']}deg)")
    if "folder" in p:                                  # Ordner-Symbole in den Farben der Palette
        src_dir = os.path.join(APP, "img/core/filetypes")
        for fn in sorted(os.listdir(src_dir)):
            if fn.startswith("folder") and fn.endswith(".svg"):
                svg = open(os.path.join(src_dir, fn), encoding="utf-8").read()
                for a, b in zip(FOLDER_DARK + FOLDER_LIGHT, p["folder"] + p["folder_light"]):
                    svg = svg.replace(a, b)
                with open(out(f"img/palettes/{pid}/{fn}"), "w", encoding="utf-8") as f:
                    f.write(svg)
        body = body.replace(f"{IMG_WEB}/core/filetypes/folder", f"{IMG_WEB}/palettes/{pid}/folder")
    with open(out(f"css/neutron-palette-{pid}.css"), "w", encoding="utf-8") as f:
        f.write(f"/* Neutron-Design: Palette „{p['name']['de']}“ – geladen, wenn die Hauptfarbe {p['light']['element']} ist */\n"
                + "html:root { " + " ".join(raw) + " }\n" + body + "\n")
    # Farbstreifen der Auswahl (wie Android): Akzent hell/dunkel, zweiter Akzent, sanft, Flächen
    palette_index.append({"id": pid, "name": p["name"], "primary": p["light"]["element"].lower(),
                          "swatch": [p["light"]["element"], p["dark"]["primary"], p["accent2"],
                                     p["light"]["soft"], p["light"]["shell"], p["dark"]["shell"]],
                          "light": p["light"], "dark": p["dark"]})
with open(out("data/palettes.json"), "w", encoding="utf-8") as f:
    json.dump(palette_index, f, ensure_ascii=False, indent=1)

# ---------- JS: Dateityp-Liste einsetzen ----------
ftypes = sorted(fn[:-4] for fn in os.listdir(os.path.join(APP, "img/core/filetypes")) if fn.endswith(".svg"))
js = open(os.path.join(SRC, "js/neutron.src.js"), encoding="utf-8").read()
js = js.replace("__FILETYPES__", "[" + ", ".join(f"'{t}'" for t in ftypes) + "]")
# Talk-Avatare: innerer SVG-Inhalt der benötigten Lucide-Icons
_talk = ["sparkles", "notebook-pen", "lightbulb", "file-text", "lock", "mail", "phone",
         "calendar", "globe", "link", "user", "users"]
_lu_dir = os.path.join(GEN, "vendor", "lucide-0.460.0", "icons")
_talk_lu = {n: re.sub(r"\s+", " ", re.search(r"<svg[^>]*>(.*)</svg>", open(os.path.join(_lu_dir, n + ".svg"),
            encoding="utf-8").read(), re.S).group(1)).strip() for n in _talk}
js = js.replace("__TALK_LUCIDE__", json.dumps(_talk_lu))
with open(out("js/neutron.js"), "w", encoding="utf-8") as f:
    f.write(js)
os.remove(os.path.join(APP, "js/neutron.src.js"))

# Manifest: erzeugt die App zur Laufzeit aus Name und Farbe der Instanz (ManifestController).

shutil.rmtree(THEME)

# ---------- Daten für die Selbstheilung (siehe plan-selbstheilung.md) ----------
# mdi-lucide.json: {mdi: [lucide, stufe]} für alle MDI-Icons (vorausberechnet von match.py)
# lucide.json:     {lucide: innerer SVG-Inhalt} für alle Lucide-Icons, ohne Hülle
table = json.load(open(os.path.join(GEN, "mdi-lucide.json"), encoding="utf-8"))
with open(out("data/mdi-lucide.json"), "w", encoding="utf-8") as f:
    json.dump({k: v[:2] for k, v in table.items()}, f, separators=(",", ":"), sort_keys=True)
LUCIDE_ICONS = os.path.join(GEN, "vendor", "lucide-0.460.0", "icons")
inner_svg = {}
for fn in sorted(os.listdir(LUCIDE_ICONS)):
    if " " in fn:                                   # Sync-Konfliktkopie („x 2.svg“)
        continue
    if fn.endswith(".svg"):
        s = open(os.path.join(LUCIDE_ICONS, fn), encoding="utf-8").read()
        m = re.search(r"<svg[^>]*>(.*)</svg>", s, re.S)
        inner_svg[fn[:-4]] = re.sub(r"\s+", " ", m.group(1)).strip()
with open(out("data/lucide.json"), "w", encoding="utf-8") as f:
    json.dump(inner_svg, f, separators=(",", ":"), sort_keys=True)

# ---------- Übersetzungen: l10n/<sprache>.json -> zusätzlich .js für die Oberfläche ----------
for fn in sorted(os.listdir(os.path.join(APP, "l10n"))):
    if fn.endswith(".json"):
        d = json.load(open(os.path.join(APP, "l10n", fn), encoding="utf-8"))
        with open(os.path.join(APP, "l10n", fn[:-5] + ".js"), "w", encoding="utf-8") as f:
            f.write('OC.L10N.register(\n    "neutron_theme",\n    ' + json.dumps(d["translations"], ensure_ascii=False, indent=1)
                    + ',\n' + json.dumps(d["pluralForm"]) + ');\n')

# ---------- Paket ----------
def clean(ti):
    ti.uid = ti.gid = 0
    ti.uname = ti.gname = "root"
    return None if os.path.basename(ti.name).startswith((".", "._")) else ti

with tarfile.open(os.path.join(BUILD, "neutron_theme.tar.gz"), "w:gz") as t:
    t.add(APP, arcname="neutron_theme", filter=clean)

n = sum(len(f) for _, _, f in os.walk(APP))
size = os.path.getsize(os.path.join(BUILD, "neutron_theme.tar.gz"))
print(f"fertig: {n} Dateien, Paket {size // 1024} KB -> {os.path.relpath(BUILD, ROOT)}/neutron_theme.tar.gz")
