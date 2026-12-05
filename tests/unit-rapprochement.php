<?php
// Tests du rapprochement de personnes (homonymes des adhésions à valider). php tests/unit-rapprochement.php
declare(strict_types=1);
require dirname(__DIR__) . '/app/core/rapprochement.php';

$ok = $ko = 0;
function check(string $label, bool $test): void { global $ok, $ko; $test ? $ok++ : $ko++; echo ($test ? 'OK  ' : 'KO  ') . $label . "\n"; }
// Each person gets a distinct e-mail unless one is given
$p = function (string $prenom, string $nom, ?string $email = null): array { static $n = 0; return ['prenom' => $prenom, 'nom' => $nom, 'email' => $email ?? 'p' . (++$n) . '@exemple.org']; };
$niveau = fn(array $a, array $b) => rappr_niveau($a, $b) ?? 'aucun';

check('casse, accents, tirets, points et espaces doublés ignorés', $niveau($p('Jean--Marie ', 'DUPONT.'), $p('jean marie', 'Dupont')) === 'sur');
check('nom contenu dans l\'autre (nom composé)', $niveau($p('Philippe', 'Dumas-Roche'), $p('Philippe', 'Dumas')) === 'sur');
check('particule sans liste : « de Corbiac » contient « Corbiac »', $niveau($p('Claudiane', 'de Corbiac'), $p('Claudiane', 'Corbiac')) === 'sur');
check('prénom et nom inversés dans un formulaire', $niveau($p('DUPONT', 'Jean'), $p('Jean', 'Dupont')) === 'sur');
check('même adresse à un point et un « +… » près, tout fournisseur', $niveau($p('', '', 'Jean.Dupont+asso@exemple.net'), $p('', '', 'jeandupont@exemple.net')) === 'sur');
check('même début d\'adresse (6 lettres ou plus), autre fournisseur', $niveau($p('', '', 'jean.dupont@exemple.net'), $p('', '', 'jean.dupont@autre.org')) === 'sur');
check('chiffres gardés : jean.dupont1 et jean.dupont2 différents', $niveau($p('', '', 'jean.dupont1@exemple.net'), $p('', '', 'jean.dupont2@exemple.net')) === 'aucun');
check('début d\'adresse court, autre fournisseur : rien', $niveau($p('', '', 'jd@exemple.net'), $p('', '', 'jd@autre.org')) === 'aucun');
check('faute de frappe sur un nom de 8 lettres', $niveau($p('Delphine', 'Rosemain'), $p('Delphine', 'Rosemin')) === 'proche');
check('lettres inversées comptent pour une', $niveau($p('Gauthier', 'Thomas'), $p('Gauthier', 'Thoams')) === 'proche');
check('faute sur le prénom (Philipe)', $niveau($p('Philipe', 'Lemoine'), $p('Philippe', 'Lemoine')) === 'proche');
check('deux fautes sur un nom de 9 lettres ou plus', $niveau($p('Anne', 'Rochefoucauld'), $p('Anne', 'Rochefocault')) === 'proche');
check('nom court exact obligatoire : Sar et Sat', $niveau($p('Laetitia', 'Sar'), $p('Laetitia', 'Sat')) === 'aucun');
check('même nom, autre prénom : rien (Laetitia et Ludovic Sar)', $niveau($p('Laetitia', 'Sar'), $p('Ludovic', 'Sar')) === 'aucun');
check('Martin et Marin, prénoms différents : rien', $niveau($p('Paul', 'Martin'), $p('Marc', 'Marin')) === 'aucun');
check('nom seul ne suffit pas (un seul mot en commun)', $niveau($p('', 'Dupont'), $p('Jean', 'Dupont')) === 'aucun');
check('deux inconnus : rien', $niveau($p('Hélène', 'Noir'), $p('Karine', 'Fabre')) === 'aucun');
check('distance : 0, 1, inversion 1, 2', rappr_distance('abc', 'abc') === 0 && rappr_distance('abc', 'abd') === 1 && rappr_distance('abcd', 'abdc') === 1 && rappr_distance('abcd', 'axcy') === 2);
$connus = [$p('Delphine', 'Rosemin', 'd1@exemple.org'), $p('Delphine', 'Rosemain', 'd2@exemple.org')];
$r = rappr_chercher($p('Delphine', 'Rosemain', 'd3@exemple.org'), $connus);
check('« sûr » préféré à « proche » même trouvé après', $r !== null && $r['niveau'] === 'sur' && $r['membre']['email'] === 'd2@exemple.org');
check('personne de connu : null', rappr_chercher($p('Zoé', 'Inconnue'), $connus) === null);

echo "Bilan : $ok OK, $ko KO\n";
exit($ko ? 1 : 0);
