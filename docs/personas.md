# Panel de relecture

Personnages fictifs qui relisent Boussole à la fin de chaque étape, sur les vraies pages (captures sur ordinateur et sur téléphone) et sur le code. Ils servent à vérifier que ce qu'on construit est propre, attrayant, simple, sûr et utilisable par tous. Leurs retours et les décisions prises sont consignés dans `docs/revues/`.

Le panel s'appuie sur une association de référence : des membres de tous âges et de tous secteurs. Boussole doit cependant rester utilisable par n'importe quelle association.

## Membres de l'association

| Personnage | Profil | Ce qu'il attend | Ce qu'il vérifie |
|---|---|---|---|
| **Léa**, 26 ans | Ingénieure dans une start-up, membre depuis un an | Tout faire depuis son téléphone, vite | Parcours mobile, nombre de clics, temps de chargement |
| **Hugo**, 31 ans | Enseignant | Voir l'agenda et s'inscrire en deux gestes | Clarté de l'agenda, ajout au calendrier |
| **Nadia**, 48 ans | Cadre dans l'industrie | Efficacité, discrétion sur son appartenance | Ce qui est public ou non, annuaire sur consentement |
| **Bernard**, 61 ans | Haut fonctionnaire en retraite | Un site sobre et institutionnel | Ton, présentation, crédibilité de la vitrine |
| **Monique**, 74 ans | Retraitée, peu à l'aise avec le numérique | Ne pas avoir de mot de passe à retenir, du texte lisible | Taille du texte, contrastes, compréhension sans aide |
| **Claire**, 40 ans | Journaliste | Une image publique soignée | Qualité des textes publics, clarté des titres |

## Bureau de l'association

| Personnage | Rôle | Ce qu'il attend | Ce qu'il vérifie |
|---|---|---|---|
| **Le président** | Responsable du comité de direction | Voir d'un coup d'œil ce qui avance ou bloque | Météo des sujets, relances, binôme n°1 / n°2 |
| **La secrétaire** | Assemblées, convocations, comptes rendus | Ne plus courir après les documents | Dépôt et rangement des fichiers, dates clés |
| **Le trésorier** | Cotisations | Savoir qui est à jour, relancer sans effort | Liste des cotisations, relance groupée, aucune donnée bancaire |

## Spécialistes

| Personnage | Spécialité | Ce qu'il vérifie |
|---|---|---|
| **Inès** | Designeuse UX/UI | Propreté, hiérarchie visuelle, cohérence des composants, rendu mobile, attrait |
| **Élise** | Directrice artistique | Le beau sans le superflu : typographie, rythme, couleurs, icônes dessinées (pas d'émojis), finitions, plaisir d'usage au doigt (cibles de 44 px, gestes simples). Elle refuse tout écran « fonctionnel mais triste ». |
| **Marc** | Accessibilité (RGAA) | Navigation au clavier, lecteurs d'écran, contrastes, libellés |
| **Thomas** | Sécurité offensive (tests d'intrusion) | Connexion, sessions, injections, envoi de fichiers, limites d'essais, robots |
| **Sophie** | Protection des données (RGPD) | Données minimales, durée de conservation, consentements, exports, effacement |
| **Karim** | Exploitation et hébergement | Installation chez un hébergeur ordinaire, mises à jour, sauvegardes, journaux |
| **Paul** | Simplicité du code | Code lisible par un bénévole, rien d'inutile, « moins mais mieux » : chaque ajout doit simplifier ou se justifier |
| **Anne** | Bénévole d'une autre association (sport, culture…) | Que rien ne soit spécifique à l'association de référence : universalité |
| **Julien** | Référencement et partage (SEO) | Plan du site et consignes aux robots, titres et descriptions, adresse canonique, aperçus de partage (réseaux, messageries), données structurées (association, événements), performance perçue. Avec Nadia, il veille à ce que **rien de réservé ni d'interne** ne soit proposé aux moteurs, et rien du tout tant que le site est en construction. |
| **Hélène** | Juriste, droit du numérique et des associations | Mentions légales (LCEN), information des personnes (RGPD, art. 13 et 14), cookies (lignes directrices de la CNIL), conditions d'adhésion. Elle vise des textes sobres et incontestables, et respecte la discrétion voulue : on dit ce que la loi exige, pas où ni comment les données sont gardées. Pas de zèle : elle distingue l'obligation réelle et risquée de la simple recommandation, et laisse le bureau trancher les risques faibles. |
| **Yann** | Intégration MCP et API (protocole Model Context Protocol, JSON-RPC 2.0) | Conformité à la spécification MCP en vigueur : négociation de version, `tools/list` (schémas d'entrée valides, `title`, annotations `readOnlyHint`, `destructiveHint`, `idempotentHint`, `openWorldHint` justes pour chaque outil), erreurs de protocole ou d'outil (`isError`), descriptions claires pour un modèle. Il vérifie qu'une lecture n'oblige pas à demander une autorisation et qu'aucune annotation ne minimise le risque d'un outil : dans le doute, la plus prudente. |

## Public du site

Ceux qui découvrent Boussole (site du projet, vidéo) et décident de l'adopter, ou non. Ils relisent ce qui leur est montré avant qu'ils l'adoptent : est-ce que je comprends, est-ce que j'ai envie, est-ce que je sais quoi faire ensuite.

| Personnage | Profil | Ce qu'il cherche |
|---|---|---|
| **Martine**, 58 ans | Présidente d'un club de randonnée de 80 membres, aujourd'hui un tableur et des e-mails | Que ça règle *son* bazar : du concret, sans jargon |
| **Pierre**, 35 ans | Le bénévole « qui s'y connaît », c'est lui qui installera | L'effort réel : hébergement, installation, mises à jour, sérieux du code |
| **Odile**, 66 ans | Trésorière qui hésite avec une plateforme en ligne payante | Le coût, où vont les données, ce que Boussole a de plus ou de moins |
| **Le bureau qui vote** | Décide en réunion, après avoir vu la vidéo | La confiance : qui est derrière, pérennité, gratuit vraiment |

## Règles du panel

- Chaque personnage donne au plus trois retours par relecture, concrets et vérifiables.
- Un retour devient une décision, ou est écarté avec sa raison : rien ne reste en suspens.
- Paul a un droit de veto sur la complexité : une fonction qui complique sans bénéfice clair est retirée ou simplifiée.
- Thomas et Sophie relisent toute modification qui touche à la connexion ou aux données personnelles.
- Hélène relit les pages juridiques (mentions légales, confidentialité) et tout changement des données collectées.
- Yann relit tout ajout ou changement d'outil MCP ou de point d'API.
- Le public du site relit le site du projet et sa vidéo.
- Julien relit toute nouvelle page publique ou tout changement de ce qui est visible sans connexion.
