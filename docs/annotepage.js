/* annotepage (https://annotepage.com): notes left on these pages by the webmaster, read by an assistant.
   Off for every visitor. In the browser console of a reviewer:
       annotepage.on()    on, in this browser, on every page of this site
       annotepage.off()   off again
   Open mode on the shared server: the key below is public on purpose (whoever has it reads and writes the notes).
   Client pinned to one release and its digest. */
(function () {
    'use strict';
    var FLAG = 'annotepage/on';
    var TAG = {
        src: 'https://cdn.jsdelivr.net/npm/annotepage-client@2.33.0/dist/annotepage.js',
        integrity: 'sha384-z7+ADpaUbIFjt8C2aZYeCJOAHwvqL/yRodW7VCoOly5BcFphOUygRPgqfBz1yTAY',
        crossorigin: 'anonymous',
        'data-server': 'https://api.annotepage.com/api.php',
        'data-key': 'bZ5RpCjYYh3oplIm95usca7Yf_P_OxwxFh7kj640a0I'
    };
    function load() {
        if (document.querySelector('script[data-annotepage-on]')) return;
        var s = document.createElement('script');
        Object.keys(TAG).forEach(function (k) { s.setAttribute(k, TAG[k]); });
        s.setAttribute('data-annotepage-on', '');
        document.body.appendChild(s);
    }
    window.annotepage = {
        on: function () {
            try { localStorage.setItem(FLAG, '1'); } catch (e) { /* private mode: this page only */ }
            load();
            return 'annotepage est actif dans ce navigateur, sur tout le site. annotepage.off() pour l\'arrêter.';
        },
        off: function () {
            try { localStorage.removeItem(FLAG); } catch (e) { /* nothing was kept */ }
            location.reload();
            return 'annotepage est arrêté dans ce navigateur.';
        }
    };
    var wanted = false;
    try { wanted = localStorage.getItem(FLAG) === '1'; } catch (e) { /* unreadable: stays off */ }
    if (wanted) load();
}());
