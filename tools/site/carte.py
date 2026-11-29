#!/usr/bin/env python3
# THE HOME MAP, WRITTEN IN PLAIN HTML from the list in docs/site.js (for search engines and without script;
# site.js writes it again in the page). Run after changing the list: python3 tools/site/carte.py
import html, re, pathlib
docs = pathlib.Path(__file__).resolve().parents[2] / 'docs'
js = (docs / 'site.js').read_text()

def items(name):
    block = re.search(r"var %s = \[(.*?)\n  \];" % name, js, re.S).group(1)
    q = r"(?:'((?:[^'\\]|\\.)*)'|\"((?:[^\"\\]|\\.)*)\")"
    out = []
    for m in re.finditer(r"\[%s, (null|%s), %s\]" % (q, q, q), block):
        g = m.groups()
        text, link, small = g[0] or g[1], (None if g[2] == 'null' else g[3] or g[4]), g[5] or g[6]
        out.append([s.replace('\\u00a0', ' ') if s else s for s in (text, link, small)])
    return out

def col(kind, label, its):
    s = f'<nav class="col {kind}" aria-label="{html.escape(label)}"><div class="lbl">{html.escape(label)}</div>'
    for text, link, small in its:
        s += (f'<a href="{link}">' if link else '<div class="it">') + html.escape(text) + f'<small>{html.escape(small)}</small>' + ('</a>' if link else '</div>')
    return s + '</nav>'

carte = ('<div class="map" aria-label="Plan du site">' + col('f', "Ce qu'il fait", items('F'))
         + '<div class="srv"><b>Votre hébergeur</b><span>PHP · MySQL</span><div class="chips"><i>Mutualisé</i><i>ou votre serveur</i></div></div>'
         + col('u', 'Pour qui', items('U')) + '</div>')
index = docs / 'index.html'
page = index.read_text()
page, n = re.subn(r'(<div data-map>.*?-->).*?(</div>\n\n    <section>)', lambda m: m.group(1) + carte + m.group(2), page, count=1, flags=re.S)
assert n == 1, 'map block not found in index.html'
index.write_text(page)
print('carte écrite :', len(items('F')), 'fonctions,', len(items('U')), 'cas d\'usage')
