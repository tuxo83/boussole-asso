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
KEY=$(newkey 'Démo' admin)
[ -n "$KEY" ] || { echo "demo: no API key" >&2; exit 1; }

mcp regler_site '{"nom_association":"Les Amis du Phare","slogan":"Éclairer, rassembler, transmettre","pied_de_page":"Les Amis du Phare · Association loi 1901","lien_adhesion":"https://www.helloasso.com/associations/exemple"}'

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

echo "demo: ready on $U (admin cookies in $W/cookies-admin)"
wait "$SERVER"
