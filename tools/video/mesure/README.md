# Mesurer la voix de la vidéo

Des outils pour juger une voix de synthèse avec des chiffres, en plus de l'oreille. Ils ont servi à chercher l'origine du « côté métallique » de la voix de la vidéo (novembre 2026). Ils sont réutilisables pour tout projet qui fabrique une voix.

**L'oreille reste le juge.** Les chiffres guident les essais et évitent de se tromper de piste. Ils ne remplacent pas l'écoute.

## Les outils

| Fichier | Ce qu'il mesure | Lecture |
|---|---|---|
| NISQA ([github.com/gabrielmittag/NISQA](https://github.com/gabrielmittag/NISQA)) | Note de qualité sur 5, comme des auditeurs humains, et 4 défauts : bruit, **discontinuité** (coupures), **coloration** (timbre), volume | Plus haut = mieux. Le meilleur outil trouvé |
| `comprise.py` | Part du texte comprise par une transcription automatique (Whisper), et sa confiance | Plus haut = mieux ; la confiance mesure la netteté |
| `traine.py` | La traîne après les mots (écho de la pièce), en dB sous la voix | Plus bas = plus sec |
| `defauts.py` | Saturations, petits sauts brusques, et s'ils tombent sur la cadence du codec (80 ms) | 0 saturation attendu |
| `codec_aller_retour.py` | Fait passer un **enregistrement humain** dans le codec audio du modèle (Mimi), sans synthèse | Isole le défaut dû au codec |
| `reglages.py` | Génère le même passage avec chaque réglage du modèle (modèle, passes, température, bornage du bruit), N fois | À noter ensuite avec NISQA |
| `wpe.py` | Enlève la réverbération d'un enregistrement (méthode classique WPE) | Doux, ne crée pas de coupure |

Spectres : `ffmpeg -i voix.wav -lavfi "showspectrumpic=s=900x360:legend=1:scale=log:color=intensity:stop=8000" spectre.png`. Ils montrent les fréquences, pas ce que l'oreille ressent. Ils servent à voir une pièce qui résonne (silences colorés) ou des raies fixes.

## La méthode

1. **Un repère humain.** Mesurer d'abord une vraie voix de studio et l'enregistrement d'origine de la voix clonée. Une note n'a de sens que comparée.
2. **Changer une seule chose à la fois**, sur le même passage.
3. **Plusieurs prises par réglage.** La synthèse est tirée au hasard ; une seule prise trompe (de 2,7 à 4,0 pour un même réglage).
4. **Isoler la chaîne.** L'enregistrement d'origine, puis le codec seul (`codec_aller_retour.py`), puis la synthèse, puis le montage (encodage AAC). On voit où le défaut entre.
5. **Faire écouter** les 2 ou 3 meilleurs, avec un repère. L'écoute tranche.

## Ce qu'on a appris (Pocket TTS, voix française clonée)

- **Le codec Mimi abîme à lui seul une voix humaine** (3,9 → 2,8 sur 5). Toute voix de ce modèle passe par lui : aucun réglage n'enlève complètement le côté métallique.
- **Pocket TTS recopie la pièce** de l'extrait cloné. Nettoyer l'extrait avant de cloner (DeepFilterNet) raccourcit l'écho sans changer la voix.
- **Un 2e nettoyage sur la voix finale crée des coupures** (discontinuité 4,1 → 2,4) : à éviter.
- **La température compte** : Kyutai recommande 0,3. Le modèle français léger, 4 passes, 0,3, est le plus régulier (4,0 sur 3 prises).
- **Un autre moteur** (Piper, Kokoro) enlève le métallique mais la voix est jugée plus robotique : à l'oreille, une voix de qualité avec un léger métallique a été préférée.
- **DNSMOS** (Microsoft) ne distingue pas ces voix entre elles : écarté.
- **Une commande ne prend pas plus de 128 ko par argument** : pour envoyer un fichier par l'API, le garder petit ou passer par un fichier.

## Installer

Dans l'environnement Python de Pocket TTS : `pip install faster-whisper librosa pandas scipy nara_wpe`, puis cloner NISQA et lancer :

    python run_predict.py --mode predict_dir --pretrained_model weights/nisqa.tar --data_dir <dossier de wav> --num_workers 0 --bs 4 --output_dir <sortie>

DeepFilterNet existe en programme autonome (`deep-filter`, publié sur le GitHub du projet). Tout tourne sur le processeur ; pas de service extérieur.
