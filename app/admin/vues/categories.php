<?php
$fleche = fn (string $d): string => "<svg aria-hidden=\"true\" width=\"14\" height=\"9\"><path d=\"$d\"/></svg>";
$ligne = function (array $c) use ($nombres, $fleche): void { $n = (int) ($nombres[$c['id']] ?? 0); ?>
<li><span class="nom"><?= e($c['nom_fr']) ?><?php if ($n): ?><small><?= $n ?> sous-catégorie<?= $n > 1 ? 's' : '' ?></small><?php endif ?></span>
<form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button type="submit" name="action" value="monter" class="fleche" aria-label="Monter <?= e($c['nom_fr']) ?>"><?= $fleche('M1 8l6-6 6 6') ?></button><button type="submit" name="action" value="descendre" class="fleche" aria-label="Descendre <?= e($c['nom_fr']) ?>"><?= $fleche('M1 1l6 6 6-6') ?></button></form>
<a href="?modifier=<?= $c['id'] ?>" aria-label="Modifier <?= e($c['nom_fr']) ?>">Modifier</a></li>
<?php };
$principale = $choisie && $choisie['parent_id'] === null;
$enfants = $principale ? categories_soeurs((int) $choisie['id']) : [];
?>
<?php if ($choisie || $ajout): ?>
<h1><?= $choisie ? 'Modifier : ' . e($choisie['nom_fr']) : ($parentAjout ? 'Nouvelle sous-catégorie : ' . e($parentAjout['nom_fr']) : 'Nouvelle catégorie') ?></h1>
<form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= $choisie['id'] ?? '' ?>"><input type="hidden" name="parent" value="<?= $parentAjout['id'] ?? '' ?>">
<label for="nom_fr">Français</label><input id="nom_fr" name="nom_fr" maxlength="80" required value="<?= e($choisie['nom_fr'] ?? '') ?>">
<label for="nom_he">Hébreu</label><input id="nom_he" name="nom_he" maxlength="80" dir="rtl" lang="he" value="<?= e($choisie['nom_he'] ?? '') ?>">
<label for="nom_en">Anglais</label><input id="nom_en" name="nom_en" maxlength="80" value="<?= e($choisie['nom_en'] ?? '') ?>">
<div class="deux"><button type="submit" name="action" value="enregistrer" class="bouton">Enregistrer</button><?php if ($choisie && !$choisie['archivee']): ?><button type="submit" name="action" value="archiver" formnovalidate class="bouton clair">Archiver</button><?php endif ?></div>
</form>
<?php if ($principale): ?><h2>Sous-catégories</h2>
<?php if ($enfants): ?><ul class="liste"><?php array_map($ligne, $enfants) ?></ul><?php endif ?>
<a class="bouton clair" href="?ajouter=1&amp;parent=<?= $choisie['id'] ?>">Ajouter une sous-catégorie</a><?php endif ?>
<p><a href="<?= e(lien_admin('categories') . ($choisie && $choisie['parent_id'] ? '?modifier=' . $choisie['parent_id'] : '')) ?>">Retour à la liste</a></p>
<?php else: ?>
<h1>Catégories</h1>
<ul class="liste"><?php array_map($ligne, $liste) ?></ul>
<a class="bouton clair" href="?ajouter=1">Ajouter une catégorie</a>
<?php if ($archivees): ?><h2>Archives</h2>
<ul class="liste"><?php foreach ($archivees as $c): ?><li><span class="nom"><?= e($c['nom_fr']) ?><?php if ($c['mere']): ?><small><?= e($c['mere']) ?></small><?php endif ?></span><form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button type="submit" name="action" value="retablir" class="lien">Rétablir</button></form></li><?php endforeach ?></ul><?php endif ?>
<?php endif ?>
