<?php
// API JSON (/api/…) et serveur MCP (/mcp) : authentification par clé personnelle, mêmes droits que sur le site
declare(strict_types=1);

const MCP_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

final class McpOutilInconnu extends RuntimeException
{
}

// Annotations MCP (spécification 2025-03-26 et suivantes) : sans elles, un client suppose qu'un outil
// peut tout détruire et agit hors du site, et demande une autorisation pour chaque appel, même une lecture.
// Nature : lecture (aucune écriture, même indirecte) ; ajout (rien n'est écrasé) ; modification ou suppression (destructif) ;
// idempotent quand le refaire avec les mêmes arguments ne change rien de plus (le journal n'est qu'une trace) ;
// hors du site : peut envoyer des e-mails. Dans le doute, la valeur la plus prudente (relecture : Yann).
const MCP_ANNOTATIONS = [
    // nom => [titre, nature, idempotent, hors du site]
    'moi' => ['Qui suis-je', 'lecture', true, false],
    'version_site' => ['Version du site', 'lecture', true, false],
    'ma_cotisation' => ['Ma cotisation', 'lecture', true, false],
    'lister_espaces' => ['Lister les espaces', 'lecture', true, false],
    'lire_espace' => ['Lire un espace', 'lecture', true, false],
    'lister_pages' => ['Lister les pages', 'lecture', true, false],
    'lire_page' => ['Lire une page', 'lecture', true, false],
    'lister_evenements' => ['Lister les événements', 'lecture', true, false],
    'lister_membres' => ['Lister les membres', 'lecture', true, false],
    'lister_cotisations' => ['Lister les cotisations', 'lecture', true, false],
    'creer_espace' => ['Créer un espace', 'ajout', false, false],
    'creer_page' => ['Créer une page', 'modification', false, false],   // en accueil, retire l'accueil à l'autre page
    'ajouter_membre' => ['Ajouter un membre', 'ajout', true, false],       // un e-mail déjà connu est refusé
    'ajouter_date_cle' => ['Ajouter une date clé', 'ajout', false, false],
    'ajouter_fichier' => ['Joindre un fichier', 'ajout', false, false],
    'ajouter_image' => ['Envoyer une image', 'ajout', false, false],
    'inviter_membres' => ['Inviter des membres (e-mail)', 'modification', false, true], // un e-mail ne se reprend pas
    'ajouter_equipe' => ["Ajouter à l'équipe ou changer le niveau", 'modification', true, false], // remplace le niveau existant
    'modifier_espace' => ['Modifier un espace', 'modification', true, false],
    'regler_evenement' => ['Régler un événement', 'modification', true, true],     // plus de places : e-mail à la liste d'attente
    'modifier_page' => ['Modifier une page', 'modification', true, false],
    'modifier_membre' => ['Modifier un membre', 'modification', true, false],
    'regler_site' => ['Régler le site', 'modification', true, false],
    'marquer_cotisation' => ['Noter une cotisation', 'modification', false, false], // remplace celle de la période ; date du jour par défaut
    'inscription_evenement' => ["S'inscrire ou se désister", 'modification', true, true], // se désister libère la place : e-mail au suivant
    'retirer_equipe' => ["Retirer de l'équipe", 'suppression', true, false],
    'effacer_membre' => ['Effacer un membre', 'suppression', true, false],
];

return [
    'ordre' => 98,
    'routes' => [
        ['GET', '/api/moi', fn() => api_repondre(fn() => api_moi())],
        ['GET', '/api/espaces', fn() => api_repondre(fn() => api_espaces())],
        ['GET', '/api/espaces/{slug}', fn(array $p) => api_repondre(fn() => api_espace($p['slug']))],
        ['POST', '/api/espaces/{slug}', fn(array $p) => api_repondre(fn() => api_espace_modifier($p['slug'], api_corps()))],
        ['POST', '/api/espaces/{slug}/dates', fn(array $p) => api_repondre(fn() => api_date_cle_ajouter($p['slug'], (string) (api_corps()['date'] ?? ''), (string) (api_corps()['libelle'] ?? '')))],
        ['GET', '/api/pages', fn() => api_repondre(fn() => api_pages())],
        ['GET', '/api/pages/{id}', fn(array $p) => api_repondre(fn() => api_page((int) $p['id']))],
        ['POST', '/api/pages', fn() => api_repondre(fn() => api_page_ecrire(null, api_corps()))],
        ['POST', '/api/pages/{id}', fn(array $p) => api_repondre(fn() => api_page_ecrire((int) $p['id'], api_corps()))],
        ['GET', '/api/evenements', fn() => api_repondre(fn() => api_evenements())],
        ['POST', '/api/evenements/{slug}/inscription', fn(array $p) => api_repondre(fn() => api_inscription($p['slug'], (string) (api_corps()['action'] ?? 'voeu')))],
        ['GET', '/api/cotisations/moi', fn() => api_repondre(fn() => api_ma_cotisation())],
        ['GET', '/api/cotisations', fn() => api_repondre(fn() => api_cotisations(isset($_GET['periode']) ? (int) $_GET['periode'] : null))],
        ['POST', '/api/cotisations', fn() => api_repondre(fn() => api_cotisation_marquer((string) (api_corps()['email'] ?? ''), (string) (api_corps()['paye_le'] ?? ''), (string) (api_corps()['moyen'] ?? '')))],
        ['POST', '/api/images', fn() => api_repondre(fn() => api_image_ajouter((string) (api_corps()['base64'] ?? '')))],
        ['GET', '/api/membres', fn() => api_repondre(fn() => api_membres())],
        ['POST', '/mcp', fn() => mcp_repondre()],
        // Transport HTTP du MCP sans flux serveur : GET n'est pas proposé
        ['GET', '/mcp', function () {
            http_response_code(405);
            header('Allow: POST');
        }],
    ],
];

function api_corps(): array
{
    static $body = null;
    if ($body === null) {
        $decoded = json_decode((string) file_get_contents('php://input'), true);
        $body = is_array($decoded) ? $decoded : $_POST;
    }
    return $body;
}

function api_repondre(callable $action): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        api_authentifier();
        echo json_encode(['ok' => true, 'donnees' => $action()], JSON_UNESCAPED_UNICODE);
    } catch (ApiErreur $erreur) {
        http_response_code($erreur->statut);
        echo json_encode(['ok' => false, 'erreur' => $erreur->getMessage()], JSON_UNESCAPED_UNICODE);
    }
}

// ---------- MCP (JSON-RPC 2.0 sur HTTP, sans état)

function mcp_outils(): array
{
    $texte = fn(string $description) => ['type' => 'string', 'description' => $description];
    $objet = fn(array $props, array $requis = []) => ['type' => 'object', 'properties' => (object) $props, 'required' => $requis];
    $outils = [
        ['name' => 'moi', 'description' => 'Qui suis-je : membre de la clé, ses droits, la portée de la clé.', 'inputSchema' => $objet([])],
        ['name' => 'version_site', 'description' => 'Version de Boussole installée, mode de déploiement, canal et mode des mises à jour, dernière version connue (administrateurs).', 'inputSchema' => $objet([])],
        ['name' => 'lister_espaces', 'description' => 'Espaces visibles (comités, commissions, projets, événements), avec météo et alertes.', 'inputSchema' => $objet([])],
        ['name' => 'lire_espace', 'description' => "Détail d'un espace : équipe, dates clés, fichiers.", 'inputSchema' => $objet(['slug' => $texte("Identifiant de l'espace")], ['slug'])],
        ['name' => 'modifier_espace', 'description' => "Changer la météo (soleil, eclaircie, pluie, orage) ou la description d'un espace, l'archiver (true) / le désarchiver (false), ou passer sa météo en automatique.",
            'inputSchema' => $objet(['slug' => $texte("Identifiant de l'espace"), 'meteo' => ['type' => 'string', 'enum' => ['soleil', 'eclaircie', 'pluie', 'orage']], 'description' => $texte('Nouvelle description'),
                'archive' => ['type' => 'boolean', 'description' => "true : archiver (sort des listes et de l'agenda) ; false : désarchiver"],
                'meteo_auto' => ['type' => 'boolean', 'description' => 'true : météo automatique (d\'après le responsable et les dates clés) ; false : météo choisie à la main']], ['slug'])],
        ['name' => 'creer_espace', 'description' => 'Créer un espace : comité, commission, projet ou événement (administrateur, ou n°1 / n°2 du parent).',
            'inputSchema' => $objet(['type' => ['type' => 'string', 'enum' => array_keys(ESPACE_TYPES)], 'titre' => $texte('Titre'), 'description' => $texte('Description'),
                'visibilite' => ['type' => 'string', 'enum' => array_keys(ESPACE_VISIBILITES), 'description' => 'equipe : son équipe ; adherents : membres connectés ; public : tout le monde'],
                'meteo' => ['type' => 'string', 'enum' => ['soleil', 'eclaircie', 'pluie', 'orage']], 'parent' => $texte('Identifiant de l\'espace parent (facultatif)')], ['type', 'titre'])],
        ['name' => 'ajouter_equipe', 'description' => "Ajouter un membre (par son e-mail) à l'équipe d'un espace, ou changer son niveau.",
            'inputSchema' => $objet(['slug' => $texte("Identifiant de l'espace"), 'email' => $texte('E-mail du membre'), 'niveau' => ['type' => 'string', 'enum' => array_keys(ESPACE_NIVEAUX)],
                'libelle' => $texte('Libellé affiché (président, secrétaire…), facultatif')], ['slug', 'email', 'niveau'])],
        ['name' => 'retirer_equipe', 'description' => "Retirer un membre (par son e-mail) de l'équipe d'un espace ; son compte reste.",
            'inputSchema' => $objet(['slug' => $texte("Identifiant de l'espace"), 'email' => $texte('E-mail du membre')], ['slug', 'email'])],
        ['name' => 'regler_evenement', 'description' => "Régler un événement : date, lieu, inscriptions (ouvert, auto, valide), places, clôture des vœux, paiement ou confirmation. Dates : AAAA-MM-JJ HH:MM.",
            'inputSchema' => $objet(['slug' => $texte("Identifiant de l'événement"), 'debut' => $texte('Date et heure'), 'fin' => $texte('Fin (facultatif)'), 'public_apres' => ['type' => 'boolean', 'description' => 'Réservé avant, public une fois passé'], 'lieu' => $texte('Lieu'),
                'mode' => ['type' => 'string', 'enum' => array_keys(EVENEMENT_MODES)], 'places' => ['type' => 'integer'], 'cloture' => $texte('Clôture des vœux'),
                'reglement' => ['type' => 'string', 'enum' => array_keys(EVENEMENT_REGLEMENTS)], 'lien_paiement' => $texte('Lien HelloAsso (événement payant)'),
                'delai_jours' => ['type' => 'integer'], 'dernieres_jours' => ['type' => 'integer']], ['slug'])],
        ['name' => 'ajouter_date_cle', 'description' => 'Ajouter une date clé à un espace.',
            'inputSchema' => $objet(['slug' => $texte("Identifiant de l'espace"), 'date' => $texte('Date AAAA-MM-JJ'), 'libelle' => $texte('Libellé')], ['slug', 'date', 'libelle'])],
        ['name' => 'ajouter_fichier', 'description' => "Joindre un fichier à un espace ou un événement (flyer, compte rendu…) ; 20 Mo maximum. PDF et images s'ouvrent en aperçu.",
            'inputSchema' => $objet(['slug' => $texte("Identifiant de l'espace ou de l'événement"), 'nom' => $texte('Nom du fichier, avec son extension (flyer.pdf)'), 'base64' => $texte('Contenu du fichier en base64')], ['slug', 'nom', 'base64'])],
        ['name' => 'lister_pages', 'description' => 'Pages du site (toutes si droit « publications », sinon les publiées).', 'inputSchema' => $objet([])],
        ['name' => 'lire_page', 'description' => "Contenu d'une page (blocs).", 'inputSchema' => $objet(['id' => ['type' => 'integer']], ['id'])],
        ['name' => 'creer_page', 'description' => "Créer une page. Contenu : « texte » (paragraphes séparés par une ligne vide) ou « blocs » (format de l'éditeur à blocs : paragraph, header, list, quote, image, cartes, chiffres, bouton, frise {items: [{date, texte}]}, boussole).",
            'inputSchema' => $objet(['titre' => $texte('Titre'), 'description' => $texte('Description pour les moteurs de recherche et les partages (160 caractères conseillés)'), 'texte' => $texte('Texte simple'), 'blocs' => ['type' => 'object'], 'parent_id' => ['type' => 'integer'], 'publiee' => ['type' => 'boolean'], 'reservee_membres' => ['type' => 'boolean', 'description' => 'Visible seulement des membres connectés'], 'dans_menu' => ['type' => 'boolean', 'description' => 'Dans le menu (pages de premier niveau)'], 'ordre' => ['type' => 'integer', 'description' => 'Ordre (plus petit = plus haut)'], 'est_accueil' => ['type' => 'boolean', 'description' => "Contenu de la page d'accueil"]], ['titre'])],
        ['name' => 'modifier_page', 'description' => 'Modifier une page (titre, description, contenu, parent, publication).',
            'inputSchema' => $objet(['id' => ['type' => 'integer'], 'titre' => $texte('Titre'), 'description' => $texte('Description pour les moteurs de recherche et les partages (160 caractères conseillés)'), 'texte' => $texte('Texte simple'), 'blocs' => ['type' => 'object'], 'parent_id' => ['type' => 'integer'], 'publiee' => ['type' => 'boolean'], 'reservee_membres' => ['type' => 'boolean', 'description' => 'Visible seulement des membres connectés'], 'dans_menu' => ['type' => 'boolean', 'description' => 'Dans le menu (pages de premier niveau)'], 'ordre' => ['type' => 'integer', 'description' => 'Ordre (plus petit = plus haut)'], 'est_accueil' => ['type' => 'boolean', 'description' => "Contenu de la page d'accueil"]], ['id'])],
        ['name' => 'lister_evenements', 'description' => "Événements à venir visibles, avec date, lieu, places et ma situation (vœu, inscrit, liste d'attente…).", 'inputSchema' => $objet([])],
        ['name' => 'inscription_evenement', 'description' => "M'inscrire à un événement ou me désister (pour moi seulement). Places limitées : on dépose un vœu, attribué à la clôture de façon équitable.",
            'inputSchema' => $objet(['slug' => $texte("Identifiant de l'événement"), 'action' => ['type' => 'string', 'enum' => ['voeu', 'retirer', 'desister', 'confirmer', 'decliner']]], ['slug', 'action'])],
        ['name' => 'ma_cotisation', 'description' => 'Suis-je à jour de cotisation, depuis quand.', 'inputSchema' => $objet([])],
        ['name' => 'lister_cotisations', 'description' => "Qui est à jour pour une période (droit « cotisations »). Période = année de début, par défaut l'actuelle.", 'inputSchema' => $objet(['periode' => ['type' => 'integer']])],
        ['name' => 'marquer_cotisation', 'description' => 'Enregistrer une cotisation payée (droit « cotisations ») : e-mail du membre, date AAAA-MM-JJ, moyen. Aucun montant ni donnée bancaire.',
            'inputSchema' => $objet(['email' => $texte('E-mail du membre'), 'paye_le' => $texte('Date du paiement AAAA-MM-JJ (par défaut aujourd\'hui)'), 'moyen' => ['type' => 'string', 'enum' => array_keys(COTISATION_MOYENS)]], ['email', 'moyen'])],
        ['name' => 'ajouter_image', 'description' => "Envoyer une image pour une page (JPEG, PNG, WebP, GIF ; 8 Mo maximum ; métadonnées supprimées). Renvoie le bloc image à placer dans les blocs d'une page (ajouter légende et texte alternatif).",
            'inputSchema' => $objet(['base64' => $texte('Contenu de l\'image en base64')], ['base64'])],
        ['name' => 'regler_site', 'description' => "Réglages du site (clé « administration », administrateur) : nom, accroche (slogan), pied de page, lien d'adhésion HelloAsso, image du bandeau d'accueil et logo (chemins renvoyés par ajouter_image).",
            'inputSchema' => $objet(['nom_association' => $texte("Nom de l'association"), 'slogan' => $texte("Phrase d'accroche"), 'pied_de_page' => $texte('Pied de page'),
                'lien_adhesion' => $texte("Lien d'adhésion HelloAsso (https)"), 'bandeau_image' => $texte('Chemin uploads/img-… de l\'image du bandeau'), 'bandeau_legende' => $texte("Légende de l'image du bandeau : ce qu'elle montre, pourquoi ce choix (vide : aucune)"), 'logo' => $texte('Chemin uploads/img-… du logo (vide : aucun logo)'),
                'lien_adhesion_membres' => ['type' => 'boolean', 'description' => "Lien d'adhésion réservé aux membres connectés (les visiteurs ne le voient nulle part)"],
                'site_en_construction' => ['type' => 'boolean', 'description' => "Bandeau « en construction » et code d'accès pour les visiteurs"],
                'couleur_principale' => $texte('#rrggbb'), 'couleur_accent' => $texte('#rrggbb'), 'couleur_membres' => $texte('#rrggbb (agenda : réservé aux membres)'),
                'arrivee_cotisant' => $texte('Page d\'arrivée après connexion, membre à jour : /page/… , /espaces ou /compte (vide : Mon compte)'),
                'arrivee_non_cotisant' => $texte('Page d\'arrivée après connexion, membre pas à jour (ex. /page/adherer)')])],
        ['name' => 'ajouter_membre', 'description' => 'Ajouter un membre (clé « administration », droit « membres »).',
            'inputSchema' => $objet(['email' => $texte('E-mail'), 'prenom' => $texte('Prénom'), 'nom' => $texte('Nom')], ['email'])],
        ['name' => 'inviter_membres', 'description' => "Envoyer l'invitation de bienvenue (comment se connecter) : à un membre, ou sans e-mail à tous ceux qui ne se sont jamais connectés (redonner alors leur nombre dans « confirmation »). Clé « administration », droit « membres ».",
            'inputSchema' => $objet(['email' => $texte('E-mail du membre (facultatif)'), 'confirmation' => $texte('Sans e-mail : le nombre d\'invitations à envoyer, pour confirmer')])],
        ['name' => 'modifier_membre', 'description' => "Modifier un membre : prénom, nom, compte actif ; « compte de démonstration » (administrateur seulement). Clé « administration », droit « membres ». Le mot de passe et la sécurité d'un compte ne se changent jamais par l'API.",
            'inputSchema' => $objet(['email' => $texte('E-mail du membre'), 'prenom' => $texte('Prénom'), 'nom' => $texte('Nom'), 'actif' => ['type' => 'boolean'], 'compte_demo' => ['type' => 'boolean', 'description' => 'Compte de démonstration : ses utilisateurs ne peuvent changer ni mot de passe ni sécurité']], ['email'])],
        ['name' => 'effacer_membre', 'description' => "Effacer définitivement un membre (compte, cotisations, inscriptions, clés). Clé « administration », administrateur. Redonner son e-mail dans « confirmation ».",
            'inputSchema' => $objet(['email' => $texte('E-mail du membre'), 'confirmation' => $texte('Le même e-mail, pour confirmer')], ['email', 'confirmation'])],
        ['name' => 'lister_membres', 'description' => 'Membres (droit « membres » nécessaire).', 'inputSchema' => $objet([])],
    ];
    return array_map(fn(array $outil) => $outil + mcp_annotations($outil['name']), $outils);
}

function mcp_annotations(string $nom): array
{
    // Un outil oublié ici est annoncé comme le pire cas (destructif, hors du site), comme le suppose la spécification
    [$titre, $nature, $idempotent, $exterieur] = MCP_ANNOTATIONS[$nom] ?? [$nom, 'suppression', false, true];
    $annotations = ['title' => $titre, 'readOnlyHint' => $nature === 'lecture'];
    if ($nature !== 'lecture') {
        $annotations += ['destructiveHint' => $nature === 'modification' || $nature === 'suppression', 'idempotentHint' => $idempotent];
    }
    $annotations['openWorldHint'] = $exterieur;
    return ['title' => $titre, 'annotations' => $annotations];
}

function mcp_appeler(string $name, array $a): array
{
    return match ($name) {
        'moi' => api_moi(),
        'version_site' => api_version(),
        'lister_espaces' => api_espaces(),
        'lire_espace' => api_espace((string) ($a['slug'] ?? '')),
        'modifier_espace' => api_espace_modifier((string) ($a['slug'] ?? ''), $a),
        'creer_espace' => api_espace_creer($a),
        'ajouter_equipe' => api_equipe_ajouter((string) ($a['slug'] ?? ''), (string) ($a['email'] ?? ''), (string) ($a['niveau'] ?? ''), (string) ($a['libelle'] ?? '')),
        'retirer_equipe' => api_equipe_retirer((string) ($a['slug'] ?? ''), (string) ($a['email'] ?? '')),
        'regler_evenement' => api_evenement_regler((string) ($a['slug'] ?? ''), $a),
        'ajouter_date_cle' => api_date_cle_ajouter((string) ($a['slug'] ?? ''), (string) ($a['date'] ?? ''), (string) ($a['libelle'] ?? '')),
        'lister_pages' => api_pages(),
        'lire_page' => api_page((int) ($a['id'] ?? 0)),
        'creer_page' => api_page_ecrire(null, $a),
        'modifier_page' => api_page_ecrire((int) ($a['id'] ?? 0), $a),
        'lister_evenements' => api_evenements(),
        'inscription_evenement' => api_inscription((string) ($a['slug'] ?? ''), (string) ($a['action'] ?? '')),
        'ma_cotisation' => api_ma_cotisation(),
        'lister_cotisations' => api_cotisations(isset($a['periode']) ? (int) $a['periode'] : null),
        'marquer_cotisation' => api_cotisation_marquer((string) ($a['email'] ?? ''), (string) ($a['paye_le'] ?? ''), (string) ($a['moyen'] ?? '')),
        'ajouter_fichier' => api_fichier_ajouter((string) ($a['slug'] ?? ''), (string) ($a['nom'] ?? ''), (string) ($a['base64'] ?? '')),
        'ajouter_image' => api_image_ajouter((string) ($a['base64'] ?? '')),
        'regler_site' => api_reglages($a),
        'ajouter_membre' => api_membre_ajouter($a),
        'inviter_membres' => api_inviter((string) ($a['email'] ?? ''), (string) ($a['confirmation'] ?? '')),
        'modifier_membre' => api_membre_modifier($a),
        'effacer_membre' => api_membre_effacer($a),
        'lister_membres' => api_membres(),
        default => throw new McpOutilInconnu("Outil inconnu : $name"),
    };
}

function mcp_repondre(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $request = json_decode((string) file_get_contents('php://input'), true);
    $id = is_array($request) ? ($request['id'] ?? null) : null;
    $reply = fn(array $payload) => print(json_encode(['jsonrpc' => '2.0', 'id' => $id] + $payload, JSON_UNESCAPED_UNICODE));
    if (!is_array($request) || ($request['jsonrpc'] ?? '') !== '2.0' || !is_string($request['method'] ?? null)) {
        http_response_code(400);
        $reply(['error' => ['code' => -32600, 'message' => 'Requête JSON-RPC invalide']]);
        return;
    }
    try {
        api_authentifier();
    } catch (ApiErreur $erreur) {
        http_response_code(401);
        header('WWW-Authenticate: Bearer');
        $reply(['error' => ['code' => -32001, 'message' => $erreur->getMessage()]]);
        return;
    }
    // Notification (sans id) : rien à répondre
    if (!array_key_exists('id', $request)) {
        http_response_code(202);
        return;
    }
    $params = is_array($request['params'] ?? null) ? $request['params'] : [];
    switch ($request['method']) {
        case 'initialize':
            $version = in_array($params['protocolVersion'] ?? '', MCP_VERSIONS, true) ? $params['protocolVersion'] : MCP_VERSIONS[0];
            $reply(['result' => [
                'protocolVersion' => $version,
                'capabilities' => ['tools' => (object) []],
                'serverInfo' => ['name' => 'boussole', 'version' => boussole_version()['version']],
                'instructions' => 'Outils pour ' . setting('nom_association', 'cette association') . ' : espaces, dates clés, pages du site, événements et inscriptions, cotisations. Les droits sont ceux du membre propriétaire de la clé.',
            ]]);
            return;
        case 'ping':
            $reply(['result' => (object) []]);
            return;
        case 'tools/list':
            $reply(['result' => ['tools' => mcp_outils()]]);
            return;
        case 'tools/call':
            try {
                $result = mcp_appeler((string) ($params['name'] ?? ''), is_array($params['arguments'] ?? null) ? $params['arguments'] : []);
                $reply(['result' => ['content' => [['type' => 'text', 'text' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]], 'isError' => false]]);
            } catch (McpOutilInconnu $erreur) {
                // Outil inconnu : erreur de protocole (spécification MCP), pas un résultat d'outil
                $reply(['error' => ['code' => -32602, 'message' => $erreur->getMessage()]]);
            } catch (ApiErreur $erreur) {
                $reply(['result' => ['content' => [['type' => 'text', 'text' => $erreur->getMessage()]], 'isError' => true]]);
            }
            return;
        default:
            $reply(['error' => ['code' => -32601, 'message' => 'Méthode inconnue : ' . $request['method']]]);
    }
}
