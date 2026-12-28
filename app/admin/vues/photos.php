<h1>Photos</h1>
<form method="get" data-auto>
<label for="lieu">Catégorie</label><select id="lieu" name="lieu"><?php foreach ($principales as $c): ?><option value="<?= $c['id'] ?>"<?= (string) $c['id'] === $lieu ? ' selected' : '' ?>><?= e($c['nom_fr']) ?></option><?php endforeach ?><optgroup label="Autres endroits du site"><?php foreach (EMPLACEMENTS as $cle => $nom): ?><option value="<?= $cle ?>"<?= $cle === $lieu ? ' selected' : '' ?>><?= e($nom) ?></option><?php endforeach ?></optgroup></select>
<?php if ($sous): ?><label for="sous">Sous-catégorie</label><select id="sous" name="sous"><?php foreach ($sous as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $s['id'] === $id ? ' selected' : '' ?>><?= e($s['nom_fr']) ?></option><?php endforeach ?></select><?php endif ?>
<noscript><button type="submit" class="bouton clair">Afficher</button></noscript>
</form>
<?php $caches = champ_csrf() . '<input type="hidden" name="lieu" value="' . e($lieu) . '">' . ($sous ? "<input type=\"hidden\" name=\"sous\" value=\"$id\">" : ''); ?>
<form method="post" enctype="multipart/form-data" class="ajout" data-photos><?= $caches ?><input type="hidden" name="action" value="ajouter">
<label class="bouton" for="fichiers"><span>Ajouter des photos</span><input id="fichiers" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"></label>
<noscript><button type="submit" class="bouton clair">Envoyer</button></noscript>
<p class="aide" data-etat role="status">Plusieurs à la fois : jpg, png ou webp</p>
</form>
<?php if ($emplacement === 'carrousel'): ?><p class="aide">Le site montre les 3 premières photos.</p><?php elseif ($emplacement === 'a-propos'): ?><p class="aide">Le site montre la première photo.</p><?php endif ?>
<?php if (!$photos): ?><p>Aucune photo ici pour le moment.</p><?php endif ?>
<div class="photos"><?php foreach ($photos as $i => $p): ?><div>
<img src="<?= e(media($p['fichier'], 'petite')) ?>" alt="Photo <?= $i + 1 ?>" loading="lazy">
<form method="post"><?= $caches ?><input type="hidden" name="photo" value="<?= $p['id'] ?>">
<?php if ($emplacement !== 'galerie'): ?><?php if ($i === 0): ?><strong>Première</strong><?php else: ?><button type="submit" name="action" value="premiere" class="lien">En premier</button><?php endif ?>
<?php elseif ((int) $p['id'] === $couverture): ?><strong>Couverture</strong><?php else: ?><button type="submit" name="action" value="couverture" class="lien">Couverture</button><?php endif ?>
<button type="submit" name="action" value="supprimer" class="lien" data-confirmer="Supprimer cette photo ?" aria-label="Supprimer la photo <?= $i + 1 ?>">Supprimer</button></form>
</div><?php endforeach ?></div>
