# Les captures du site, faites par le code

Les captures du site du projet et des diapositives (`docs/captures/demo-*.png`) ne sont jamais faites à la main : elles viennent d'une **association de démonstration inventée** (« Les Amis du Phare », lieux inventés, adresses en example.org), installée et remplie par un script, puis photographiée par un navigateur. On les refait dès que l'interface change.

| Fichier | Rôle |
|---|---|
| `demo.sh` | Installe un Boussole neuf, le remplit par sa propre API MCP (membres, cotisations, espaces, sorties, pages en blocs) et le laisse servi sur 127.0.0.1:8097 |
| `captures.mjs` | Les captures, ordinateur et téléphone, en français (y compris les boutons du navigateur) |

## Les refaire

Sur une machine jetable ou un conteneur (le script crée et efface la base qu'on lui donne), avec PHP 8.1+ et MariaDB ou MySQL :

    tools/site/demo.sh demo demo demo /tmp/demo        # base, utilisateur, mot de passe, dossier de travail

Puis, là où il y a un navigateur :

    N=2 PLAYWRIGHT=/chemin/vers/playwright-core/index.mjs CHROMIUM=/chemin/vers/chrome \
        node tools/site/captures.mjs http://127.0.0.1:8097 /tmp/demo/cookies-admin

`N` numérote la série : une capture déjà publiée n'est jamais réécrite, la nouvelle a un nouveau nom.

Rien de réel ici : ni nom de personne, ni lieu, ni association existante.
