#!/usr/bin/env python3
# THE HOME MAP, WRITTEN IN PLAIN HTML from the list in docs/site.js (for search engines and without script;
# site.js writes it again in the page). Run after changing the list: python3 tools/site/carte.py
import html, re, pathlib
docs = pathlib.Path(__file__).resolve().parents[2] / 'docs'
js = (docs / 'site.js').read_text()

def items(name):
    """Every page of a list, in order: name, link, subtitle, place on the home (0 = menu only)."""
    block = re.search(r"var %s = \[(.*?)\n  \];" % name, js, re.S).group(1)
    q = r"(?:'([^']*)'|\"([^\"]*)\")"
    return [(g[0] or g[1], g[2] or g[3], g[4] or g[5], int(g[6] or 0))
            for g in re.findall(r"\[%s, %s, %s(?:, (\d))?\]" % (q, q, q), block)]

def col(kind, label, its):
    tiles = sorted((i for i in its if i[3]), key=lambda i: i[3])
    assert len(tiles) == 6, label
    return (f'<nav class="col {kind}" aria-label="{label}"><div class="lbl">{label}</div>'
            + ''.join(f'<a href="{l}">{html.escape(t)}<small>{html.escape(d)}</small></a>' for t, l, d, _ in tiles) + '</nav>')

F, U = items('F'), items('U')
carte = ('<div class="map">' + col('f', 'Les fonctions', F)
         + '<div class="hub"><div class="srv"><b>Votre hébergeur</b><span>vos données y restent</span><div class="chips"><i>Mutualisé</i><i>ou votre serveur</i></div></div></div>'
         + col('u', 'Pour qui', U)
         + '<nav class="foot" aria-label="Pour commencer"><a href="installer.html">Installer</a><a href="questions.html">Questions</a><a href="securite.html">Sécurité</a></nav></div>')
reste = ''.join(f'<a href="{l}">{html.escape(t)}</a>' for t, l, _, n in F + U if not n)
index = docs / 'index.html'
page = index.read_text()
page, n = re.subn(r'(<div data-map>.*?-->).*?(</div>\n\n    <p class="tout">)', lambda m: m.group(1) + carte + m.group(2), page, count=1, flags=re.S)
page, k = re.subn(r'(<nav id="tout"[^>]*>).*?(</nav>)', lambda m: m.group(1) + reste + m.group(2), page, count=1, flags=re.S)
assert n == k == 1, 'map block not found in index.html'
index.write_text(page)
print('carte écrite :', len(F), 'fonctions,', len(U), "cas d'usage")
