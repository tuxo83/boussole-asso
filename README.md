# Boussole

Le site d'une association, et sa gestion. Un logiciel gratuit, chez l'hébergeur qu'elle a déjà.

- **Le site public** : pages, actualités, agenda, adhésion, contact.
- **L'espace membres** : s'inscrire aux sorties (vœux, liste d'attente), sa cotisation, son compte.
- **Les espaces de travail** : comités, commissions, projets, événements ; une météo, des dates clés, des fichiers, des rappels par e-mail.
- **Les IA, par MCP** : une clé personnelle, jamais plus de droits que son propriétaire.

PHP et MySQL ou MariaDB, sans framework ni dépendance. Le site du projet : [docs/index.html](docs/index.html). Rien en dur : nom, couleurs, logo, textes et structure se règlent dans le site.

## Installer

| Façon | Pour qui |
|---|---|
| `installer-boussole.php` (dernière version publiée) : le déposer chez l'hébergeur, l'ouvrir | une association sans technicien |
| `./deploiement-ftp.sh` (FTPS) | à l'aise avec un terminal |
| Une copie du dépôt (fork) et ses secrets FTP : GitHub déploie à chaque mise à jour | qui suit les nouvelles versions |
| Un serveur simple-web-server : `install.sh` est lancé tout seul | un serveur à soi |

Mises à jour : *Administration › Mises à jour*, un bouton « Mettre à jour » ou l'installation automatique ; canal stable (versions publiées, empreinte vérifiée), pré-version ou développement.

L'assistant d'installation demande ensuite la base, le nom de l'association et le premier administrateur.
Le détail : [docs/installation.md](docs/installation.md).

## Les tests

    php tests/unit-migrations.php                          # tests unitaires (aussi unit-blocs, unit-webauthn, unit-mises-a-jour)
    bash tests/e2e-installateur.sh BASE UTILISATEUR MDP DOSSIER   # de bout en bout (aussi e2e-etapeN.sh, e2e-mises-a-jour.sh)
    bash tests/sur-mysql.sh PORT BASE UTILISATEUR MDP DOSSIER     # tout, sur MySQL comme en production

La CI (`.github/workflows/validation.yml`) passe tout sur PHP 8.1 et 8.5, MariaDB 11, MySQL 8.0 et 8.4.

## Contribuer

Lire d'abord [docs/regles.md](docs/regles.md). Puis :

    git config core.hooksPath .githooks

Chaque changement passe par branche → dev → preprod → main. Ce qui se voit est relu par le [panel de personas](personas/README.md).

## Licence

MIT. Voir `LICENSE`.
