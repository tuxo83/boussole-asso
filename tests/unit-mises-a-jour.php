<?php
// Updates: versions recognised, package filtered (odd paths, the installation's own files), rollback when the swap fails
declare(strict_types=1);

$racine = sys_get_temp_dir() . '/unit-maj-' . bin2hex(random_bytes(4));
define('BOUSSOLE_ROOT', "$racine/site");
const BOUSSOLE_DEPOT = 'https://github.com/exemple/boussole-asso';
const BOUSSOLE_VERSION = 'test';
function config(): array
{
    return [];
}
require dirname(__DIR__) . '/app/core/mises_a_jour.php';

$ok = 0;
$ko = 0;
function check(string $quoi, mixed $obtenu, mixed $attendu): void
{
    global $ok, $ko;
    if ($obtenu === $attendu) {
        $ok++;
        echo "OK  $quoi\n";
    } else {
        $ko++;
        echo "KO  $quoi : obtenu " . var_export($obtenu, true) . ', attendu ' . var_export($attendu, true) . "\n";
    }
}
function zip(string $fichier, array $contenu): string
{
    $z = new ZipArchive();
    $z->open($fichier, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($contenu as $nom => $texte) {
        $z->addFromString($nom, $texte);
    }
    $z->close();
    return $fichier;
}
function ecrire(string $fichier, string $texte): void
{
    @mkdir(dirname($fichier), 0777, true);
    file_put_contents($fichier, $texte);
}
mkdir($racine, 0777, true);

// Versions
check('version publiée reconnue', maj_valide('v1.2.0') && maj_valide('1.2.0-rc1'), true);
check('commit de branche reconnu', maj_valide('dev-' . str_repeat('a', 40)) && maj_canal_de('preprod-' . str_repeat('b', 40)) === 'preprod', true);
check('version farfelue refusée', maj_valide('v1.2.0/../x') || maj_valide('main-' . str_repeat('a', 40)), false);
check('libellé lisible', maj_libelle('dev-1234567' . str_repeat('0', 33)), 'dev (commit 1234567)');

// Extraction: the installation's own files never come from the package (except their .htaccess)
$paquet = zip("$racine/paquet.zip", ['index.php' => 'nouveau', 'core/app.php' => 'nouveau', 'config/config.php' => 'PIRATE', 'config/.htaccess' => 'deny',
    'uploads/photo.jpg' => 'PIRATE', 'stockage/x' => 'PIRATE']);
$dossier = maj_extraire($paquet, "$racine/e1", false);
check('extraction : le code', is_file("$dossier/core/app.php") && is_file("$dossier/config/.htaccess"), true);
check('extraction : ni configuration, ni images, ni stockage', file_exists("$dossier/config/config.php") || file_exists("$dossier/uploads/photo.jpg") || file_exists("$dossier/stockage/x"), false);
$archive = zip("$racine/branche.zip", ['boussole-asso-abc/' => '', 'boussole-asso-abc/README.md' => 'x', 'boussole-asso-abc/app/index.php' => 'b', 'boussole-asso-abc/app/core/app.php' => 'b']);
check('archive de branche : son dossier app/ seulement', maj_extraire($archive, "$racine/e2", true), "$racine/e2/boussole-asso-abc/app");
foreach (['../evasion.php' => 'chemin suspect', 'a/b.php' => 'pas une version'] as $nom => $quoi) {
    try {
        maj_extraire(zip("$racine/mauvais.zip", [$nom => 'x']), "$racine/e3", false);
        check("archive refusée ($quoi)", 'acceptée', 'refusée');
    } catch (RuntimeException) {
        check("archive refusée ($quoi)", 'refusée', 'refusée');
    }
}

// Swap: the old code goes to the backup, the configuration stays
ecrire(BOUSSOLE_ROOT . '/index.php', 'ancien');
ecrire(BOUSSOLE_ROOT . '/core/app.php', 'ancien');
ecrire(BOUSSOLE_ROOT . '/core/retire.php', 'ancien');
ecrire(BOUSSOLE_ROOT . '/config/config.php', 'config');
ecrire(BOUSSOLE_ROOT . '/config/.htaccess', 'ancien');
maj_remplacer($dossier, "$racine/sauvegarde1");
check('remplacé : nouveau code, fichier retiré parti', file_get_contents(BOUSSOLE_ROOT . '/core/app.php') . (file_exists(BOUSSOLE_ROOT . '/core/retire.php') ? ' retire' : ''), 'nouveau');
check('remplacé : configuration intacte, .htaccess à jour', file_get_contents(BOUSSOLE_ROOT . '/config/config.php') . ' ' . file_get_contents(BOUSSOLE_ROOT . '/config/.htaccess'), 'config deny');
check('ancien code sauvegardé', file_get_contents("$racine/sauvegarde1/core/retire.php"), 'ancien');

// Failure halfway (index.php cannot be backed up): everything is put back
$dossier = maj_extraire(zip("$racine/paquet2.zip", ['core/app.php' => 'v3', 'index.php' => 'v3']), "$racine/e4", false);
ecrire("$racine/sauvegarde2/index.php/bloque", 'x');
try {
    maj_remplacer($dossier, "$racine/sauvegarde2");
    check('échec signalé', 'aucune erreur', 'erreur');
} catch (RuntimeException $e) {
    check('échec signalé, ancienne version remise', str_contains($e->getMessage(), 'remise en place'), true);
}
check('après échec : code d\'avant', file_get_contents(BOUSSOLE_ROOT . '/core/app.php') . ' ' . file_get_contents(BOUSSOLE_ROOT . '/index.php'), 'nouveau nouveau');

maj_effacer($racine);
check('dossier de test effacé', file_exists($racine), false);
echo "Bilan : $ok OK, $ko KO\n";
exit($ko > 0 ? 1 : 0);
