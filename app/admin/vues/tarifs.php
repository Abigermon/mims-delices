<?php
$ligne = function (string $champ, array $g, array $l): void {
    $valeurs = array_slice($g['colonnes'], 1);
    $quoi = ($l['nom_fr'] ?? '') ?: 'nouvelle ligne'; ?>
<li class="tarif<?= count($valeurs) > 1 ? ' plusieurs' : '' ?>">
<input class="tarif-nom" name="<?= $champ ?>[fr]" aria-label="Nom" maxlength="160" value="<?= e($l['nom_fr'] ?? '') ?>">
<?php foreach ($valeurs as $i => $c): $v = $l['valeurs'][$i] ?? ''; $estPrix = $c['type'] === 'prix'; ?>
<label class="tarif-valeur"><?php if (count($valeurs) > 1): ?><span><?= e($c['fr']) ?></span><?php endif ?><span><input name="<?= $champ ?>[v][<?= $i ?>]" maxlength="20" <?= $estPrix ? 'inputmode="decimal"' : '' ?> aria-label="<?= e($c['fr'] . ' : ' . $quoi) ?>" value="<?= e($estPrix ? str_replace('.', ',', (string) $v) : (string) $v) ?>"><?= $estPrix ? ' ₪' : '' ?></span></label>
<?php endforeach ?>
<label class="retirer"><input type="checkbox" name="<?= $champ ?>[retirer]" value="1"<?= !empty($l['retirer']) ? ' checked' : '' ?>><span class="non">Retirer</span><span class="oui">Annuler</span></label>
<details><summary>Hébreu et anglais</summary><input name="<?= $champ ?>[he]" aria-label="Nom en hébreu" dir="rtl" lang="he" maxlength="160" value="<?= e($l['nom_he'] ?? '') ?>"><input name="<?= $champ ?>[en]" aria-label="Nom en anglais" maxlength="160" value="<?= e($l['nom_en'] ?? '') ?>"></details>
</li>
<?php }; ?>
<h1>Tarifs</h1>
<form method="get" data-auto><label for="rubrique">Rubrique</label><select id="rubrique" name="rubrique"><?php foreach (RUBRIQUES as $cle => $noms): ?><option value="<?= $cle ?>"<?= $cle === $rubrique ? ' selected' : '' ?>><?= e($noms['fr']) ?></option><?php endforeach ?></select><noscript><button type="submit" class="bouton clair">Afficher</button></noscript></form>
<form method="post" data-garder><?= champ_csrf() ?><input type="hidden" name="rubrique" value="<?= e($rubrique) ?>">
<?php foreach ($groupes as $g): ?>
<section data-groupe><h2><?= e($g['titre_fr'] ?: RUBRIQUES[$rubrique]['fr']) ?></h2>
<ul class="tarifs"><?php foreach ($g['lignes'] as $l) $ligne("lignes[$l[id]]", $g, $l); foreach ($g['nouvelles'] ?? [] as $i => $l) $ligne("nouvelles[$g[id]][$i]", $g, $l) ?></ul>
<template><?php $ligne("nouvelles[$g[id]][__N__]", $g, []) ?></template>
<button type="button" class="bouton clair" data-ajouter>Ajouter une ligne</button>
<?php if ($g['notes']): ?><details class="notes"><summary>Parfums et précisions</summary><?php foreach ($g['notes'] as $n): ?><fieldset><legend><?= e($n['titre_fr'] ?: 'Précision') ?></legend><?php foreach (['fr' => 'Français', 'he' => 'Hébreu', 'en' => 'Anglais'] as $x => $nom): ?><label for="note-<?= "$n[id]-$x" ?>"><?= $nom ?></label><textarea id="note-<?= "$n[id]-$x" ?>" name="notes[<?= $n['id'] ?>][<?= $x ?>]" rows="3" maxlength="2000"<?= $x === 'he' ? ' dir="rtl" lang="he"' : '' ?>><?= e($n["texte_$x"]) ?></textarea><?php endforeach ?></fieldset><?php endforeach ?></details><?php endif ?>
</section>
<?php endforeach ?>
<div class="enregistrer"><button type="submit" class="bouton">Enregistrer</button></div>
</form>
