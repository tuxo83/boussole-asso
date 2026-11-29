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
