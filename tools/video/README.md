# La vidéo de l'accueil

La vidéo de présentation du site (`docs/video/explainer-fr.mp4`) n'est jamais montée à la main : elle se refait en quelques commandes, comme celles de Clavarium.

| Fichier | Rôle |
|---|---|
| `explainer.mjs` | Ce qui est dit, phrase par phrase, et ce que montre la diapositive à ce moment-là |
| `deck.html` | Les diapositives, aux couleurs du site, avec les captures de la démo (`docs/captures`) |
| `make.mjs` | La voix (Pocket TTS), le tournage (Playwright), le montage (ffmpeg) |
| `pick.py` | Pour chaque phrase, la prise la mieux comprise par une transcription automatique (Whisper) |

## Comment elle a été faite

1. **Le texte.** Une idée par phrase, des phrases courtes, et seulement ce que Boussole fait aujourd'hui. Le texte est relu par le [panel](../../personas/README.md) : Claire (textes), Monique (compréhension), Bernard (ton), Paul (simplicité), Anne (universalité), Hélène (droit), Sophie (données), le public du site, et Mathilde (voix et son).
2. **La voix.** Plusieurs prises par phrase, puis on garde celle qu'une transcription comprend le mieux. Une phrase mal comprise dans toutes ses prises est réécrite, pas forcée.
3. **L'image.** Les diapositives sont vérifiées par Élise et Inès sur une planche de captures, avant le tournage.
4. **Le contrôle.** Une image par phrase, pour voir que la diapositive suit bien la voix.

## La refaire

    pip install pocket-tts faster-whisper          # la voix et la transcription (Python)
    npm install playwright-core                    # ailleurs que dans le dépôt
    pocket-tts serve --host 127.0.0.1 --port 8765 --language french_24l
    node tools/video/make.mjs --takes 3            # 3 prises par phrase
    # arrêter Pocket TTS (sur une petite machine, la voix et le navigateur ne tiennent pas ensemble)
    python tools/video/pick.py                     # garde la meilleure prise ; un score bas = une phrase à réécrire
    PLAYWRIGHT=/chemin/vers/playwright-core/index.mjs CHROMIUM=/chemin/vers/chrome node tools/video/make.mjs

En sortie, dans `docs/video` : `explainer-fr.mp4` (1920x1080, sous-titres français intégrés), `explainer-fr.vtt` (pour la page) et `explainer-fr-poster.png`.

Il faut ffmpeg avec libx264. La voix est Pocket TTS de Kyutai (MIT), voix « Estelle » (jeu de données CML-TTS, CC BY 4.0).
