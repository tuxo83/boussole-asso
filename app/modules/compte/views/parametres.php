<h1>Paramètres</h1>
<?php if ($erreur ?? null): ?><?= c_alerte('erreur', $erreur) ?><?php endif ?>
<?php $historique = $historique ?? []; ?>
<section class="compte-section" id="securite">
<h2>Mon compte : connexion et sécurité</h2>
<?php $nb_cles = (int) db_value('SELECT COUNT(*) FROM cle_securite WHERE membre_id = ?', [$membre['id']]); $demo = !empty($membre['compte_demo']); ?>
<ul class="reglages">
  <li>
    <span class="tuile-icone"><?= c_icone('cadenas') ?></span><div><strong>Mot de passe</strong><span class="discret"><?= $demo ? 'Compte de démonstration : fixé par un administrateur' : ($membre['mot_de_passe'] !== null ? 'Défini' : 'Aucun : connexion par lien envoyé par e-mail') ?></span></div>
    <?php if (!$demo): ?>
    <details class="reglage-action"<?= ($erreur ?? null) ? ' open' : '' ?>><summary class="bouton bouton-secondaire"><?= $membre['mot_de_passe'] !== null ? 'Changer' : 'Choisir' ?></summary>
      <form method="post" action="<?= e(url('/compte/mot-de-passe')) ?>" class="formulaire">
        <?= csrf_field() ?>
        <?= c_champ('mot_de_passe', 'Nouveau mot de passe', ['type' => 'password', 'aide' => 'Au moins ' . MOT_DE_PASSE_MIN . ' caractères. Laisser vide pour se connecter seulement par lien envoyé par e-mail.']) ?>
        <?= c_champ('confirmation', 'Confirmation', ['type' => 'password']) ?>
        <button type="submit" class="bouton bouton-principal">Enregistrer</button>
      </form>
    </details>
    <?php endif ?>
  </li>
  <li>
    <span class="tuile-icone"><?= c_icone('bouclier') ?></span><div><strong>Double authentification</strong><span class="discret"><?= ($nb_cles ? pluriel((int) $nb_cles, 'clé de sécurité', 'clés de sécurité') : 'Aucune clé de sécurité') . ((int) $membre['totp_actif'] === 1 ? ' · application active' : '') . (($nb_cles || (int) $membre['totp_actif'] === 1) ? (!empty($membre['mfa_connexion']) ? ' · à chaque connexion' : ' · pour la gestion') : '') ?></span>
      <?php if (member_rights($membre['id']) && !$nb_cles && !(int) $membre['totp_actif']): ?><span class="petit">Conseillé pour la gestion : sinon un code par e-mail vous sera demandé.</span><?php endif ?></div>
    <?php if (!$demo): ?><?= c_bouton('Gérer', '/compte/double-authentification', 'secondaire') ?><?php endif ?>
  </li>
  <?php if (!$demo): ?>
  <li>
    <span class="tuile-icone"><?= c_icone('cle') ?></span><div><strong>Clés d'API</strong><span class="discret">Donner à un outil ou à une IA un accès avec vos droits</span></div>
    <?= c_bouton('Gérer', '/compte/cles', 'secondaire') ?>
  </li>
  <?php endif ?>
  <?php $appareils = appareils_du_membre((int) $membre['id']); $appareil_courant = (int) ($_SESSION['appareil_id'] ?? 0); ?>
  <li id="appareils">
    <span class="tuile-icone"><?= c_icone('ecran') ?></span><div><strong>Appareils connectés</strong><span class="discret"><?= $appareils ? pluriel(count($appareils), 'appareil') . (count($appareils) > 1 ? ' restent connectés' : ' reste connecté') : 'Aucun pour l\'instant : dans l\'application, c\'est automatique ; dans le navigateur, cochez « Rester connecté » à la connexion' ?></span>
      <span class="petit">Ils rouvrent la connexion simple ; la gestion redemande toujours la double authentification.</span></div>
    <?php if ($appareils): ?>
    <details class="reglage-action"><summary class="bouton bouton-secondaire">Voir</summary>
      <ul class="appareils-liste">
        <?php foreach ($appareils as $appareil): ?>
        <li><span><strong><?= e($appareil['libelle']) ?></strong><?= (int) $appareil['id'] === $appareil_courant ? ' <span class="badge">cet appareil</span>' : '' ?>
          <span class="discret">Depuis le <?= e(date('d/m/Y', strtotime($appareil['cree_le']))) ?><?= $appareil['derniere_utilisation'] ? ' · utilisé le ' . e(date('d/m/Y', strtotime($appareil['derniere_utilisation']))) : '' ?></span></span>
          <form method="post" action="<?= e(url('/compte/appareils/' . (int) $appareil['id'] . '/oublier')) ?>" class="en-ligne"><?= csrf_field() ?><button type="submit" class="lien-bouton">Déconnecter</button></form></li>
        <?php endforeach ?>
      </ul>
      <?php if (count($appareils) > 1 || !$appareil_courant): ?>
      <form method="post" action="<?= e(url('/compte/appareils/oublier-autres')) ?>"><?= csrf_field() ?><button type="submit" class="bouton bouton-secondaire" data-confirmer="Déconnecter tous les autres appareils ?">Déconnecter les autres appareils</button></form>
      <?php endif ?>
    </details>
    <?php endif ?>
  </li>
  <?php if (application_active()): ?>
  <li id="application" data-application>
    <span class="tuile-icone"><?= c_icone('telephone') ?></span><div><strong>Application</strong><span class="discret" data-application-etat>Installez le site sur votre téléphone : une icône, et vous restez connecté.</span>
      <span class="petit" data-application-ios hidden>Sur iPhone : touchez <strong>Partager</strong> (le carré avec une flèche), puis <strong>Sur l'écran d'accueil</strong>.</span>
      <span class="petit" data-application-autre hidden>Dans le menu du navigateur : <strong>Installer l'application</strong> ou <strong>Ajouter à l'écran d'accueil</strong>.</span></div>
    <button type="button" class="bouton bouton-secondaire" data-installer hidden>Installer</button>
  </li>
  <?php endif ?>
  <li>
    <span class="tuile-icone"><?= c_icone('horloge') ?></span><div><strong>Activité du compte</strong><span class="discret"><?= $membre['derniere_connexion'] ? 'Dernière connexion : ' . e(date('d/m/Y à H\\hi', strtotime($membre['derniere_connexion']))) : 'Connexions et modifications du compte' ?></span></div>
    <details class="reglage-action"><summary class="bouton bouton-secondaire">Voir</summary>
      <div class="activite">
        <?= partial('historique', ['historique' => $historique ?? [], 'cible_id' => $membre['id']]) ?>
        <p class="petit">Une ligne que vous ne reconnaissez pas ? Changez votre mot de passe et prévenez l'association.</p>
      </div>
    </details>
  </li>
</ul>
</section>
<?php if ($tuiles): ?>
<section class="compte-section" id="administration">
<h2>Administration du site</h2>
<ul class="tuiles">
  <?php foreach ($tuiles as [$icone, $titre, $aide, $lien, $pastille]): ?>
  <li><a href="<?= e(url($lien)) ?>"><span class="tuile-icone"><?= c_icone($icone) ?></span><span class="tuile-texte"><strong><?= e($titre) ?></strong><span class="discret"><?= e($aide) ?></span></span><?php if ($pastille !== ''): ?><span class="pastille"><?= e($pastille) ?></span><?php endif ?></a></li>
  <?php endforeach ?>
</ul>
</section>
<?php endif ?>
<?php if (is_admin($membre)): $version_site = boussole_version(); ?>
<p class="version-site discret">Boussole <strong><?= e($version_site['version']) ?></strong><?= $version_site['commit'] !== '' ? ' · commit ' . e($version_site['commit']) : '' ?><?= $version_site['deploye_le'] !== '' ? ' · déployée le ' . e(date('d/m/Y à H\hi', strtotime($version_site['deploye_le']))) : '' ?></p>
<?php endif ?>
