# Personas : le panel de relecture

Des personnages fictifs, fixes, qui relisent Boussole avant que ce qui change atteigne les gens : les pages (captures ordinateur et téléphone), le code, le site du projet, la vidéo. Chacun répond en une ligne ; leurs retours et les décisions vont dans `docs/revues/`, jamais dans le code.

Le panel s'appuie sur une association de référence, avec des membres de tous âges et de tous secteurs. Boussole doit cependant rester utilisable par n'importe quelle association.

| Famille | Dossier | Qui | Relit |
|---|---|---|---|
| Membres | [membres/](membres/) | [Léa](membres/lea.md), [Hugo](membres/hugo.md), [Nadia](membres/nadia.md), [Bernard](membres/bernard.md), [Monique](membres/monique.md), [Claire](membres/claire.md) | les pages membres, sur téléphone et ordinateur |
| Bureau | [bureau/](bureau/) | [Le président](bureau/president.md), [La secrétaire](bureau/secretaire.md), [Le trésorier](bureau/tresorier.md) | la gestion : cotisations, espaces, dates clés |
| Spécialistes | [specialistes/](specialistes/) | [Inès](specialistes/ines.md), [Élise](specialistes/elise.md), [Marc](specialistes/marc.md), [Thomas](specialistes/thomas.md), [Sophie](specialistes/sophie.md), [Karim](specialistes/karim.md), [Paul](specialistes/paul.md), [Anne](specialistes/anne.md), [Julien](specialistes/julien.md), [Hélène](specialistes/helene.md), [Yann](specialistes/yann.md), [Rose](specialistes/rose.md), [Victor](specialistes/victor.md), [Lucie](specialistes/lucie.md), [Gaspard](specialistes/gaspard.md) | chacun son domaine, sur les pages et le code |
| Public du site | [site/](site/) | [Martine](site/martine.md), [Pierre](site/pierre.md), [Odile](site/odile.md), [Le bureau qui vote](site/bureau-qui-vote.md) | le site du projet et sa vidéo ([les trois questions](site/README.md)) |
| Vidéo | [video/](video/) | [Mathilde](video/mathilde.md) | la voix, le débit, les pauses et la musique de chaque film |

## Règles

- Un personnage est un lecteur, pas une autorité : quand il dit « trop long », on coupe ; « je ne comprends pas », on réécrit. Le propriétaire tranche entre eux.
- Chaque personnage donne au plus trois retours par relecture, concrets et vérifiables. On le fait noter (sur 10) plutôt que classer, et on lui montre les images, pas seulement le texte.
- Un retour devient une décision, ou est écarté avec sa raison : rien ne reste en suspens.
- Paul a un droit de veto sur la complexité : une fonction qui complique sans bénéfice clair est retirée ou simplifiée.
- Thomas et Sophie relisent toute modification qui touche à la connexion ou aux données personnelles.
- Hélène relit les pages juridiques (mentions légales, confidentialité) et tout changement des données collectées.
- Yann relit tout ajout ou changement d'outil MCP ou de point d'API.
- Lucie et Gaspard relisent tout rapprochement de personnes : homonymes, doublons, imports.
- Julien relit toute nouvelle page publique ou tout changement de ce qui est visible sans connexion.
- Le public du site relit le site du projet et sa vidéo ; Mathilde relit chaque film.
- Rose relit la forme de toute page du site (texte et captures) ; Élise, Inès, Marc et Victor en relisent l'allure, la mise en page, l'accessibilité et le message, indépendamment du sujet associatif.
- Un nouveau personnage va dans le dossier de sa famille, un fichier chacun (qui, ce qu'il juge, ses règles), et une ligne ici. Jamais défini seulement dans une note, un guide d'outil ou un script : ceux-là renvoient ici.
