<?php
// Updates from GitHub, without shell access: checked once a day, installed with one click (Administration › Mises à jour)
// or automatically by the scheduled tasks. Three channels, like the branches: main (published releases, SHA-256 checked
// exactly like installer-boussole.php), preprod and dev (archive of the branch over HTTPS, no published hash).
// The installation's own files (config, uploads, stockage) are never replaced; the old code is kept as a backup.
declare(strict_types=1);

const MAJ_CANAUX = ['main' => 'Stable (versions publiées)', 'preprod' => 'Pré-version (branche preprod)', 'dev' => 'Développement (branche dev)'];
// Folders that belong to the installation: only their .htaccess comes from the new version
const MAJ_DONNEES = ['config', 'uploads', 'stockage'];
const MAJ_SAUVEGARDES = 2;
const MAJ_TAILLE_MAX = 50 * 1024 * 1024;

// Where versions are read: GitHub; config.php may point elsewhere (tests, a fork's own repository)
function maj_sources(): array
{
    return (config()['maj_source'] ?? []) + [
        'api' => 'https://api.github.com/repos/' . substr(BOUSSOLE_DEPOT, strlen('https://github.com/')),
        'site' => BOUSSOLE_DEPOT,
    ];
}

function maj_dossier(): string
{
    return BOUSSOLE_ROOT . '/stockage/mises-a-jour';
}

// A version is a release tag (« v1.2.0 ») or a branch commit (« dev-<sha> », « preprod-<sha> »)
function maj_valide(string $version): bool
{
    return preg_match('/^(v?[0-9]+\.[0-9]+\.[0-9]+([.-][a-z0-9]+)?|(dev|preprod)-[0-9a-f]{40})$/', $version) === 1;
}

function maj_canal_de(string $version): string
{
    return preg_match('/^(dev|preprod)-/', $version, $m) ? $m[1] : 'main';
}

function maj_canal(): string
{
    $canal = (string) setting('maj_canal', 'main');
    return isset(MAJ_CANAUX[$canal]) ? $canal : 'main';
}

// Readable form: « v1.2.0 » or « dev (commit 1a2b3c4) »
function maj_libelle(?string $version): string
{
    if ($version === null) {
        return 'inconnue';
    }
    return maj_canal_de($version) === 'main' ? $version : maj_canal_de($version) . ' (commit ' . substr($version, -40, 7) . ')';
}

// Installed version, written by this updater (and in the release package by outils/paquet.sh); null if installed otherwise (git, FTP)
function maj_version_installee(): ?string
{
    $version = trim((string) @file_get_contents(BOUSSOLE_ROOT . '/core/version-publiee.txt'));
    return maj_valide($version) ? $version : null;
}

// What prevents an update from the site, or null
function maj_empechement(): ?string
{
    if (is_file(BOUSSOLE_ROOT . '/config/VERSION.txt')) {
        return 'Ce site est mis à jour par son serveur (déploiement depuis git) : rien à faire ici.';
    }
    if (!class_exists('ZipArchive')) {
        return "L'extension zip de PHP manque : demandez à l'hébergeur de l'activer.";
    }
    if (!function_exists('curl_init') && !ini_get('allow_url_fopen')) {
        return 'Téléchargement impossible chez cet hébergeur (ni curl ni allow_url_fopen).';
    }
    // Swapping a folder needs write access to it and to its parent
    foreach ([BOUSSOLE_ROOT, ...glob(BOUSSOLE_ROOT . '/*', GLOB_ONLYDIR)] as $chemin) {
        if (!is_writable($chemin)) {
            return 'PHP ne peut pas modifier les fichiers du site (' . basename($chemin) . ') : mettez à jour par FTP.';
        }
    }
    return null;
}

// Downloads $url into the file $vers; HTTPS only (and only HTTPS redirects), unless config.php names another source
function maj_telecharger(string $url, string $vers, int $delai): bool
{
    $local = isset(config()['maj_source']);
    if (!$local && !str_starts_with($url, 'https://')) {
        return false;
    }
    $agent = 'Boussole/' . BOUSSOLE_VERSION;
    if (function_exists('curl_init')) {
        $out = fopen($vers, 'wb');
        $ch = curl_init($url);
        $https = $local ? CURLPROTO_HTTP | CURLPROTO_HTTPS : CURLPROTO_HTTPS;
        curl_setopt_array($ch, [CURLOPT_FILE => $out, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => $delai,
            CURLOPT_FAILONERROR => true, CURLOPT_USERAGENT => $agent, CURLOPT_PROTOCOLS => $https, CURLOPT_REDIR_PROTOCOLS => $https,
            CURLOPT_MAXFILESIZE => MAJ_TAILLE_MAX]);
        $ok = curl_exec($ch) !== false;
        curl_close($ch);
        fclose($out);
        return $ok;
    }
    $data = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => $delai, 'user_agent' => $agent]]), 0, MAJ_TAILLE_MAX);
    return $data !== false && file_put_contents($vers, $data) !== false;
}

// Small JSON answer of the GitHub API, or null
function maj_json(string $url): ?array
{
    $fichier = tempnam(sys_get_temp_dir(), 'boussole');
    $json = maj_telecharger($url, $fichier, 10) ? json_decode((string) file_get_contents($fichier), true) : null;
    @unlink($fichier);
    return is_array($json) ? $json : null;
}

// Latest version of the chosen channel, asked at most once a day (or now with $forcer), kept in the settings
function maj_derniere(bool $forcer = false): ?string
{
    if ($forcer || (int) setting('maj_verifiee_le', '0') < time() - 86400) {
        setting_set('maj_verifiee_le', (string) time());
        $canal = maj_canal();
        $api = maj_sources()['api'];
        $json = maj_json($canal === 'main' ? "$api/releases/latest" : "$api/commits/$canal");
        $version = $canal === 'main' ? (string) ($json['tag_name'] ?? '') : $canal . '-' . ($json['sha'] ?? '');
        if (maj_valide($version)) {
            setting_set('maj_derniere', $version);
        } else {
            error_log('Boussole, mises à jour : version introuvable sur ' . $api);
        }
    }
    $version = (string) setting('maj_derniere', '');
    return maj_valide($version) && maj_canal_de($version) === maj_canal() ? $version : null;
}

// Newer version to install (from the cache, no network), or null; an unknown installed version is never « newer »
function maj_disponible(): ?string
{
    $derniere = (string) setting('maj_derniere', '');
    $installee = maj_version_installee();
    if (!maj_valide($derniere) || maj_canal_de($derniere) !== maj_canal() || $installee === null || maj_empechement() !== null) {
        return null;
    }
    if (maj_canal_de($installee) === 'main' && maj_canal_de($derniere) === 'main') {
        return version_compare(ltrim($derniere, 'v'), ltrim($installee, 'v'), '>') ? $derniere : null;
    }
    return $installee !== $derniere ? $derniere : null;
}

// Version offered by the button: the newer one, or the latest when the installed version is unknown (sent by FTP or git)
// or comes from another channel (the update is then never automatic)
function maj_proposee(): ?string
{
    $derniere = maj_empechement() === null ? maj_derniere() : null;
    $installee = maj_version_installee();
    $autre = $derniere !== null && $derniere !== $installee && ($installee === null || maj_canal_de($installee) !== maj_canal());
    return maj_disponible() ?? ($autre ? $derniere : null);
}

// Installs, logs, keeps the result for the page: [réussi, message]. $par : the administrator, null for the automatic mode
function maj_executer(string $version, ?array $par): array
{
    $avant = maj_libelle(maj_version_installee());
    try {
        maj_installer($version);
        $resultat = [true, 'Boussole ' . maj_libelle($version) . " installée (avant : $avant)."];
    } catch (Throwable $erreur) {
        $resultat = [false, 'Mise à jour vers ' . maj_libelle($version) . ' échouée : ' . $erreur->getMessage()];
    }
    setting_set('maj_resultat', ($resultat[0] ? 'ok' : 'erreur') . '|' . date('d/m/Y à H\hi') . ' · ' . $resultat[1]);
    journal(null, $par, $resultat[1] . ($par === null ? ' (mise à jour automatique)' : ''));
    return $resultat;
}

function maj_installer(string $version): void
{
    if (!maj_valide($version)) {
        throw new RuntimeException('version invalide.');
    }
    if (($raison = maj_empechement()) !== null) {
        throw new RuntimeException($raison);
    }
    if ((int) db_value("SELECT GET_LOCK('boussole_maj', 0)") !== 1) {
        throw new RuntimeException('une mise à jour est déjà en cours.');
    }
    $travail = maj_dossier() . '/en-cours-' . bin2hex(random_bytes(4));
    try {
        if (!@mkdir($travail, 0750, true)) {
            throw new RuntimeException("impossible d'écrire dans stockage/.");
        }
        $zip = "$travail/paquet.zip";
        $s = maj_sources();
        $canal = maj_canal_de($version);
        $adresse = $canal === 'main' ? "{$s['site']}/releases/download/$version/boussole-$version.zip" : "{$s['site']}/archive/" . substr($version, -40) . '.zip';
        if (!maj_telecharger($adresse, $zip, 120)) {
            throw new RuntimeException('téléchargement impossible, réessayez dans un moment.');
        }
        // Release: the file must be exactly the published one (same check as the installer)
        if ($canal === 'main') {
            $attendue = maj_telecharger("$adresse.sha256", "$zip.sha256", 30) ? substr(trim((string) file_get_contents("$zip.sha256")), 0, 64) : '';
            if (!preg_match('/^[0-9a-f]{64}$/', $attendue) || !hash_equals($attendue, hash_file('sha256', $zip))) {
                throw new RuntimeException("le fichier téléchargé n'est pas celui attendu (empreinte différente), rien n'a été modifié.");
            }
        }
        $nouveau = maj_extraire($zip, "$travail/nouveau", $canal !== 'main');
        file_put_contents("$nouveau/core/version-publiee.txt", "$version\n");
        maj_remplacer($nouveau, maj_dossier() . '/sauvegarde-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)));
    } finally {
        maj_effacer($travail);
        db_value("SELECT RELEASE_LOCK('boussole_maj')");
    }
    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
    maj_nettoyer_sauvegardes();
    // The new migration files are on disk: the database follows now (the next visit would do it anyway)
    try {
        migrate(db());
    } catch (Throwable $erreur) {
        throw new RuntimeException('fichiers installés, mais la base de données n\'a pas pu suivre (' . $erreur->getMessage() . '). Les anciens fichiers sont dans stockage/mises-a-jour.');
    }
}

// Extracts the code into an empty folder and returns the folder of the site in it. Odd paths are refused,
// the installation's own folders are skipped (except their .htaccess). Branch archive: only its app/ folder.
function maj_extraire(string $zip, string $vers, bool $archive_de_branche): string
{
    $archive = new ZipArchive();
    if ($archive->open($zip) !== true) {
        throw new RuntimeException('archive illisible.');
    }
    // GitHub archive: everything is in « <dépôt>-<commit>/ », the site in its « app/ »
    $prefixe = $archive_de_branche ? explode('/', (string) $archive->getNameIndex(0))[0] . '/app/' : '';
    $noms = [];
    for ($i = 0; $i < $archive->numFiles; $i++) {
        $nom = $archive->getNameIndex($i);
        if ($nom === false || str_contains($nom, '..') || str_starts_with($nom, '/') || str_contains($nom, '\\')) {
            throw new RuntimeException('archive refusée (chemin suspect).');
        }
        if ($prefixe !== '' && !str_starts_with($nom, $prefixe)) {
            continue;
        }
        $relatif = substr($nom, strlen($prefixe));
        if ($relatif !== '' && (!in_array(explode('/', $relatif)[0], MAJ_DONNEES, true) || basename($relatif) === '.htaccess')) {
            $noms[] = $nom;
        }
    }
    if (!in_array($prefixe . 'index.php', $noms, true) || !in_array($prefixe . 'core/app.php', $noms, true)) {
        throw new RuntimeException("ce n'est pas une version de Boussole.");
    }
    if (!$archive->extractTo($vers, $noms)) {
        throw new RuntimeException("décompression impossible (espace disque ou droits d'écriture), rien n'a été modifié.");
    }
    $archive->close();
    return rtrim("$vers/$prefixe", '/');
}

// Puts each top-level entry of the new version in place; the old one goes to the backup.
// On any failure, everything already moved is put back: the site stays on the old version.
function maj_remplacer(string $nouveau, string $sauvegarde): void
{
    $chemins = [];
    foreach (array_diff(scandir($nouveau), ['.', '..']) as $nom) {
        $chemins[] = in_array($nom, MAJ_DONNEES, true) ? "$nom/.htaccess" : $nom;
    }
    $faits = [];
    try {
        foreach ($chemins as $chemin) {
            $cible = BOUSSOLE_ROOT . "/$chemin";
            if (!is_dir(dirname("$sauvegarde/$chemin")) && !mkdir(dirname("$sauvegarde/$chemin"), 0750, true)) {
                throw new RuntimeException("sauvegarde impossible dans stockage/.");
            }
            if (file_exists($cible) && !@rename($cible, "$sauvegarde/$chemin")) {
                throw new RuntimeException("$chemin n'a pas pu être déplacé.");
            }
            $faits[] = $chemin;
            if (!@rename("$nouveau/$chemin", $cible)) {
                throw new RuntimeException("$chemin n'a pas pu être mis en place.");
            }
        }
    } catch (Throwable $erreur) {
        foreach (array_reverse($faits) as $chemin) {
            maj_effacer(BOUSSOLE_ROOT . "/$chemin");
            if (file_exists("$sauvegarde/$chemin")) {
                rename("$sauvegarde/$chemin", BOUSSOLE_ROOT . "/$chemin");
            }
        }
        throw new RuntimeException($erreur->getMessage() . ' L\'ancienne version est remise en place.');
    }
}

// Only the last backups are kept
function maj_nettoyer_sauvegardes(): void
{
    $sauvegardes = glob(maj_dossier() . '/sauvegarde-*', GLOB_ONLYDIR) ?: [];
    sort($sauvegardes);
    foreach (array_slice($sauvegardes, 0, -MAJ_SAUVEGARDES) as $ancienne) {
        maj_effacer($ancienne);
    }
}

function maj_effacer(string $chemin): void
{
    if (is_dir($chemin) && !is_link($chemin)) {
        foreach (array_diff(scandir($chemin), ['.', '..']) as $nom) {
            maj_effacer("$chemin/$nom");
        }
        @rmdir($chemin);
    } elseif (file_exists($chemin) || is_link($chemin)) {
        @unlink($chemin);
    }
}

function maj_avertir_admins(string $sujet, string $texte): void
{
    foreach (db_all("SELECT m.email FROM membre m JOIN droit_plateforme d ON d.membre_id = m.id WHERE d.droit = 'admin' AND m.actif = 1") as $admin) {
        mail_send($admin['email'], $sujet, "Bonjour,\n\n$texte\n\n" . absolute_url('/admin/mises-a-jour') . "\n");
    }
}

// Scheduled tasks (cron, or visits): daily check. Once per new version: automatic mode installs it,
// manual mode tells the administrators. A failed automatic update is not retried: the e-mail says so, the button remains.
function maj_taches(): int
{
    // Unknown installed version (sent by FTP or git): nothing to compare, only the page offers the latest one
    if (maj_version_installee() === null || maj_empechement() !== null) {
        return 0;
    }
    maj_derniere();
    $nouvelle = maj_disponible();
    if ($nouvelle === null || setting('maj_signalee') === $nouvelle) {
        return 0;
    }
    setting_set('maj_signalee', $nouvelle);
    // Automatic only within the same channel: changing channel is always a choice made by hand
    if (setting('maj_mode', 'manuel') !== 'auto' || maj_canal_de((string) maj_version_installee()) !== maj_canal_de($nouvelle)) {
        maj_avertir_admins('Nouvelle version de Boussole', 'Boussole ' . maj_libelle($nouvelle) . ' est disponible. Pour l\'installer : Administration › Mises à jour.');
        return 0;
    }
    [$ok, $message] = maj_executer($nouvelle, null);
    maj_avertir_admins($ok ? 'Boussole mise à jour' : 'Mise à jour de Boussole échouée', $message . ($ok ? '' : "\n\nLe site est resté sur l'ancienne version. Vous pouvez réessayer depuis Administration › Mises à jour."));
    return $ok ? 1 : 0;
}
