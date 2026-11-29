<?php
$empechement = maj_empechement();
$installee = maj_version_installee();
$derniere = $empechement === null ? maj_derniere() : null;
$proposee = maj_proposee();
[$etat, $resultat] = array_pad(explode('|', (string) setting('maj_resultat', ''), 2), 2, '');
?>
<h1>Mises à jour</h1>
<p>Version installée : <strong><?= e(maj_libelle($installee)) ?></strong><?= $installee === null ? ' <span class="petit discret">(site envoyé par FTP ou par git)</span>' : '' ?></p>
<?php if ($empechement !== null): ?>
  <?= c_alerte('info', $empechement) ?>
<?php else: ?>
  <p>Dernière version (<?= e(MAJ_CANAUX[maj_canal()]) ?>) : <strong><?= e(maj_libelle($derniere)) ?></strong>
    <span class="petit discret">· vérifiée le <?= e(date('d/m/Y à H\hi', (int) setting('maj_verifiee_le', '0'))) ?></span></p>
  <?php if ($proposee !== null): ?>
    <form method="post" action="<?= e(url('/admin/mises-a-jour')) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="installer">
      <p class="petit">Le site télécharge <?= e(maj_libelle($proposee)) ?>, <?= maj_canal_de($proposee) === 'main' ? 'vérifie son empreinte, ' : '' ?>remplace son code (la configuration, les images et les fichiers déposés ne sont pas touchés), garde l'ancien code dans stockage/mises-a-jour, puis met à jour la base de données. En cas d'échec, l'ancienne version reste en place.</p>
      <button type="submit" class="bouton bouton-principal" data-confirmer="Installer <?= e(maj_libelle($proposee)) ?> maintenant ?">Mettre à jour</button>
    </form>
  <?php elseif ($derniere !== null): ?>
    <?= c_alerte('succes', 'Boussole est à jour.') ?>
  <?php endif ?>
  <form method="post" action="<?= e(url('/admin/mises-a-jour')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="verifier">
    <button type="submit" class="bouton bouton-secondaire">Vérifier maintenant</button>
  </form>
<?php endif ?>
<?php if ($resultat !== ''): ?><h2>Dernière mise à jour</h2><?= c_alerte($etat === 'ok' ? 'succes' : 'erreur', $resultat) ?><?php endif ?>
<?php if ($empechement === null): ?>
<form method="post" action="<?= e(url('/admin/mises-a-jour')) ?>" class="formulaire">
  <?= csrf_field() ?><input type="hidden" name="action" value="reglages">
  <fieldset>
    <legend>Réglages</legend>
    <?= c_champ('maj_mode', 'Installation', ['type' => 'select', 'valeur' => (string) setting('maj_mode', 'manuel'), 'choix' => [
        'manuel' => 'Manuelle : un e-mail aux administrateurs, puis le bouton « Mettre à jour »',
        'auto' => 'Automatique : installée dans la journée, un e-mail dit le résultat']]) ?>
    <?= c_champ('maj_canal', 'Canal', ['type' => 'select', 'valeur' => maj_canal(), 'choix' => MAJ_CANAUX,
        'aide' => 'Stable conseillé. Pré-version et développement : le code de la branche, plus récent mais moins éprouvé, sans empreinte publiée à vérifier (seule la connexion HTTPS à GitHub le garantit). Changer de canal se fait toujours avec le bouton.']) ?>
  </fieldset>
  <button type="submit" class="bouton bouton-principal">Enregistrer</button>
</form>
<?php endif ?>
