<?php
$categories = categories_publiques();
$diapos = photos_emplacement('carrousel', 3);
$nombre = max(1, count($diapos));
// La petite arche montre toujours la photo suivante.
$carrousel = function (int $decalage) use ($diapos, $nombre): string {
    if ($diapos === []) {
        return '<div class="diapo visible">' . spirale(72) . '</div>';
    }
    $html = '';
    foreach ($diapos as $i => $p) {
        $html .= '<div class="diapo' . ($i === $decalage % $nombre ? ' visible' : '') . "\" data-rang=\"$i\">" . photo($p, $decalage ? '' : 'Mims Délices', '', $i === $decalage ? 'fetchpriority="high"' : 'loading="lazy"') . '</div>';
    }
    return $html;
};
?>
<main id="contenu">
<section class="heros">
<div class="heros-texte"><?= titre('h1', t('accueil.titre'), 'titre-accueil') ?>
<p class="heros-sous-titre"><?= txt('accueil.sous_titre') ?></p><span class="regle" aria-hidden="true"></span>
<p class="heros-intro"><?php foreach (t('accueil.intro') as $ligne) echo '<span>', mettre_en_forme($ligne), '</span> ' ?></p></div>
<div class="carrousel" data-carrousel role="group" aria-label="<?= e(t('accueil.carrousel')) ?>">
<div class="arches"><div class="arche-grande"><?= $carrousel(0) ?></div><div class="arche-petite" aria-hidden="true"><?= $carrousel(1) ?></div></div>
<div class="points"><?php if ($nombre > 1) for ($i = 0; $i < $nombre; $i++): ?><button type="button" data-aller="<?= $i ?>" aria-label="<?= e(t('accueil.photo')) ?> <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span></span></button><?php endfor ?></div>
</div>
</section>
<section class="categories-titre">
<h2><?= txt('accueil.categories') ?></h2><p><?= txt('accueil.categories_sous_titre') ?></p>
<input type="search" id="recherche" autocomplete="off" aria-label="<?= e(t('accueil.recherche')) ?>" placeholder="<?= e(t('accueil.recherche')) ?>" data-court="<?= e(t('accueil.recherche_court')) ?>">
</section>
</main>
</div>
<section class="categories">
<p class="aucune" id="aucune" role="status" hidden><?= txt('accueil.aucune') ?></p>
<div class="grille">
<?php foreach ($categories as $c):
    $mots = implode(' ', array_map(fn (array $x): string => "$x[nom_fr] $x[nom_he] $x[nom_en]", [$c, ...$c['sous']])); ?>
<button type="button" class="carte" data-ouvrir="cat-<?= e($c['slug']) ?>" data-mots="<?= e($mots) ?>" aria-haspopup="dialog"><span class="carte-volume"><span class="carte-photo"><?= $c['couverture'] ? photo($c['couverture'], '', 'petite') : spirale(64) ?><span class="carte-relief"></span></span><span class="carte-nom"><?= e(nom($c)) ?></span></span></button>
<?php endforeach ?>
</div>
</section>
<?php foreach ($categories as $c):
    $onglets = $c['sous'] ?: [$c];
    if ($c['sous']) {
        $onglets[0]['photos'] = [...$c['photos'], ...$onglets[0]['photos']];
    }
    $id = 'cat-' . $c['slug']; ?>
<dialog id="<?= e($id) ?>" class="fenetre" aria-labelledby="<?= e($id) ?>-titre">
<div class="fenetre-panneau"><?= bouton_fermer() ?>
<h2 id="<?= e($id) ?>-titre"><?= e(nom($c)) ?></h2><span class="regle" aria-hidden="true"></span>
<?php if ($c['sous']): ?><div class="onglets"><?php foreach ($onglets as $i => $s): ?><button type="button" data-onglet="<?= $i ?>" aria-pressed="<?= $i ? 'false' : 'true' ?>"><?= e(nom($s)) ?></button><?php endforeach ?></div><?php endif ?>
<div class="zoom" hidden><button type="button" class="zoom-photo" data-reduire aria-label="<?= e(t('accueil.retour_photos')) ?>"><img alt=""></button><button type="button" class="zoom-retour" data-reduire><?= txt('accueil.retour_photos') ?></button></div>
<div class="photos">
<?php foreach ($onglets as $i => $s): $titrePhotos = $s === $c ? nom($c) : nom($c) . ' – ' . nom($s); ?>
<div class="photos-grille" data-panneau="<?= $i ?>"<?= $i ? ' hidden' : '' ?>>
<?php foreach ($s['photos'] as $k => $p): ?><button type="button" class="case" data-zoom="<?= e(media($p['fichier'])) ?>" aria-label="<?= e(t('accueil.agrandir') . ' ' . ($k + 1)) ?>"><?= photo($p, $titrePhotos, $k ? 'petite' : '') ?></button><?php endforeach ?>
<?php for ($k = count($s['photos']); $k < 5; $k++): ?><div class="case vide"><?= spirale(44) ?><?php if ($k === 0): ?><span class="cache"><?= txt('accueil.bientot') ?></span><?php endif ?></div><?php endfor ?>
</div>
<?php endforeach ?>
</div>
</div>
</dialog>
<?php endforeach ?>
