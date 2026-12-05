<h1>Administration</h1>
<section class="compte-section" id="administration">
<ul class="tuiles">
  <?php foreach ($tuiles as [$icone, $titre, $aide, $lien, $pastille]): ?>
  <li><a href="<?= e(url($lien)) ?>"><span class="tuile-icone"><?= c_icone($icone) ?></span><span class="tuile-texte"><strong><?= e($titre) ?></strong><span class="discret"><?= e($aide) ?></span></span><?php if ($pastille !== ''): ?><span class="pastille"><?= e($pastille) ?></span><?php endif ?></a></li>
  <?php endforeach ?>
</ul>
</section>
<?php if (is_admin($membre)): $version_site = boussole_version(); ?>
<p class="version-site discret">Boussole <strong><?= e($version_site['version']) ?></strong><?= $version_site['commit'] !== '' ? ' · commit ' . e($version_site['commit']) : '' ?><?= $version_site['deploye_le'] !== '' ? ' · déployée le ' . e(date('d/m/Y à H\hi', strtotime($version_site['deploye_le']))) : '' ?></p>
<?php endif ?>
