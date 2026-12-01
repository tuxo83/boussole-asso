/* THE SITE MAP, shared: the home's main visual ([data-map], 6 + 6 tiles) and the menu of every page (the « Menu »
   button opens it in a dialog: every page, by group). Blue = what Boussole does, terracotta = for whom.
   One list for both: a number after the subtitle = its place among the 6 tiles of the home.
   After a change here: python3 tools/site/carte.py (the plain HTML copy in index.html). */
(function () {
  var F = [
    ['Pour le public', [
      ['Site public', 'site-public.html', 'pages, prochaines sorties', 1],
      ['À vos couleurs', 'a-vos-couleurs.html', 'nom, logo, couleurs']
    ]],
    ['Pour les membres', [
      ['Agenda', 'agenda.html', "vœux, liste d'attente", 2],
      ['Connexion', 'connexion.html', 'lien, code, empreinte', 6],
      ['Sur le téléphone', 'telephone.html', 'application installable'],
      ['Rappels et contact', 'rappels-et-contact.html', 'e-mails avant une date, formulaire']
    ]],
    ['Pour le bureau', [
      ['Cotisations', 'cotisations.html', 'qui est à jour', 3],
      ['Membres', 'membres.html', 'arrivées, validations', 4],
      ['Espaces', 'espaces.html', 'comités, projets', 5],
      ['Votre IA', 'ia-mcp.html', 'avec vos droits']
    ]]
  ];
  var U = [
    ['Votre association', [
      ['Un club de randonnée', 'cas-randonnee.html', 'sans course au clic', 1],
      ['Un club de sport', 'cas-anne.html', 'saisons, types de membres', 2],
      ['Une association citoyenne', 'cas-citoyenne.html', "de l'idée à l'action", 3],
      ['Une troupe de théâtre', 'cas-theatre.html', 'un spectacle payant'],
      ['Une amicale', 'cas-amicale.html', 'un site simple, à jour']
    ]],
    ['Le bureau', [
      ['Le président', 'cas-president.html', 'la météo des sujets', 4],
      ['Le trésorier', 'cas-tresorier.html', 'relance en un geste', 5],
      ['La secrétaire', 'cas-secretaire.html', "l'AG, les comptes rendus", 6]
    ]],
    ['Les membres', [
      ['Monique, 74 ans', 'cas-monique.html', 'un simple lien'],
      ['Léa, 26 ans', 'cas-lea.html', 'tout au téléphone'],
      ['Hugo, 31 ans', 'cas-hugo.html', "l'agenda en deux gestes"],
      ['Un nouveau bénévole', 'cas-nouveau-benevole.html', 'reprend un projet']
    ]]
  ];
  var here = location.pathname.split('/').pop() || 'index.html';
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text) e.textContent = text;
    return e;
  }
  function link(it) {
    var a = el('a', '', it[0]);
    a.href = it[1];
    if (it[1] === here) a.setAttribute('aria-current', 'page');
    a.appendChild(el('small', '', it[2]));
    return a;
  }
  function col(kind, label, groups) {
    var c = el('nav', 'col ' + kind);
    c.setAttribute('aria-label', label);
    c.appendChild(el('div', 'lbl', label));
    var tiles = [];
    groups.forEach(function (g) { g[1].forEach(function (it) { if (it[3]) tiles[it[3]] = it; }); });
    tiles.forEach(function (it) { c.appendChild(link(it)); });
    return c;
  }
  function links(cls, label, list) {
    var n = el('nav', cls);
    n.setAttribute('aria-label', label);
    list.forEach(function (l) { var a = el('a', '', l[0]); a.href = l[1]; if (l[1] === here) a.setAttribute('aria-current', 'page'); n.appendChild(a); });
    return n;
  }
  function map() {
    var m = el('div', 'map');
    var f = col('f', 'Les fonctions', F), u = col('u', 'Pour qui', U);
    m.appendChild(f);
    var hub = el('div', 'hub'), srv = el('div', 'srv');
    srv.appendChild(el('b', '', 'Votre hébergeur'));
    srv.appendChild(el('span', '', 'vos données y restent'));
    var chips = el('div', 'chips');
    ['Mutualisé', 'ou votre serveur'].forEach(function (n) { chips.appendChild(el('i', '', n)); });
    srv.appendChild(chips);
    hub.appendChild(srv);
    m.appendChild(hub);
    m.appendChild(u);
    m.appendChild(links('foot', 'Pour commencer', [['Installer', 'installer.html'], ['Questions', 'questions.html'], ['Sécurité', 'securite.html']]));
    // on a phone the cases come first: the reading order follows
    var narrow = matchMedia('(max-width:820px)');
    var order = function () { m.insertBefore(narrow.matches ? u : f, m.firstChild); m.insertBefore(narrow.matches ? f : u, narrow.matches ? hub : hub.nextSibling); };
    order();
    if (narrow.addEventListener) narrow.addEventListener('change', order);
    return m;
  }
  function band(kind, label, groups) {
    var n = el('nav', 'band ' + kind);
    n.setAttribute('aria-label', label);
    n.appendChild(el('div', 'lbl', label));
    groups.forEach(function (g) {
      var d = el('div', 'grp');
      d.appendChild(el('h3', '', g[0]));
      g[1].forEach(function (it) { d.appendChild(link(it)); });
      n.appendChild(d);
    });
    return n;
  }
  document.querySelectorAll('[data-map]').forEach(function (h) { h.textContent = ''; h.appendChild(map()); });

  /* the menu: every page, by group */
  var top = document.querySelector('.top');
  if (!top || !window.HTMLDialogElement) return;
  var dlg = el('dialog', 'mapdlg');
  dlg.setAttribute('aria-label', 'Tout le site');
  var bar = el('div', 'bar');
  bar.appendChild(el('b', '', 'Tout le site'));
  var x = el('button', 'x', '×');
  x.type = 'button';
  x.setAttribute('aria-label', 'Fermer');
  x.onclick = function () { dlg.close(); };
  bar.appendChild(x);
  dlg.appendChild(bar);
  var bands = el('div', 'bands');
  // same order for the eye and the keyboard: the cases first
  bands.appendChild(band('u', 'Pour qui', U));
  bands.appendChild(band('f', 'Les fonctions', F));
  dlg.appendChild(bands);
  dlg.appendChild(links('maprow', 'Autres pages', [['Installer', 'installer.html'], ['Prix', 'questions.html#cout'], ['Questions', 'questions.html'], ['Sécurité', 'securite.html'], ['Accueil', 'index.html'], ['GitHub', 'https://github.com/tuxo83/boussole-asso']]));
  dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.closest('a')) dlg.close(); });
  document.body.appendChild(dlg);
  var b = el('button', 'menu', '☰ Menu');
  b.type = 'button';
  b.setAttribute('aria-haspopup', 'dialog');
  b.onclick = function () { dlg.showModal(); };
  top.insertBefore(b, top.querySelector('nav'));
  /* « Tout le site » under the home map: without script it leads to the remaining pages, written below it */
  document.querySelectorAll('[data-tout]').forEach(function (a) {
    var rest = document.getElementById('tout');
    if (rest) rest.hidden = true;
    var open = el('button', '', a.textContent);
    open.type = 'button';
    open.setAttribute('aria-haspopup', 'dialog');
    open.onclick = function () { dlg.showModal(); };
    a.replaceWith(open);
  });
})();

/* THE CHANGING WORDS OF THE HOME PAGE ([data-rotate], same as Clavarium's site): one example at a time, every 2.2 s,
   on their own line, stacked in one grid cell so the line keeps the height of the longest one (nothing jumps).
   They stop while the pointer or the focus is on them; a small button, shown on hover or focus, pauses them for good;
   on a phone a tap on the words does it. Nothing moves for people who ask for less motion. Without script, the last one stays. */
document.querySelectorAll('[data-rotate]').forEach(function (box) {
  var words = box.children, last = words.length - 1, at = last, timer = null, held = false, stopped = false;
  var show = function (i) { words[at].classList.remove('on'); at = i; words[at].classList.add('on'); };
  if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var line = box.parentNode;
  var pause = document.createElement('button');
  pause.type = 'button'; pause.className = 'rot-pause'; pause.setAttribute('aria-pressed', 'false');
  pause.setAttribute('aria-label', 'Mettre en pause les mots qui changent'); pause.title = 'Pause';
  pause.textContent = '\u275a\u275a';
  (line.querySelector('.suite') || line).appendChild(pause);  // inline, at the end of the last line: no extra line
  var tick = function () { if (!held && !stopped) show(at === last ? 0 : at + 1); };
  var toggle = function () {
    stopped = !stopped;
    pause.setAttribute('aria-pressed', String(stopped));
    pause.setAttribute('aria-label', stopped ? 'Relancer les mots qui changent' : 'Mettre en pause les mots qui changent');
    pause.title = stopped ? 'Lecture' : 'Pause';
    pause.textContent = stopped ? '\u25b6' : '\u275a\u275a';
    line.classList.toggle('rot-stopped', stopped);
  };
  pause.addEventListener('click', toggle);
  box.addEventListener('click', toggle);
  if (!window.matchMedia || matchMedia('(hover: hover)').matches) {
    line.addEventListener('mouseenter', function () { held = true; });
    line.addEventListener('mouseleave', function () { held = false; });
  }
  line.addEventListener('focusin', function () { held = true; });
  line.addEventListener('focusout', function () { held = false; });
  show(0);
  timer = setInterval(tick, 2200);
});

/* THE EXPLAINER VIDEO: a big « Lecture » button until it plays; paused or ended, the button comes back.
   Without script the video keeps its own controls (they are added back here only once it plays). */
document.querySelectorAll('.play').forEach(function (box) {
  var v = box.querySelector('video'), b = box.querySelector('.playbtn');
  if (!v || !b) return;
  v.controls = false;
  b.addEventListener('click', function () { box.classList.add('on'); v.controls = true; v.play(); });
  v.addEventListener('play', function () { box.classList.add('on'); });
  v.addEventListener('pause', function () { box.classList.remove('on'); });
});

/* A link to one question (questions.html#cout) opens its answer */
(function () {
  var open = function () {
    var d = location.hash && document.getElementById(location.hash.slice(1));
    if (d && d.tagName === 'DETAILS') d.open = true;
  };
  open();
  window.addEventListener('hashchange', open);
})();
