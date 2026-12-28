<?php
$tarifs = tarifs();
$valeur = function (mixed $v, string $type): string {
    if ($v === null || $v === '') {
        return '–';
    }
    return $type === 'prix' ? e(prix($v)) : '<bdi dir="ltr">' . e($v) . '</bdi>';
};
$notes = function (array $g): string {
    $html = '';
    foreach ($g['notes'] as $n) {
        $titre = nom($n, 'titre');
        $html .= $titre === '' ? '<p class="note">' . e(nom($n, 'texte')) . '</p>' : '<p class="parfums"><strong>' . e($titre) . '</strong>' . (langue() === 'fr' ? ' : ' : ': ') . e(nom($n, 'texte')) . '</p>';
    }
    return $html;
};
// Deux colonnes : liste à pointillés. Davantage : tableau.
$groupe = function (string $rubrique, string $cle) use ($tarifs, $valeur, $notes): string {
    $g = $tarifs[$rubrique][$cle] ?? null;
    if (!$g || !$g['lignes']) {
        return '';
    }
    $titre = nom($g, 'titre');
    $html = '<div class="groupe">' . ($titre === '' ? '' : '<h3>' . e($titre) . '</h3>');
    if (count($g['colonnes']) === 2) {
        $html .= '<ul class="prix-liste">';
        foreach ($g['lignes'] as $l) {
            $html .= '<li><span>' . e(nom($l)) . '</span><span class="points-prix" aria-hidden="true"></span><span class="prix">' . $valeur($l['valeurs'][0] ?? null, $g['colonnes'][1]['type']) . '</span></li>';
        }
        $html .= '</ul>';
    } else {
        $html .= '<table class="prix-tableau colonnes-' . count($g['colonnes']) . ' tableau-' . e($cle) . '"><thead><tr>';
        foreach ($g['colonnes'] as $c) {
            $html .= '<th scope="col">' . e($c[langue()]) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($g['lignes'] as $l) {
            $html .= '<tr><th scope="row">' . e(nom($l)) . '</th>';
            foreach (array_slice($g['colonnes'], 1) as $i => $c) {
                $html .= "<td class=\"valeur-$c[type]\">" . $valeur($l['valeurs'][$i] ?? null, $c['type']) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
    }
    return $html . $notes($g) . '</div>';
};
// Mises en scène : [image, largeur, x, y, rotation], ou ['rond', diamètre, x, y]. Mêmes mesures que les maquettes.
$scenes = [
    'gateaux' => ['ordi' => [760, [['rond', 380, -40, 96], ['gateau-macarons', 310, 16, 0], ['gateau-rose', 250, -104, 306], ['gateau-vert', 290, 64, 470]]],
        'tel' => [262, [['rond', 230, 56, 18], ['gateau-rose', 168, -8, 92], ['gateau-vert', 176, 180, 84], ['gateau-macarons', 186, 78, 0]]]],
    'tartes' => ['ordi' => [760, [['rond', 380, -40, 96], ['tarte-meringuee', 330, 0, 0], ['tarte-pommes', 290, -112, 296], ['tarte-chocolat', 290, 58, 500]]],
        'tel' => [262, [['rond', 230, 56, 14], ['tarte-pommes', 180, -14, 96], ['tarte-chocolat', 170, 186, 112], ['tarte-meringuee', 190, 76, 0]]]],
    'pieces' => ['ordi' => [1040, [['rond', 380, -60, 60], ['eclair', 350, -34, 0], ['chou', 178, -70, 322], ['tartelette', 190, 126, 420], ['rond', 300, -60, 690], ['opera', 176, -20, 640], ['eclair', 250, 60, 800, 14]]],
        'tel' => [262, [['rond', 220, 60, 16], ['eclair', 214, 64, 0], ['opera', 98, 12, 128], ['tartelette', 112, 122, 158], ['chou', 98, 238, 122]]]],
];
$scene = function (string $rubrique, string $ecran) use ($scenes): string {
    [$hauteur, $objets] = $scenes[$rubrique][$ecran];
    $html = "<div class=\"scene scene-$ecran\" style=\"height:{$hauteur}px\" aria-hidden=\"true\">";
    foreach ($objets as $o) {
        [$nom, $l, $x, $y] = $o;
        $style = "inset-inline-start:{$x}px;top:{$y}px;width:{$l}px;" . (isset($o[4]) ? "transform:rotate({$o[4]}deg);" : '');
        if ($nom === 'rond') {
            $html .= "<span class=\"rond\" style=\"{$style}height:{$l}px\"></span>";
        } else {
            [$li, $hi] = getimagesize(RACINE . "/public/assets/img/$nom.webp");
            $html .= '<img src="' . image("$nom.webp") . "\" width=\"$li\" height=\"$hi\" alt=\"\" loading=\"lazy\" style=\"$style\">";
        }
    }
    return $html . '</div>';
};
$plateau = fn (string $nom, int $cote): string => "<div class=\"plateau $nom\" aria-hidden=\"true\"><img src=\"" . image("$nom.webp") . "\" width=\"$cote\" height=\"$cote\" alt=\"\" loading=\"lazy\"></div>";
$vignettes = ['gateaux' => 'gateau-macarons', 'tartes' => 'tarte-meringuee', 'pieces' => 'eclair', 'receptions' => 'vignette-receptions', 'petit-dejeuner' => 'vignette-viennoiseries'];
?>
<main id="contenu">
<section class="tete-tarifs"><?= entete_page(t('tarifs.titre'), t('tarifs.mention'), 'cap-56') ?></section>
<nav class="rubriques" aria-label="<?= e(t('tarifs.rubriques')) ?>"><div><?php foreach (array_keys(RUBRIQUES) as $i => $r): ?><button type="button" data-rubrique="<?= $r ?>" aria-pressed="<?= $i ? 'false' : 'true' ?>"><?= e(RUBRIQUES[$r][langue()]) ?></button><?php endforeach ?></div></nav>
<div class="tarifs">
<?php foreach (RUBRIQUES as $r => $noms): $premier = $r === 'gateaux'; $nom = e($noms[langue()]); ?>
<section class="rubrique<?= $premier ? ' ouverte' : '' ?>" id="<?= $r ?>">
<h2 class="depliant"><button type="button" aria-expanded="<?= $premier ? 'true' : 'false' ?>" aria-controls="<?= $r ?>-contenu"><span class="vignette <?= str_starts_with($vignettes[$r], 'vignette') ? 'ronde' : '' ?>"><img src="<?= image($vignettes[$r] . '.webp') ?>" alt="" width="62" height="56"></span><span class="depliant-nom"><?= $nom ?></span><svg aria-hidden="true" width="20" height="20"><path d="M1 10h18"/><path class="plus" d="M10 1v18"/></svg></button></h2>
<div class="rubrique-contenu contenu-<?= $r ?>" id="<?= $r ?>-contenu">
<?php if (isset($scenes[$r])): ?>
<div class="colonne-scene"><h2 class="cursive"><?= $nom ?></h2><?= $scene($r, 'ordi') . $scene($r, 'tel') ?></div>
<div class="colonne-prix"><?php
    if ($r === 'gateaux') {
        echo $groupe($r, 'gateaux'), '<div class="etroit">', $groupe($r, 'gateaux-rectangulaires'), '</div>';
    } elseif ($r === 'tartes') {
        echo $groupe($r, 'tartes'), '<div class="grille-prix ecart">', $groupe($r, 'tartes-rectangulaires'), $groupe($r, 'number-cake'), '</div>';
    } else {
        echo '<div class="grille-prix">', implode('', array_map(fn (string $cle): string => $groupe($r, $cle), array_keys($tarifs[$r]))), '</div>';
    } ?></div>
<?php elseif ($r === 'receptions'): ?>
<div class="reception sale"><div><h2 class="cursive"><?= $nom ?></h2><?= $groupe($r, 'petits-fours-sales') ?></div><?= $plateau('plateau-sale', 740) ?></div>
<div class="reception sucre"><?= $plateau('plateau-sucre', 960) ?><div><?= $groupe($r, 'petits-fours-sucres') . $groupe($r, 'beignets') ?></div></div>
<?php else: ?>
<div class="matin"><h2 class="cursive"><?= $nom ?></h2><img src="<?= image('plateau-viennoiseries.webp') ?>" width="1866" height="1088" alt="" loading="lazy"></div>
<div class="grille-prix"><?= $groupe($r, 'mini-viennoiseries') . $groupe($r, 'biscuits') ?></div>
<?php endif ?>
</div>
</section>
<?php endforeach ?>
</div>
<div class="tarifs-commande"><?= bouton_whatsapp() ?></div>
</main>
