/* THE SCREENSHOTS OF THE PROJECT SITE AND ITS SLIDES, taken from the demo association (tools/site/demo.sh), in French.
 * Usage: PLAYWRIGHT=/path/to/playwright-core/index.mjs CHROMIUM=/path/to/chrome \
 *        node tools/site/captures.mjs <site address> <admin cookies (Netscape file)> [out dir, default docs/captures]
 * ONLY=<regex> takes only the pictures whose name matches (e.g. ONLY=ordinateur).
 * MEMBRE=<cookies file of a plain member (hugo@example.org)>: the pictures seen by a member (admin = 'membre').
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
const readCookies = (f) => readFileSync(f, 'utf8').split('\n')
    .map((l) => l.replace(/^#HttpOnly_/, '')).filter((l) => l && !l.startsWith('#'))
    .map((l) => l.split('\t')).filter((f) => f.length >= 7)
    .map(([, , path, secure, , name, value]) => ({ name, value, domain: host, path, secure: secure === 'TRUE' }));

const cookies = readCookies(COOKIES), membre = process.env.MEMBRE ? readCookies(process.env.MEMBRE) : null;

const desk = { viewport: { width: 1280, height: 800 }, locale: 'fr-FR' };
const phone = { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'fr-FR' };
async function shot(ctxOpts, admin, path, name, { full = false, orga = false, clip = null, hover = null, click = null, before = null, top = false } = {}) {
    if (process.env.ONLY && !new RegExp(process.env.ONLY).test(name)) return;
    if (admin === 'membre' && !membre) { console.error(`${name}: MEMBRE not given, skipped`); return; }
    const ctx = await browser.newContext(ctxOpts);
    if (admin) await ctx.addCookies((admin === 'membre' ? membre : cookies).filter((c) => orga || c.name !== 'vue_orga'));
    const page = await ctx.newPage();
    await page.goto(SITE + path, { waitUntil: 'networkidle' });
    await page.waitForTimeout(500);
    if (before) { await before(page); await page.waitForTimeout(300); }
    if (click) { await page.locator(click).first().click(); await page.waitForTimeout(300); }
    if (hover) { await page.getByText(hover).first().hover(); await page.waitForTimeout(300); }
    const file = join(OUT, `demo-${name}-${N}.png`);
    if (clip) {  // from the text clip[0] (its last occurrence if clip[2] is 'dernier') down to the text clip[1]
        // boxes are relative to the viewport: add the scroll (a click may have scrolled the page)
        const a = await (clip[2] === 'dernier' ? page.getByText(clip[0]).last() : page.getByText(clip[0]).first()).boundingBox(), z = await page.getByText(clip[1]).last().boundingBox();
        const sy = await page.evaluate(() => window.scrollY);
        const y0 = top ? 0 : Math.max(0, a.y + sy - 16 - (clip[4] || 0));  // top: from the page's top, the app's header in view
        await page.screenshot({ path: file, fullPage: true, clip: { x: 0, y: y0, width: page.viewportSize().width, height: z.y + sy + z.height + 16 + (clip[3] || 0) - y0 } });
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
// The feature pages
await shot(phone, true, '/cotisations', 'cotisations-haut-telephone', { clip: ['Cotisations 20', 'Voir et valider', 'premier', 20] });
await shot(phone, true, '/admin/membres', 'membres-attente-telephone', { clip: ['En attente de validation', 'Refuser'] });
await shot(phone, true, '/compte/double-authentification', 'securite-compte-telephone', { clip: ['Sécurité du compte', 'Ajouter une clé'] });
await shot(phone, true, '/espace/restauration-de-la-lanterne', 'espace-a-faire-telephone', { orga: true, clip: ['Restauration de la lanterne', 'Dépôt du dossier de subvention'] });
await shot(phone, false, '/page/l-association', 'contact-telephone', { clip: ['Pourquoi nous écrivez-vous ?', 'Votre message', 'premier', 190] });
await shot(phone, true, '/compte/cles', 'cles-ia-cle-telephone', { clip: ['Une clé permet', 'révoquer'] });
// A key date with its e-mail reminder: the form opened, organiser view
await shot(phone, true, '/espace/restauration-de-la-lanterne', 'rappel-date-telephone', { orga: true, click: 'summary:has-text("Ajouter une date")', clip: ['Dates clés', 'Délais choisis', 'dernier'] });
await shot(phone, true, '/admin/parametres', 'reglages-apparence-telephone', { clip: ['Logo', 'Choisir une couleur foncée'] });
await shot(phone, false, '/', 'accueil-couleurs-telephone', { top: true, clip: ['Les Amis du Phare', 'Espace membres', 'premier', 20] });
await shot(phone, true, '/compte/parametres', 'appareils-telephone', { click: '#appareils summary', clip: ['Appareils connectés', 'Déconnecter les autres appareils'] });
// The install tile: its button shows only when the browser offers the install, so it is shown here as the phone would
await shot(phone, true, '/compte/parametres', 'installer-telephone', { before: (p) => p.evaluate(() => { document.querySelector('[data-installer]').hidden = false; document.querySelector('[data-application-autre]').hidden = true; }), clip: ['Appareils connectés', 'Installer'] });
// Login by e-mail: the « type the code » screen, after asking for a link
await shot(phone, false, '/connexion', 'connexion-code-telephone', { before: async (p) => { await p.fill('input[name=email]', 'lea@example.org'); await p.waitForTimeout(3000); await Promise.all([p.waitForNavigation(), p.locator('form button[type=submit]').first().click()]); }, clip: ['Vérifiez vos e-mails', 'Valider'] });
// The use-case pages (lot 2)
await shot(phone, true, '/cotisations', 'cotisations-saison-telephone', { before: async (p) => { await p.locator('summary:has-text("Réglages des cotisations")').click(); await p.selectOption('select[name=cotisation_mois_debut]', '9'); }, clip: ['Réglages des cotisations', 'jour de cotisation', 'premier', -10, -6] });
await shot(phone, true, '/espace/comite-directeur', 'comite-fichiers-telephone', { orga: true, clip: ['Dates clés', 'Compte rendu AG 2025.pdf', 'dernier', 70] });
await shot(phone, true, '/espace/randonnee-du-sentier-des-douaniers', 'liste-attente-telephone', { clip: ['Déroulement', 'Je ne suis plus intéressé'] });
await shot(phone, true, '/espace/soiree-theatre-les-gardiens-de-la-nuit', 'place-a-payer-telephone', { clip: ['Déroulement', 'Je ne viens pas'] });
await shot(phone, true, '/espace/restauration-de-la-lanterne/gerer', 'journal-telephone', { click: '#onglet-journal', clip: ['Restauration de la lanterne', 'Espace créé', 'premier', 40] });
await shot(desk, false, '/', 'accueil-couleurs', { full: true });
await shot(phone, false, '/', 'accueil-agenda-telephone', { clip: ['Prochains événements', 'Visite du phare', 'premier', 80] });
// The older use-case pages, redone: each its own picture
await shot(phone, false, '/connexion', 'connexion-lien-telephone', { top: true, clip: ['Votre adresse e-mail', 'Se connecter', 'dernier', 20] });
await shot(phone, true, '/compte/parametres', 'appareils-appli-telephone', { click: '#appareils summary', clip: ['Appareils connectés', 'Déconnecter les autres appareils', 'premier', 6] });
await shot(phone, 'membre', '/espace/visite-du-phare-de-kerbrume', 'sortie-agenda-telephone', { top: true, before: async (p) => { const b = p.locator('.bandeau-fermer').first(); if (await b.isVisible()) { await b.click(); await p.waitForLoadState('networkidle'); } }, click: 'summary:has-text("Ajouter à mon agenda")', clip: ['Visite du phare de Kerbrume', 'Google Agenda', 'premier', 0] });
// Computer views for the officers' pages (feature and use-case pages): narrower window, the app's column fills it
const bureau = { viewport: { width: 1100, height: 760 }, deviceScaleFactor: 1.5, locale: 'fr-FR' };
await shot(bureau, true, '/cotisations', 'cotisations-haut-ordinateur', { top: true, clip: ['Cotisations 20', 'Importer', 'dernier', 18] });
await shot(bureau, true, '/admin/membres', 'membres-attente-ordinateur', { top: true, clip: ['En attente de validation', 'Refuser', 'dernier', 30] });
await shot(bureau, true, '/espace/restauration-de-la-lanterne', 'espace-a-faire-ordinateur', { top: true, orga: true, clip: ['Restauration de la lanterne', 'Dépôt du dossier de subvention'] });
await shot(bureau, true, '/espace/restauration-de-la-lanterne/gerer', 'journal-ordinateur', { top: true, click: '#onglet-journal', clip: ['Restauration de la lanterne', 'Espace créé', 'premier', 40] });
// Air around the rows kept in the picture (spacing only: no row is hidden or changed)
const air = (p) => p.evaluate(() => { for (const n of ['bernard@', 'léa']) { const li = [...document.querySelectorAll('#liste-cotisations li')].find((x) => x.textContent.toLowerCase().includes(n)); li.style.marginTop = '70px'; } });
await shot(bureau, true, '/cotisations', 'cotisations-relance-ordinateur', { before: air, clip: ['Bernard Lemoine', 'jeanne@example.org', 'premier', 8, 18] });
await shot(phone, true, '/cotisations', 'cotisations-relance-telephone', { before: air, clip: ['Bernard Lemoine', 'jeanne@example.org', 'premier', 90, 18] });
await shot(bureau, true, '/espaces', 'espaces-meteo-ordinateur', { top: true, orga: true, clip: ['Vue d\'ensemble', 'Marc Girard', 'premier', 14] });
await shot(phone, true, '/espaces', 'espaces-meteo-telephone', { top: true, orga: true, clip: ['Vue d\'ensemble', 'Marc Girard', 'premier', 14] });
// A citizens' association: the day's page, seen by a member (its banner dismissed if it shows)
const sansBandeau = async (p) => { const b = p.locator('.bandeau-fermer').first(); if (await b.isVisible()) { await b.click(); await p.waitForLoadState('networkidle'); } };
await shot(bureau, 'membre', '/espace/journee-citoyenne-des-collegiens', 'journee-citoyenne-ordinateur', { top: true, before: sansBandeau, clip: ['Journée citoyenne', 'partenaire', 'premier', 20] });
await shot(phone, 'membre', '/espace/journee-citoyenne-des-collegiens', 'journee-citoyenne-telephone', { top: true, before: sansBandeau, clip: ['Journée citoyenne', 'partenaire', 'premier', 20] });
// Last: edit mode stays in the admin's session
await shot(desk, true, '/?edition=1', 'accueil-modifier', { hover: 'année de création', clip: ['Depuis 1987', 'Cale du Moulin'] });
await shot(phone, true, '/?edition=1', 'accueil-modifier-telephone', { before: (p) => p.addStyleTag({ content: '.crayon-flottant{display:none!important}' }), hover: 'année de création', clip: ['Depuis 1987', 'chantiers par an', 'premier', 40] });
await shot(bureau, true, '/?edition=1', 'accueil-modifier-ordinateur', { top: true, hover: 'année de création', clip: ['Depuis 1987', 'chantiers par an', 'premier', 22] });
await shot(desk, true, '/?edition=0', 'fin-edition');
await browser.close();
