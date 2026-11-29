/* THE SHARE IMAGE OF A PAGE (og:image, 1200 x 630): a few words on the left, the page's screenshot enlarged on the right,
 * so that a preview in a messaging app stays readable. Made by code like the screenshots, never by hand.
 * Usage: PLAYWRIGHT=/path/to/playwright-core/index.mjs CHROMIUM=/path/to/chrome \
 *     node tools/site/partage.mjs "<3 to 5 words>" docs/captures/demo-xxx-1.png docs/captures/og-xxx-1.png [top crop, 0-1] */
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
const [words, shot, out, top = '0'] = process.argv.slice(2);
if (!words || !shot || !out) { console.error('usage: partage.mjs "<mots>" <capture> <sortie> [haut, 0-1]'); process.exit(2); }
const pw = await import(pathToFileURL(process.env.PLAYWRIGHT || 'playwright-core').href);
const browser = await pw.chromium.launch({ executablePath: process.env.CHROMIUM || undefined });
const page = await browser.newPage({ viewport: { width: 1200, height: 630 } });
const img = 'data:image/png;base64,' + readFileSync(shot).toString('base64');
const esc = (s) => s.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
await page.setContent(`<!doctype html><html lang="fr"><meta charset="utf-8"><style>
  body{margin:0;width:1200px;height:630px;display:grid;grid-template-columns:1fr 520px;background:#e6eef6;font-family:system-ui,"DejaVu Sans",sans-serif;color:#1b2430;overflow:hidden}
  .t{padding:70px 40px 60px 70px;display:flex;flex-direction:column;justify-content:space-between}
  .t b{font-size:30px;color:#1f4e79;display:flex;align-items:center;gap:12px}
  .t h1{font-size:68px;line-height:1.08;margin:0;letter-spacing:-.02em}
  .t p{margin:0;font-size:26px;color:#5b6675}
  .s{margin:40px 50px 0 0;border:2px solid #1f4e79;border-bottom:0;border-radius:22px 22px 0 0;overflow:hidden;background:#fff}
  .s img{width:100%;display:block;margin-top:calc(-1 * ${Number(top)} * 100%)}
</style><div class="t"><b><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m16.2 7.8-2.1 6.3-6.3 2.1 2.1-6.3z"/></svg>boussole</b>
<h1>${esc(words)}</h1><p>Gratuit, pour les associations</p></div><div class="s"><img src="${img}"></div>`);
await page.waitForTimeout(200);
await page.screenshot({ path: out });
await browser.close();
console.log(out);
