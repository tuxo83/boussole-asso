#!/bin/bash
# THE DEMO ASSOCIATION OF THE PROJECT SITE: a fresh Boussole filled with invented data, for the screenshots
# (tools/site/captures.mjs). Invented names, invented places, example.org addresses: nothing here is real.
# Run it on a throwaway machine or container (it creates and drops the database it is given), from the repository:
#     tools/site/demo.sh <base> <utilisateur> <mot de passe> <dossier de travail>
# It installs Boussole, fills it through its own MCP API, then keeps the site served on 127.0.0.1:8097 until stopped.
# The admin's cookies are left in <dossier>/cookies-admin (Netscape format) for the screenshots.
set -u
# shellcheck disable=SC1091
source "$(dirname "$0")/../../tests/commun.sh" "$@"
mcp() { curl -s -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
        -d "{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"tools/call\",\"params\":{\"name\":\"$1\",\"arguments\":$2}}" "$U/mcp" \
    | grep -q '"isError":false' || echo "demo: $1 refused: $2" >&2; }
newkey() { post "$U/compte/cles" "$U/compte/cles" -d "libelle=$1&portee=$2&duree=30" >/dev/null; c "$U/compte/cles" >/dev/null; grep -o 'bsl_[a-f0-9]\{8\}_[a-f0-9]\{40\}' "$B" | head -1; }
jour() { date -d "$1" +%F; }

install_admin
KEY=$(newkey 'Mon+IA' admin)
[ -n "$KEY" ] || { echo "demo: no API key" >&2; exit 1; }

# The contact form's reasons, the association's own (no MCP tool for this setting)
sql "INSERT INTO parametre (cle, valeur) VALUES ('contact_motifs', 'Devenir membre : Vous aimez le phare et voulez nous rejoindre.\nProposer une visite de groupe : École, club, comité d''entreprise.\nNous confier des archives : Photos, plans, carnets de gardien.\nAutre question : Tout le reste.') ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)"
mcp regler_site '{"nom_association":"Les Amis du Phare","slogan":"Éclairer, rassembler, transmettre","pied_de_page":"Les Amis du Phare · Association loi 1901","lien_adhesion":"https://www.helloasso.com/associations/exemple"}'

# The association's logo (invented, tools/site/logo-demo.png) and colours: the app's look is set on screen, not in the code
LOGO=$(curl -s -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
        -d "{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"tools/call\",\"params\":{\"name\":\"ajouter_image\",\"arguments\":{\"base64\":\"$(base64 -w0 "$(dirname "$0")/logo-demo.png")\"}}}" "$U/mcp" \
    | grep -o 'img-[a-f0-9]\{24\}\.\(webp\|png\|jpg\)' | head -1)
LOGO=${LOGO:+uploads/$LOGO}
[ -n "$LOGO" ] || echo "demo: logo refused" >&2
mcp regler_site "{\"logo\":\"$LOGO\",\"couleur_principale\":\"#0f5c6e\",\"couleur_accent\":\"#c8402f\"}"

# The admin is a person too, up to date; and an old member, gone for more than two years (data to erase, with approval)
mcp modifier_membre '{"email":"admin@example.org","prenom":"Hélène","nom":"Marin"}'
mcp marquer_cotisation "{\"email\":\"admin@example.org\",\"moyen\":\"virement\",\"paye_le\":\"$(jour '-60 days')\"}"
mcp ajouter_membre '{"email":"bernard@example.org","prenom":"Bernard","nom":"Lemoine"}'
mcp marquer_cotisation "{\"email\":\"bernard@example.org\",\"moyen\":\"cheque\",\"paye_le\":\"$(jour '-3 years')\"}"

# Members (invented), and who is up to date this year
for m in "lea@example.org Léa Fontaine" "hugo@example.org Hugo Roux" "monique@example.org Monique Girard" "paul@example.org Paul Lefèvre" \
    "amina@example.org Amina Benali" "jeanne@example.org Jeanne Durand" "louis@example.org Louis Martin" "claire@example.org Claire Petit" \
    "marc@example.org Marc Girard"; do
    # shellcheck disable=SC2086  # split on purpose
    set -- $m; mcp ajouter_membre "{\"email\":\"$1\",\"prenom\":\"$2\",\"nom\":\"$3\"}"
done
for p in "amina@example.org helloasso" "jeanne@example.org helloasso" "paul@example.org cheque" "louis@example.org virement" "lea@example.org cheque"; do
    # shellcheck disable=SC2086  # split on purpose
    set -- $p; mcp marquer_cotisation "{\"email\":\"$1\",\"moyen\":\"$2\",\"paye_le\":\"$(jour '-40 days')\"}"
done

# Workspaces: committees, projects, outings
mcp creer_espace '{"type":"comite","titre":"Comité directeur","visibilite":"equipe","meteo":"soleil","description":"Le bureau : budget, programme, assemblée générale."}'
mcp creer_espace '{"type":"commission","titre":"Commission patrimoine","visibilite":"adherents","meteo":"eclaircie","description":"Archives, maquettes et histoire du phare."}'
mcp creer_espace '{"type":"projet","titre":"Restauration de la lanterne","visibilite":"adherents","meteo":"pluie","description":"Devis, chantier bénévole, demande de subvention."}'
mcp creer_espace '{"type":"projet","titre":"Nouveau site internet","visibilite":"equipe","meteo":"orage","description":"Textes et photos des pages publiques."}'
mcp ajouter_equipe '{"slug":"comite-directeur","email":"paul@example.org","niveau":"n1","libelle":"président"}'
mcp ajouter_equipe '{"slug":"comite-directeur","email":"jeanne@example.org","niveau":"membre","libelle":"secrétaire"}'
mcp ajouter_equipe '{"slug":"comite-directeur","email":"louis@example.org","niveau":"membre","libelle":"trésorier"}'
mcp ajouter_equipe '{"slug":"commission-patrimoine","email":"amina@example.org","niveau":"n1","libelle":"responsable"}'
mcp ajouter_equipe '{"slug":"restauration-de-la-lanterne","email":"marc@example.org","niveau":"n1","libelle":"chef de chantier"}'
mcp ajouter_equipe '{"slug":"nouveau-site-internet","email":"claire@example.org","niveau":"n1","libelle":"rédactrice"}'
mcp ajouter_date_cle "{\"slug\":\"comite-directeur\",\"date\":\"$(jour '+20 days')\",\"libelle\":\"Assemblée générale\"}"
# Automatic weather on the lantern project: the site shows its reason
mcp modifier_espace '{"slug":"restauration-de-la-lanterne","meteo_auto":true}'
mcp ajouter_date_cle "{\"slug\":\"restauration-de-la-lanterne\",\"date\":\"$(jour '+12 days')\",\"libelle\":\"Dépôt du dossier de subvention\"}"

mcp creer_espace '{"type":"evenement","titre":"Visite du phare de Kerbrume","visibilite":"public","parent":"commission-patrimoine","description":"Visite commentée de la lanterne et de la salle des machines, suivie d\u2019un pot au pied du phare."}'
mcp regler_evenement "{\"slug\":\"visite-du-phare-de-kerbrume\",\"debut\":\"$(jour '+18 days') 14:30\",\"lieu\":\"Phare de Kerbrume\",\"mode\":\"auto\",\"places\":12,\"cloture\":\"$(jour '+9 days') 20:00\"}"
mcp creer_espace '{"type":"evenement","titre":"Chantier bénévole à la lanterne","visibilite":"adherents","parent":"restauration-de-la-lanterne","description":"Ponçage et peinture de la rambarde. Gants fournis."}'
mcp regler_evenement "{\"slug\":\"chantier-benevole-a-la-lanterne\",\"debut\":\"$(jour '+26 days') 09:00\",\"lieu\":\"Phare de Kerbrume\",\"mode\":\"ouvert\"}"
mcp creer_espace '{"type":"evenement","titre":"Conférence : les gardiens de phare","visibilite":"public","parent":"commission-patrimoine","description":"Récits et archives des derniers gardiens."}'
mcp regler_evenement "{\"slug\":\"conference-les-gardiens-de-phare\",\"debut\":\"$(jour '+33 days') 18:30\",\"lieu\":\"Salle des fêtes du Moulin\",\"mode\":\"ouvert\"}"

# The pages: a home page made of blocks (dynamic ones keep themselves up to date), and the association's page
mcp creer_page '{"titre":"Accueil","est_accueil":true,"publiee":true,"blocs":{"blocks":[
  {"type":"paragraph","data":{"text":"Depuis 1987, nous veillons sur le phare de Kerbrume et sur son histoire : visites, conférences et <b>chantiers bénévoles</b>."}},
  {"type":"chiffres","data":{"items":[{"valeur":"1987","libelle":"année de création"},{"valeur":"140","libelle":"membres"},{"valeur":"12","libelle":"chantiers par an"}]}},
  {"type":"boussole","data":{"bloc":"evenements"}},
  {"type":"cartes","data":{"items":[{"icone":"soleil","titre":"Visites","texte":"Le premier dimanche du mois, la lanterne ouverte à tous."},{"icone":"crayon","titre":"Archives","texte":"Plans, photos et carnets des gardiens, numérisés."}]}},
  {"type":"boussole","data":{"bloc":"adhesion"}}]}}'
mcp creer_page '{"titre":"L\u2019association","publiee":true,"dans_menu":true,"ordre":10,"blocs":{"blocks":[
  {"type":"paragraph","data":{"text":"Les Amis du Phare réunissent les passionnés du patrimoine maritime de Kerbrume."}},
  {"type":"frise","data":{"items":[{"date":"1987","texte":"Création de l\u2019association"},{"date":"2004","texte":"Le phare ouvre au public"},{"date":"2026","texte":"Restauration de la lanterne"}]}},
  {"type":"boussole","data":{"bloc":"contact"}}]}}'

# A season of outings for the fair allocation: two past outings with limited places (who came counts),
# then wishes on the lighthouse visit, ranked by the site (fewest outings first). Past dates are set in the base:
# the API only takes outings to come.
mcp ajouter_equipe '{"slug":"visite-du-phare-de-kerbrume","email":"amina@example.org","niveau":"n1","libelle":"organisatrice"}'
mcp ajouter_equipe '{"slug":"visite-du-phare-de-kerbrume","email":"jeanne@example.org","niveau":"n2","libelle":"accueil"}'
for t in "Sortie en mer vers les Roches Noires|sortie-en-mer-vers-les-roches-noires|-70 days" "Visite des archives du port|visite-des-archives-du-port|-35 days"; do
    titre=${t%%|*}; slug=${t#*|}; slug=${slug%%|*}
    mcp creer_espace "{\"type\":\"evenement\",\"titre\":\"$titre\",\"visibilite\":\"adherents\",\"parent\":\"commission-patrimoine\"}"
    mcp regler_evenement "{\"slug\":\"$slug\",\"debut\":\"$(jour '+40 days') 10:00\",\"lieu\":\"Port du Moulin\",\"mode\":\"auto\",\"places\":4,\"cloture\":\"$(jour '+30 days') 20:00\"}"
    sql "UPDATE evenement e JOIN espace s ON s.id = e.espace_id SET e.debut = '$(jour "${t##*|}") 10:00', e.cloture = NULL, e.etat = 'attribuee' WHERE s.slug = '$slug'"
done
venus() { sql "INSERT INTO inscription (evenement_id, membre_id, statut) SELECT s.id, m.id, 'retenu' FROM espace s, membre m WHERE s.slug = '$1' AND m.email = '$2'"; }
for e in paul jeanne louis claire; do venus sortie-en-mer-vers-les-roches-noires "$e@example.org"; done
for e in paul jeanne marc; do venus visite-des-archives-du-port "$e@example.org"; done
for e in paul jeanne louis claire marc lea hugo monique amina; do
    sql "INSERT INTO inscription (evenement_id, membre_id, statut) SELECT s.id, m.id, 'voeu' FROM espace s, membre m WHERE s.slug = 'visite-du-phare-de-kerbrume' AND m.email = '$e@example.org'"
done

# An outing whose wishes are closed: the site proposes the list (fewest outings first), the organiser validates it
mcp creer_espace '{"type":"evenement","titre":"Balade guidée aux Sept Îles","visibilite":"adherents","parent":"commission-patrimoine","description":"Traversée en vedette et tour des îles avec un guide."}'
mcp regler_evenement "{\"slug\":\"balade-guidee-aux-sept-iles\",\"debut\":\"$(jour '+15 days') 09:30\",\"lieu\":\"Cale du Moulin\",\"mode\":\"valide\",\"places\":5,\"cloture\":\"$(jour '+5 days') 20:00\"}"
mcp ajouter_equipe '{"slug":"balade-guidee-aux-sept-iles","email":"amina@example.org","niveau":"n1","libelle":"organisatrice"}'
mcp ajouter_equipe '{"slug":"balade-guidee-aux-sept-iles","email":"marc@example.org","niveau":"n2","libelle":"accueil"}'
for e in paul jeanne louis claire marc lea hugo monique amina; do
    sql "INSERT INTO inscription (evenement_id, membre_id, statut) SELECT s.id, m.id, 'voeu' FROM espace s, membre m WHERE s.slug = 'balade-guidee-aux-sept-iles' AND m.email = '$e@example.org'"
done
sql "UPDATE evenement e JOIN espace s ON s.id = e.espace_id SET e.cloture = NOW() - INTERVAL 1 HOUR WHERE s.slug = 'balade-guidee-aux-sept-iles'"
# A HelloAsso payment received twice (the member was already up to date): set aside, nothing overwritten
sql "INSERT INTO cotisation_doublon (membre_id, periode, paye_le, moyen) SELECT c.membre_id, c.periode, '$(jour '-2 days')', 'helloasso' FROM cotisation c JOIN membre m ON m.id = c.membre_id WHERE m.email = 'amina@example.org'"
# Two memberships paid on HelloAsso by people without an account: waiting for validation, no access
for p in "yann@example.org Yann Morvan -3 days" "sophie@example.org Sophie Riou -1 day"; do
    # shellcheck disable=SC2086  # split on purpose
    set -- $p
    sql "INSERT INTO membre (email, prenom, nom, actif, en_attente) VALUES ('$1', '$2', '$3', 0, 1)"
    sql "INSERT INTO cotisation (membre_id, periode, paye_le, moyen) SELECT id, YEAR(CURDATE()), '$(jour "$4 $5")', 'helloasso' FROM membre WHERE email = '$1'"
done
# The admin's security key and two remembered devices, for the pictures only (invented: they open nothing)
sql "INSERT INTO cle_securite (membre_id, libelle, identifiant, cle_publique) SELECT id, 'Empreinte du téléphone', 'demo-cle-affichage', 'demo' FROM membre WHERE email = 'admin@example.org'"
for d in "1|email|Application · Android|40|1" "2|mdp|Windows · Firefox|120|6"; do
    IFS='|' read -r n facteur libelle depuis utilise <<<"$d"
    sql "INSERT INTO connexion_appareil (membre_id, selecteur, empreinte, facteur, libelle, cree_le, derniere_utilisation, expire_le)
         SELECT id, LEFT(SHA2('demo-appareil-$n', 256), 24), SHA2('demo-secret-$n', 256), '$facteur', '$libelle',
                NOW() - INTERVAL $depuis DAY, NOW() - INTERVAL $utilise DAY, NOW() + INTERVAL 89 DAY
         FROM membre WHERE email = 'admin@example.org'"
done
# The use-case pages: a committee's files, a hike with a waiting list, a paid show, a project taken over
# (side effect: the lantern project then has files, so its « Aucun fichier » point disappears)
# A small PDF with a realistic size (about 60 kB; one command-line argument is limited to 128 kB): a real header, then filler in a comment
PDF=$( { printf '%%PDF-1.4\n1 0 obj<<>>endobj\n%%'; head -c 45000 /dev/urandom | base64 -w0; printf '\ntrailer<<>>\n%%%%EOF\n'; } | base64 -w0)
fichier() { mcp ajouter_fichier "{\"slug\":\"$1\",\"nom\":\"$2\",\"base64\":\"$PDF\"}"; }
mcp ajouter_date_cle "{\"slug\":\"comite-directeur\",\"date\":\"$(jour '+6 days')\",\"libelle\":\"Envoi de la convocation\"}"
fichier comite-directeur "Compte rendu AG 2025.pdf"
fichier comite-directeur "Compte rendu du comité de novembre.pdf"
fichier comite-directeur "Convocation AG 2026.pdf"
sql "UPDATE fichier f JOIN espace s ON s.id = f.espace_id SET f.depose_le = CASE f.nom WHEN 'Compte rendu AG 2025.pdf' THEN NOW() - INTERVAL 330 DAY WHEN 'Compte rendu du comité de novembre.pdf' THEN NOW() - INTERVAL 12 DAY ELSE NOW() - INTERVAL 1 DAY END WHERE s.slug = 'comite-directeur'"
mcp creer_espace '{"type":"evenement","titre":"Randonnée du sentier des douaniers","visibilite":"adherents","parent":"commission-patrimoine","description":"12 km le long de la côte, pique-nique tiré du sac."}'
mcp regler_evenement "{\"slug\":\"randonnee-du-sentier-des-douaniers\",\"debut\":\"$(jour '+45 days') 09:00\",\"lieu\":\"Pointe de Kerbrume\",\"mode\":\"auto\",\"places\":4,\"cloture\":\"$(jour '+40 days') 20:00\"}"
sql "UPDATE evenement e JOIN espace s ON s.id = e.espace_id SET e.etat = 'attribuee', e.cloture = NULL WHERE s.slug = 'randonnee-du-sentier-des-douaniers'"
for e in paul jeanne louis claire; do sql "INSERT INTO inscription (evenement_id, membre_id, statut) SELECT s.id, m.id, 'retenu' FROM espace s, membre m WHERE s.slug = 'randonnee-du-sentier-des-douaniers' AND m.email = '$e@example.org'"; done
# shellcheck disable=SC2086  # split on purpose
for r in "monique 1" "admin 2"; do set -- $r; sql "INSERT INTO inscription (evenement_id, membre_id, statut, rang) SELECT s.id, m.id, 'attente', $2 FROM espace s, membre m WHERE s.slug = 'randonnee-du-sentier-des-douaniers' AND m.email = '$1@example.org'"; done
mcp creer_espace '{"type":"evenement","titre":"Soirée théâtre : Les Gardiens de la nuit","visibilite":"adherents","parent":"commission-patrimoine","description":"Une pièce jouée par les membres, au pied du phare."}'
mcp regler_evenement "{\"slug\":\"soiree-theatre-les-gardiens-de-la-nuit\",\"debut\":\"$(jour '+50 days') 20:30\",\"lieu\":\"Salle des fêtes du Moulin\",\"mode\":\"auto\",\"places\":40,\"cloture\":\"$(jour '+40 days') 20:00\",\"reglement\":\"paiement\",\"lien_paiement\":\"https://www.helloasso.com/associations/exemple/evenements/soiree-theatre\",\"delai_jours\":5}"
sql "UPDATE evenement e JOIN espace s ON s.id = e.espace_id SET e.etat = 'attribuee', e.cloture = NULL WHERE s.slug = 'soiree-theatre-les-gardiens-de-la-nuit'"
sql "INSERT INTO inscription (evenement_id, membre_id, statut, echeance) SELECT s.id, m.id, 'retenu', NOW() + INTERVAL 3 DAY + INTERVAL 2 HOUR FROM espace s, membre m WHERE s.slug = 'soiree-theatre-les-gardiens-de-la-nuit' AND m.email = 'admin@example.org'"
fichier restauration-de-la-lanterne "Devis charpente.pdf"
fichier restauration-de-la-lanterne "Photos de la rambarde.pdf"
sql "UPDATE journal j JOIN espace s ON s.id = j.espace_id SET j.membre_id = (SELECT id FROM membre WHERE email = 'bernard@example.org'), j.via = 'web', j.le = NOW() - INTERVAL 40 DAY WHERE s.slug = 'restauration-de-la-lanterne' AND j.action LIKE 'Fichier déposé%'"
# A believable history for the lantern project: created two months ago, Bernard's files, then Marc named n°1 this week
# (the demo is filled by its API key, so every line would otherwise say « via IA » at the same minute)
L="UPDATE journal j JOIN espace s ON s.id = j.espace_id SET"; QW="WHERE s.slug = 'restauration-de-la-lanterne' AND"
sql "$L j.le = DATE(NOW() - INTERVAL 60 DAY) + INTERVAL 9*60+12 MINUTE, j.via = 'web' $QW j.action = 'Espace créé'"
sql "$L j.le = DATE(NOW() - INTERVAL 40 DAY) + INTERVAL 18*60+40 MINUTE $QW j.action = 'Fichier déposé : Devis charpente.pdf'"
sql "$L j.le = DATE(NOW() - INTERVAL 40 DAY) + INTERVAL 18*60+43 MINUTE $QW j.action = 'Fichier déposé : Photos de la rambarde.pdf'"
sql "$L j.le = DATE(NOW() - INTERVAL 3 DAY) + INTERVAL 20*60+15 MINUTE, j.via = 'web' $QW j.action LIKE 'Équipe : %'"
sql "$L j.le = DATE(NOW() - INTERVAL 3 DAY) + INTERVAL 20*60+17 MINUTE, j.via = 'web' $QW j.action = 'Météo automatique activée'"
sql "$L j.le = DATE(NOW() - INTERVAL 1 DAY) + INTERVAL 10*60+5 MINUTE $QW j.action LIKE 'Date clé ajoutée%'"
sql "UPDATE fichier f JOIN espace s ON s.id = f.espace_id SET f.depose_par = (SELECT id FROM membre WHERE email = 'bernard@example.org'), f.depose_le = NOW() - INTERVAL 40 DAY WHERE s.slug = 'restauration-de-la-lanterne'"
# A citizens' association: a commission that prepares, a day with secondary-school pupils open to all, and other actions
for m in "nadia@example.org Nadia Caron" "thomas@example.org Thomas Leroy"; do
    # shellcheck disable=SC2086  # split on purpose
    set -- $m; mcp ajouter_membre "{\"email\":\"$1\",\"prenom\":\"$2\",\"nom\":\"$3\"}"
done
mcp creer_espace '{"type":"commission","titre":"Commission jeunesse","visibilite":"adherents","meteo":"soleil","description":"Prépare les actions avec les écoles."}'
mcp ajouter_equipe '{"slug":"commission-jeunesse","email":"claire@example.org","niveau":"n1","libelle":"responsable"}'
mcp ajouter_equipe '{"slug":"commission-jeunesse","email":"louis@example.org","niveau":"n2"}'
mcp creer_espace '{"type":"evenement","titre":"Journée citoyenne des collégiens","visibilite":"public","parent":"commission-jeunesse","description":"Une journée pour découvrir l\u2019engagement bénévole : ateliers, rencontres, jeu en équipes."}'
mcp regler_evenement "{\"slug\":\"journee-citoyenne-des-collegiens\",\"debut\":\"$(jour '+45 days') 09:00\",\"lieu\":\"Salle des fêtes du Moulin\",\"mode\":\"ouvert\"}"
mcp ajouter_equipe '{"slug":"journee-citoyenne-des-collegiens","email":"claire@example.org","niveau":"n1","libelle":"organisatrice"}'
mcp ajouter_equipe '{"slug":"journee-citoyenne-des-collegiens","email":"louis@example.org","niveau":"n2","libelle":"accueil"}'
mcp ajouter_equipe '{"slug":"journee-citoyenne-des-collegiens","email":"nadia@example.org","niveau":"associe","libelle":"professeure, collège partenaire"}'
mcp ajouter_date_cle "{\"slug\":\"journee-citoyenne-des-collegiens\",\"date\":\"$(jour '+24 days')\",\"libelle\":\"Programme envoyé au collège\"}"
mcp ajouter_date_cle "{\"slug\":\"journee-citoyenne-des-collegiens\",\"date\":\"$(jour '+31 days')\",\"libelle\":\"Encadrants confirmés\"}"
for e in claire louis paul jeanne thomas; do
    sql "INSERT INTO inscription (evenement_id, membre_id, statut) SELECT s.id, m.id, 'retenu' FROM espace s, membre m WHERE s.slug = 'journee-citoyenne-des-collegiens' AND m.email = '$e@example.org'"
done
fichier journee-citoyenne-des-collegiens "Bilan de la journée.pdf"
# The day is over: date in the past, key dates done, four volunteers present out of five
JC="s.slug = 'journee-citoyenne-des-collegiens'"
sql "UPDATE evenement e JOIN espace s ON s.id = e.espace_id SET e.debut = '$(jour '-12 days') 09:00', e.etat = 'attribuee' WHERE $JC"
sql "UPDATE jalon j JOIN espace s ON s.id = j.espace_id SET j.fait = 1, j.date_jalon = IF(j.libelle LIKE 'Programme%', '$(jour '-33 days')', '$(jour '-19 days')') WHERE $JC"
sql "UPDATE inscription i JOIN espace s ON s.id = i.evenement_id JOIN membre m ON m.id = i.membre_id SET i.present = IF(m.email = 'jeanne@example.org', 0, 1) WHERE $JC"
php "$ROOT/app/bin/cli.php" cron >/dev/null

echo "demo: ready on $U (admin cookies in $W/cookies-admin)"
wait "$SERVER"
