/* The deck as one self-contained HTML slideshow, for reviewing the slides before filming: every element shown,
 * screenshots inlined, arrow keys or a click to move, scaled to the window.
 * Usage: node tools/video/diaporama.mjs [out.html]   (default: WORK/diaporama.html) */
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join, dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const WORK = process.env.WORK || '/tmp/boussole-video';
const out = process.argv[2] || join(WORK, 'diaporama.html');
mkdirSync(dirname(out), { recursive: true });
const html = readFileSync(join(HERE, 'deck.html'), 'utf8')
    .replace(/src="([^"]+\.png)"/g, (_, f) => `src="data:image/png;base64,${readFileSync(resolve(HERE, f)).toString('base64')}"`)
    .replace('</style>', `[data-n]{opacity:1;transform:none}
.rot [data-n]{opacity:0}.rot [data-n].on{opacity:1}
html,body{width:100vw;height:100vh;background:#1b2430}
#stage{position:absolute;left:0;top:0;width:1920px;height:1080px;transform-origin:0 0;background:var(--bg);overflow:hidden}
#num{position:fixed;right:16px;bottom:12px;color:#fff;font:600 16px system-ui;opacity:.7}
</style>`)
    .replace('<body>', '<body><div id="stage">')
    .replace('</body>', `</div><div id="num"></div><script>
var s = [].slice.call(document.querySelectorAll('.slide')), i = 0;
function show(k) { i = Math.max(0, Math.min(s.length - 1, k)); s.forEach(function (e, j) { e.classList.toggle('on', j === i); });
  document.getElementById('num').textContent = (i + 1) + ' / ' + s.length + ' · ' + s[i].id; }
function fit() { var z = Math.min(innerWidth / 1920, innerHeight / 1080), st = document.getElementById('stage');
  st.style.transform = 'translate(' + (innerWidth - 1920 * z) / 2 + 'px,' + (innerHeight - 1080 * z) / 2 + 'px) scale(' + z + ')'; }
addEventListener('keydown', function (e) { if (/Right|Down|PageDown| /.test(e.key)) show(i + 1); if (/Left|Up|PageUp/.test(e.key)) show(i - 1); });
addEventListener('click', function (e) { show(e.clientX > innerWidth / 3 ? i + 1 : i - 1); });
addEventListener('resize', fit); fit(); show(0);
[].forEach.call(document.querySelectorAll('.rot'), function (r) { var k = 0, w = r.children; w[0].classList.add('on');
  setInterval(function () { w[k].classList.remove('on'); k = (k + 1) % w.length; w[k].classList.add('on'); }, 2200); });
</script></body>`);
writeFileSync(out, html);
console.log(out);
