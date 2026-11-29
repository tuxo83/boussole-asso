/* THE SCREENSHOTS OF THE PROJECT SITE AND ITS SLIDES, taken from the demo association (tools/site/demo.sh), in French.
 * Usage: PLAYWRIGHT=/path/to/playwright-core/index.mjs CHROMIUM=/path/to/chrome \
 *        node tools/site/captures.mjs <site address> <admin cookies (Netscape file)> [out dir, default docs/captures]
 * Each picture gets a new name when it changes (demo-<what>-<n>.png): a picture already shown is never rewritten. */
import { readFileSync, mkdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const [SITE, COOKIES, OUTARG] = process.argv.slice(2);
if (!SITE || !COOKIES) { console.error('usage: captures.mjs <site> <cookies file> [out dir]'); process.exit(2); }
const OUT = OUTARG || join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'docs', 'captures');
const N = process.env.N || '1';
mkdirSync(OUT, { recursive: true });

const pw = await import(pathToFileURL(process.env.PLAYWRIGHT || 'playwright-core').href);
/* French everywhere, even in the browser's own controls (the file button says « Parcourir », not « Choose File »). */
const browser = await pw.chromium.launch({ executablePath: process.env.CHROMIUM || undefined, args: ['--lang=fr-FR'],
    env: { ...process.env, LANG: 'fr_FR.UTF-8', LANGUAGE: 'fr' } });
const host = new URL(SITE).hostname;
const cookies = readFileSync(COOKIES, 'utf8').split('\n')
    .map((l) => l.replace(/^#HttpOnly_/, '')).filter((l) => l && !l.startsWith('#'))
    .map((l) => l.split('\t')).filter((f) => f.length >= 7)
    .map(([, , path, secure, , name, value]) => ({ name, value, domain: host, path, secure: secure === 'TRUE' }));

const desk = { viewport: { width: 1280, height: 800 }, locale: 'fr-FR' };
const phone = { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'fr-FR' };
async function shot(ctxOpts, admin, path, name, { full = false, orga = false, clip = null } = {}) {
    const ctx = await browser.newContext(ctxOpts);
    if (admin) await ctx.addCookies(cookies.filter((c) => orga || c.name !== 'vue_orga'));
    const page = await ctx.newPage();
    await page.goto(SITE + path, { waitUntil: 'networkidle' });
    await page.waitForTimeout(500);
    const file = join(OUT, `demo-${name}-${N}.png`);
    if (clip) {  // from the text clip[0] down to the text clip[1]
        const a = await page.getByText(clip[0]).first().boundingBox(), z = await page.getByText(clip[1]).last().boundingBox();
        await page.screenshot({ path: file, fullPage: true, clip: { x: 0, y: Math.max(0, a.y - 16), width: page.viewportSize().width, height: z.y + z.height - a.y + 32 } });
    } else await page.screenshot({ path: file, fullPage: full });
    await ctx.close();
    console.log(file);
}

await shot(desk, false, '/', 'accueil', { full: true });
await shot(phone, false, '/', 'accueil-telephone');
await shot(desk, true, '/admin/pages/1', 'editeur', { full: true });
await shot(desk, true, '/cotisations', 'cotisations', { full: true });
await shot(desk, true, '/espaces', 'espaces', { orga: true });
await shot(phone, true, '/espace/visite-du-phare-de-kerbrume', 'sortie-telephone', { full: true });
await shot(phone, false, '/connexion', 'connexion-telephone');
await shot(phone, true, '/espace/balade-guidee-aux-sept-iles', 'liste-proposee-telephone', { orga: true, clip: ['Liste proposée', 'Valider la liste'] });
await shot(desk, true, '/espace/balade-guidee-aux-sept-iles', 'liste-proposee', { orga: true, clip: ['Liste proposée', 'Valider la liste'] });
await browser.close();
