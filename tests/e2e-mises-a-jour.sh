#!/bin/bash
# Updates end to end: a site installed from a package updates itself from a local copy of the GitHub releases
# (button, hash, backup, migrations, automatic mode, e-mails, dev channel)
# Usage : tests/e2e-mises-a-jour.sh <base> <utilisateur sql> <mot de passe sql> <dossier de travail>
set -u
T=$4
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
rm -rf "${T:?}"; mkdir -p "$T/pub/releases" "$T/pub/commits" "$T/pub/archive" "$T/site"
PUB="$T/pub"
# Working copy of the code: each version is built from it
rsync -a --exclude .git --exclude /dist --exclude /app/config/config.php "$ROOT/" "$T/src/"
publier() { # publier <version> : package and hash as the Version workflow makes them, then « latest »
    "$T/src/outils/paquet.sh" "$1" "http://127.0.0.1:8094/releases/download/$1" "$PUB/releases/download/$1" > /dev/null
    printf '{"tag_name":"%s"}' "$1" > "$PUB/releases/latest"
}
echo ancien > "$T/src/app/core/ancien.txt"
publier v9.9.8
( cd "$T/site" && unzip -q "$PUB/releases/download/v9.9.8/boussole-v9.9.8.zip" )
rm "$T/src/app/core/ancien.txt"
echo 'CREATE TABLE test_maj (id INT PRIMARY KEY) ENGINE=InnoDB;' > "$T/src/app/migrations/999_test_maj.sql"
publier v9.9.9

php -S 127.0.0.1:8094 -t "$PUB" > "$T/pub.log" 2>&1 &
PUBPID=$!
export APP="$T/site" CONFIG_EXTRA=", 'maj_source' => ['api' => 'http://127.0.0.1:8094', 'site' => 'http://127.0.0.1:8094']"
# shellcheck source=/dev/null
source "$ROOT/tests/commun.sh" "$1" "$2" "$3" "$T/http"
trap 'kill $SERVER $PUBPID; rm -f "$APP/config/config.php"' EXIT
install_admin >/dev/null
echo photo > "$T/site/uploads/photo.jpg"
page() { c "$U/admin/mises-a-jour" >/dev/null; }
installer() { post "$U/admin/mises-a-jour" "$U/admin/mises-a-jour" -d action=installer >/dev/null; page; }
version() { cat "$T/site/core/version-publiee.txt"; }

as anonyme
check "page réservée (sans connexion : vers la connexion)" "$(c "$U/admin/mises-a-jour")" "303 *connexion*"
as admin
check "sans jeton CSRF : refusé" "$(c -d action=installer "$U/admin/mises-a-jour")" "400 "
page
check "page : version installée, nouvelle version, bouton" "$(grep -c 'v9.9.8' "$B") $(grep -c 'v9.9.9' "$B") $(grep -c '>Mettre à jour<' "$B")" "[1-9] [1-9] 1"
c "$U/compte/parametres" >/dev/null
check "tuile de l'administration : version disponible" "$(grep -c 'v9.9.9 disponible' "$B")" "1"

cp "$PUB/releases/download/v9.9.9/boussole-v9.9.9.zip.sha256" "$T/sha"
printf '%064d  boussole-v9.9.9.zip\n' 0 > "$PUB/releases/download/v9.9.9/boussole-v9.9.9.zip.sha256"
installer
check "empreinte différente : refusée, rien touché" "$(grep -c 'empreinte différente' "$B") $(version) $(cat "$T/site/core/ancien.txt")" "[1-9] v9.9.8 ancien"
cp "$T/sha" "$PUB/releases/download/v9.9.9/boussole-v9.9.9.zip.sha256"

installer
check "installée : message, version" "$(grep -c 'v9.9.9 installée' "$B") $(version)" "[1-9] v9.9.9"
check "fichier retiré de la version : parti" "$([ -f "$T/site/core/ancien.txt" ] && echo encore || echo parti)" "parti"
check "configuration et images intactes" "$(grep -c test-secret "$T/site/config/config.php") $(cat "$T/site/uploads/photo.jpg")" "1 photo"
check "ancien code sauvegardé" "$(cat "$T"/site/stockage/mises-a-jour/sauvegarde-*/core/ancien.txt)" "ancien"
check "migrations appliquées" "$(sql "SHOW TABLES LIKE 'test_maj'")" "test_maj"
check "journal" "$(sql "SELECT COUNT(*) FROM journal WHERE action LIKE 'Boussole v9.9.9 installée%'")" "1"
check "à jour : plus de bouton" "$(grep -c 'Boussole est à jour' "$B") $(grep -c '>Mettre à jour<' "$B")" "1 0"
check "plus rien à installer" "$(post "$U/admin/mises-a-jour" "$U/admin/mises-a-jour" -d action=installer >/dev/null; page; grep -c 'Aucune nouvelle version' "$B")" "1"

# Automatic mode: the scheduled tasks install the new version and say so by e-mail
post "$U/admin/mises-a-jour" "$U/admin/mises-a-jour" -d 'action=reglages&maj_mode=auto&maj_canal=main' >/dev/null
echo nouveau > "$T/src/app/core/nouveau.txt"
publier v9.9.10
sql "UPDATE parametre SET valeur = '0' WHERE cle = 'maj_verifiee_le'"
php "$T/site/bin/cli.php" cron > "$T/cron.log" 2>&1
check "automatique : installée par les tâches" "$(version) $(cat "$T/site/core/nouveau.txt") $(grep -c '1 mise(s) à jour de Boussole' "$T/cron.log")" "v9.9.10 nouveau 1"
check "automatique : e-mail aux administrateurs" "$(grep -c 'Subject: Boussole mise à jour' "$MAIL")" "1"

# Manual mode: one e-mail per new version, nothing installed
post "$U/admin/mises-a-jour" "$U/admin/mises-a-jour" -d 'action=reglages&maj_mode=manuel&maj_canal=main' >/dev/null
publier v9.9.11
sql "UPDATE parametre SET valeur = '0' WHERE cle = 'maj_verifiee_le'"
php "$T/site/bin/cli.php" cron > /dev/null 2>&1
sql "UPDATE parametre SET valeur = '0' WHERE cle = 'maj_verifiee_le'"
php "$T/site/bin/cli.php" cron > /dev/null 2>&1
check "manuel : rien installé, un seul e-mail" "$(version) $(grep -c 'Subject: Nouvelle version de Boussole' "$MAIL")" "v9.9.10 1"

# Dev channel: the archive of the branch (GitHub layout: <dépôt>-<commit>/app/)
SHA=$(printf 'a%.0s' {1..40})
printf '{"sha":"%s"}' "$SHA" > "$PUB/commits/dev"
mkdir -p "$T/arch/boussole-asso-$SHA" && cp -r "$T/src/app" "$T/arch/boussole-asso-$SHA/" && echo dev > "$T/arch/boussole-asso-$SHA/app/core/dev.txt"
( cd "$T/arch" && zip -q -r "$PUB/archive/$SHA.zip" "boussole-asso-$SHA" )
post "$U/admin/mises-a-jour" "$U/admin/mises-a-jour" -d 'action=reglages&maj_mode=auto&maj_canal=dev' >/dev/null
page
check "canal dev : commit proposé, avec le bouton" "$(grep -c 'dev (commit aaaaaaa)' "$B") $(grep -c '>Mettre à jour<' "$B")" "[1-9] 1"
php "$T/site/bin/cli.php" cron > /dev/null 2>&1
check "changer de canal n'est jamais automatique" "$(version)" "v9.9.10"
installer
check "canal dev : installé" "$(version) $(cat "$T/site/core/dev.txt") $(grep -c test-secret "$T/site/config/config.php")" "dev-$SHA dev 1"
check "deux sauvegardes gardées" "$(find "$T/site/stockage/mises-a-jour" -maxdepth 1 -name 'sauvegarde-*' | wc -l)" "2"
check "site en ligne" "$(c "$U/")" "200 "

bilan
