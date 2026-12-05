<?php
// Rapprochement de personnes : une adhésion reçue ressemble-t-elle à un membre déjà connu ?
// Un simple signal pour la personne qui valide ; rien n'est fusionné ni bloqué. Aucune liste écrite en dur :
// tout se déduit des deux fiches (lettres, mots, longueur). Voir personas/specialistes/lucie.md et gaspard.md.
declare(strict_types=1);

// Lowercase ASCII letters only: accents, hyphens, dots, apostrophes and spaces removed
function rappr_lettres(?string $text): string
{
    $text = mb_strtolower(trim((string) $text));
    $plain = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    return (string) preg_replace('/[^a-z]/', '', $plain === false ? $text : $plain);
}

// The words of a text, simplified: "Jean-Marie  de Corbiac" -> [jean, marie, de, corbiac]
function rappr_mots(?string $text): array
{
    $words = [];
    foreach (preg_split('/[^\p{L}]+/u', (string) $text, -1, PREG_SPLIT_NO_EMPTY) as $word) {
        $simple = rappr_lettres($word);
        if ($simple !== '') {
            $words[] = $simple;
        }
    }
    return $words;
}

// Local part of an e-mail, whatever the provider: lowercase, letters and digits only, without "+tag"
function rappr_debut_email(?string $email): string
{
    $local = strstr(mb_strtolower(trim((string) $email)), '@', true);
    if ($local === false) {
        return '';
    }
    // Digits are kept: jean.dupont1 and jean.dupont2 are not the same address
    $plain = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', explode('+', $local)[0]);
    return (string) preg_replace('/[^a-z0-9]/', '', (string) $plain);
}

// Edit distance where swapping two neighbouring letters counts as one (optimal string alignment)
function rappr_distance(string $a, string $b): int
{
    $n = strlen($a);
    $m = strlen($b);
    $d = [];
    for ($i = 0; $i <= $n; $i++) {
        $d[$i] = [$i];
    }
    for ($j = 0; $j <= $m; $j++) {
        $d[0][$j] = $j;
    }
    for ($i = 1; $i <= $n; $i++) {
        for ($j = 1; $j <= $m; $j++) {
            $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
            $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $cost);
            if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);
            }
        }
    }
    return $d[$n][$m];
}

// Typos allowed for a name of this length: a short name carries too little information to tolerate one
function rappr_tolerance(int $length): int
{
    return $length < 5 ? 0 : ($length < 9 ? 1 : 2);
}

// 'sur' (same person, most likely), 'proche' (one or two typos: to check) or null
function rappr_niveau(array $a, array $b): ?string
{
    $localA = rappr_debut_email($a['email'] ?? '');
    $localB = rappr_debut_email($b['email'] ?? '');
    $domainA = (string) strstr(mb_strtolower((string) ($a['email'] ?? '')), '@');
    $domainB = (string) strstr(mb_strtolower((string) ($b['email'] ?? '')), '@');
    if ($localA !== '' && $localA === $localB && ($domainA === $domainB || strlen($localA) >= 6)) {
        return 'sur';
    }
    $prenomA = rappr_lettres($a['prenom'] ?? '');
    $prenomB = rappr_lettres($b['prenom'] ?? '');
    $nomA = rappr_lettres($a['nom'] ?? '');
    $nomB = rappr_lettres($b['nom'] ?? '');
    if ($prenomA === '' || $prenomB === '' || $nomA === '' || $nomB === '') {
        return null;
    }
    // Same first name, one last name inside the other (Dumas / Dumas-Roche, Corbiac / de Corbiac)
    if ($prenomA === $prenomB && (str_contains($nomA, $nomB) || str_contains($nomB, $nomA))) {
        return 'sur';
    }
    // Every word of one person found in the other, in any order (first and last name swapped in a form)
    $motsA = rappr_mots(($a['prenom'] ?? '') . ' ' . ($a['nom'] ?? ''));
    $motsB = rappr_mots(($b['prenom'] ?? '') . ' ' . ($b['nom'] ?? ''));
    [$petit, $grand] = count($motsA) <= count($motsB) ? [$motsA, $motsB] : [$motsB, $motsA];
    if (count($petit) >= 2 && !array_diff($petit, $grand)) {
        return 'sur';
    }
    // Typos, on the first name and on the last name, allowed according to their length
    $okPrenom = rappr_distance($prenomA, $prenomB) <= rappr_tolerance(min(strlen($prenomA), strlen($prenomB)));
    $okNom = rappr_distance($nomA, $nomB) <= rappr_tolerance(min(strlen($nomA), strlen($nomB)));
    return $okPrenom && $okNom ? 'proche' : null;
}

// The closest known person among $connus: ['niveau' => 'sur'|'proche', 'membre' => array] or null
function rappr_chercher(array $personne, array $connus): ?array
{
    $proche = null;
    foreach ($connus as $connu) {
        $niveau = rappr_niveau($personne, $connu);
        if ($niveau === 'sur') {
            return ['niveau' => 'sur', 'membre' => $connu];
        }
        if ($niveau === 'proche' && $proche === null) {
            $proche = ['niveau' => 'proche', 'membre' => $connu];
        }
    }
    return $proche;
}
