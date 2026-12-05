<h1>Membres</h1>
<?php if ($en_attente): $nb = count($en_attente); ?>
<section class="statut-inscription statut-a-regler bloc-attente" aria-labelledby="titre-attente">
  <div class="membres-tete">
    <h2 id="titre-attente"><?= e(pluriel($nb, 'adhésion à valider', 'adhésions à valider')) ?></h2>
    <?php if ($nb > 5): ?><input type="search" class="filtre" data-filtre="#liste-attente" placeholder="Chercher un nom ou un e-mail" aria-label="Chercher une adhésion par nom ou e-mail"><?php endif ?>
  </div>
  <p class="petit">Payées par des personnes sans compte : elles n'ont pas accès au site. Valider leur ouvre l'accès et leur envoie un e-mail de bienvenue.</p>
  <form method="post" action="<?= e(url('/admin/adhesions/validation-groupee')) ?>" id="validation-groupee" class="attente-outils" data-attente="Validation en cours, un e-mail par personne : ne fermez pas la page."><?= csrf_field() ?>
    <label class="case"><input type="checkbox" data-tout-cocher="#liste-attente"> Tout cocher</label>
    <button type="submit" class="bouton bouton-principal" data-cochees="#liste-attente">Valider les adhésions cochées</button>
  </form>
  <ul class="liste-attente" id="liste-attente" data-replier="10">
    <?php foreach ($en_attente as $m): $nom = membre_nom($m); ?>
    <li data-texte="<?= e(mb_strtolower($nom . ' ' . $m['email'])) ?>">
      <input type="checkbox" name="ids[]" value="<?= (int) $m['id'] ?>" form="validation-groupee" aria-label="Cocher <?= e($nom) ?>">
      <span class="att-ident"><strong><?= e($nom) ?></strong><span><?= e($m['email']) ?></span>
        <?php if (!empty($m['homonyme'])): $h = $m['homonyme']; ?><span class="homonyme<?= $h['niveau'] === 'proche' ? ' homonyme-proche' : '' ?>"><?= $h['niveau'] === 'sur' ? 'Déjà membre ?' : 'Nom proche, à vérifier :' ?> <?= e(membre_nom($h['membre'])) ?><?= $h['membre']['email'] !== $m['email'] ? ' (' . e($h['membre']['email']) . ')' : '' ?></span><?php endif ?></span>
      <span class="att-date"><?= $m['paye_le'] ? 'payé le ' . e(date('d/m/Y', strtotime($m['paye_le']))) : '' ?></span>
      <span class="att-actions">
        <form method="post" action="<?= e(url('/admin/membres/' . (int) $m['id'] . '/validation')) ?>"><?= csrf_field() ?><input type="hidden" name="decision" value="valider"><button type="submit" class="bouton bouton-principal">Valider</button></form>
        <form method="post" action="<?= e(url('/admin/membres/' . (int) $m['id'] . '/validation')) ?>"><?= csrf_field() ?><input type="hidden" name="decision" value="refuser"><button type="submit" class="lien-bouton lien-refus" data-confirmer="Refuser l'adhésion de <?= e($nom) ?> ? Le compte sera supprimé.">Refuser</button></form>
      </span>
    </li>
    <?php endforeach ?>
  </ul>
</section>
<?php endif ?>
<details><summary>Ajouter un membre</summary>
<form method="post" action="<?= e(url('/admin/membres')) ?>" class="formulaire">
  <?= csrf_field() ?>
  <?= c_champ('email', 'E-mail', ['type' => 'email', 'requis' => true]) ?>
  <?= c_champ('prenom', 'Prénom', ['max' => 100]) ?>
  <?= c_champ('nom', 'Nom', ['max' => 100]) ?>
  <?= c_champ('type_membre_id', 'Type de membre', ['type' => 'select', 'choix' => ['' => '—'] + array_column($types, 'libelle', 'id')]) ?>
  <button type="submit" class="bouton bouton-principal">Ajouter</button>
</form>
</details>

<div class="membres-tete">
  <h2><?= count($membres) ?> membre<?= count($membres) > 1 ? 's' : '' ?></h2>
  <input type="search" class="filtre" data-filtre="#liste-membres" placeholder="Rechercher un nom ou un e-mail" aria-label="Rechercher un membre">
</div>
<?php if ($jamais > 0): ?>
<form method="post" action="<?= e(url('/admin/membres/inviter')) ?>" class="bandeau-invitation">
  <?= csrf_field() ?>
  <p><strong><?= pluriel((int) $jamais, 'membre') ?></strong> <?= $jamais > 1 ? 'ne se sont' : 'ne s\'est' ?> encore jamais <?= $jamais > 1 ? 'connectés' : 'connecté' ?>.</p>
  <button type="submit" class="bouton bouton-secondaire" data-confirmer="Envoyer l'invitation de bienvenue <?= $jamais > 1 ? 'aux ' . pluriel((int) $jamais, 'membre') . ' qui ne se sont jamais connectés' : 'au membre qui ne s\'est jamais connecté' ?> ?">Envoyer l'invitation de bienvenue</button>
</form>
<?php endif ?>
<ul class="liste-membres" id="liste-membres">
<?php foreach ($membres as $m): $droits = member_rights($m['id']);
    $initiales = mb_strtoupper(mb_substr(trim((string) $m['prenom']), 0, 1) . mb_substr(trim((string) $m['nom']), 0, 1)) ?: mb_strtoupper(mb_substr($m['email'], 0, 1)); ?>
<li data-texte="<?= e(mb_strtolower(membre_nom($m) . ' ' . $m['email'])) ?>"><details class="fiche-membre<?= $m['actif'] ? '' : ' inactif' ?>">
  <summary><span class="initiales" aria-hidden="true"><?= e($initiales) ?></span>
    <span class="ident"><strong><?= e(membre_nom($m)) ?></strong><span class="discret"><?= e($m['email']) ?></span></span>
    <span class="etiquettes">
      <?php foreach ($droits as $d): ?><span class="badge badge-droit"><?= e(DROITS[$d]) ?></span><?php endforeach ?>
      <?php if (annotepage_actif($m)): ?><span class="badge">Relecture</span><?php endif ?>
      <?php if ($m['type_libelle']): ?><span class="badge"><?= e($m['type_libelle']) ?></span><?php endif ?>
      <?php if (!$m['actif']): ?><span class="badge badge-alerte">Compte inactif</span>
      <?php elseif ($m['derniere_connexion']): ?><span class="badge badge-echeance">Vu le <?= e(date('d/m/Y', strtotime($m['derniere_connexion']))) ?></span>
      <?php else: ?><span class="badge badge-attention">Aucune connexion</span><?php endif ?>
    </span></summary>
  <div class="fiche-contenu">
  <form method="post" action="<?= e(url('/admin/membres/' . (int) $m['id'])) ?>" class="formulaire">
    <?= csrf_field() ?>
    <p class="discret"><?= e($m['email']) ?> · dernière connexion : <?= e($m['derniere_connexion'] ? date('d/m/Y', strtotime($m['derniere_connexion'])) : 'jamais') ?><?= $m['invite_le'] ? ' · invité le ' . e(date('d/m/Y', strtotime($m['invite_le']))) : '' ?></p>
    <?= c_champ('email', 'E-mail (sert à se connecter)', ['type' => 'email', 'valeur' => $m['email'], 'requis' => true]) ?>
    <?= c_champ('prenom', 'Prénom', ['valeur' => $m['prenom'], 'max' => 100]) ?>
    <?= c_champ('nom', 'Nom', ['valeur' => $m['nom'], 'max' => 100]) ?>
    <?= c_champ('type_membre_id', 'Type de membre', ['type' => 'select', 'valeur' => (string) $m['type_membre_id'], 'choix' => ['' => '—'] + array_column($types, 'libelle', 'id')]) ?>
    <label class="case"><input type="checkbox" name="actif" value="1"<?= $m['actif'] ? ' checked' : '' ?>> Compte actif</label>
    <?php if (is_admin($gestionnaire) && (int) $m['id'] !== (int) $gestionnaire['id']): ?>
    <label class="case"><input type="checkbox" name="compte_demo" value="1"<?= !empty($m['compte_demo']) ? ' checked' : '' ?>> Compte de démonstration : mot de passe fixé ici, que ses utilisateurs ne peuvent pas changer</label>
    <?= c_champ('mot_de_passe_demo', 'Mot de passe de démonstration', ['type' => 'text', 'aide' => 'Seulement si la case ci-dessus est cochée. Laisser vide pour garder l\'actuel ; 8 caractères au moins.']) ?>
    <?php endif ?>
    <?php if (is_admin($gestionnaire)): ?>
    <fieldset><legend>Droits de gestion du site (double authentification obligatoire)</legend>
      <p class="petit">Laisser vide pour un membre simple. Ces cases donnent accès à la gestion, pas au statut de membre.</p>
      <?php foreach (DROITS as $cle => $libelle): ?>
      <label class="case"><input type="checkbox" name="droits[]" value="<?= e($cle) ?>"<?= in_array($cle, $droits, true) ? ' checked' : '' ?>> <?= e($libelle) ?></label>
      <?php endforeach ?>
    </fieldset>
    <label class="case"><input type="checkbox" name="annotepage" value="1"<?= annotepage_actif($m) ? ' checked' : '' ?>> Peut annoter le site (relecture avec annotepage)</label>
    <?php endif ?>
    <button type="submit" class="bouton bouton-secondaire">Enregistrer</button>
  </form>
  <?php if ($m['actif']): ?>
  <form method="post" action="<?= e(url('/admin/membres/inviter')) ?>"><?= csrf_field() ?><input type="hidden" name="membre_id" value="<?= (int) $m['id'] ?>">
    <button type="submit" class="lien-bouton"><?= $m['invite_le'] ? "Renvoyer l'invitation de bienvenue" : "Envoyer l'invitation de bienvenue" ?></button></form>
  <?php endif ?>
  <?php if (is_admin($gestionnaire)): ?><p><a href="<?= e(url('/admin/membres/' . (int) $m['id'] . '/historique')) ?>">Historique du compte</a></p><?php endif ?>
  <?php if (is_admin($gestionnaire) && (int) $m['id'] !== (int) $gestionnaire['id']): ?>
  <?php if (empty($m['compte_demo'])): ?><form method="post" action="<?= e(url('/admin/membres/' . (int) $m['id'] . '/mot-de-passe-provisoire')) ?>"><?= csrf_field() ?>
    <button type="submit" class="lien-bouton" data-confirmer="Donner un mot de passe provisoire à <?= e(membre_nom($m)) ?> ? Son mot de passe actuel ne marchera plus ; il devra en choisir un à sa prochaine connexion.">Mot de passe provisoire<?= $m['mot_de_passe_provisoire'] ? ' (déjà donné, pas encore changé)' : '' ?></button></form><?php endif ?>
  <form method="post" action="<?= e(url('/admin/membres/' . (int) $m['id'] . '/effacer')) ?>"><?= csrf_field() ?>
    <button type="submit" class="lien-bouton lien-danger" data-confirmer="Effacer définitivement <?= e(membre_nom($m)) ?> ? Son compte, ses cotisations, ses inscriptions et ses clés disparaissent, et son nom est retiré du journal. Pour suspendre seulement l'accès, décochez « Compte actif ».">Effacer définitivement ce membre</button></form>
  <?php endif ?>
  </div>
</details></li>
<?php endforeach ?>
</ul>

<?php if (is_admin($gestionnaire)): ?>
<section class="separe">
  <h2>Types de membres</h2>
  <ul class="liste"><?php foreach ($types as $type): ?>
    <li><?= e($type['libelle']) ?>
      <form method="post" action="<?= e(url('/admin/types-membre/' . (int) $type['id'] . '/supprimer')) ?>" class="en-ligne"><?= csrf_field() ?><button type="submit" class="lien-bouton" data-confirmer="Retirer le type « <?= e($type['libelle']) ?> » ? Les membres concernés resteront, sans type." aria-label="Retirer <?= e($type['libelle']) ?>">retirer</button></form></li>
  <?php endforeach ?></ul>
  <form method="post" action="<?= e(url('/admin/types-membre')) ?>" class="en-ligne">
    <?= csrf_field() ?>
    <input type="text" name="libelle" maxlength="100" aria-label="Nouveau type de membre" placeholder="Ex. membre d'honneur">
    <button type="submit" class="bouton bouton-secondaire">Ajouter</button>
  </form>
</section>
<?php endif ?>
