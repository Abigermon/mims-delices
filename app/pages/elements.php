<?php
declare(strict_types=1);

function spirale(int $taille): string
{
    return "<svg class=\"spirale\" aria-hidden=\"true\" width=\"$taille\" height=\"$taille\" viewBox=\"0 0 48 48\"><path d=\"M24 25c-2-1-1-4 2-4 4 0 6 4 4 8-3 5-11 5-14-1-4-8 3-17 12-16 11 1 17 13 11 23-7 11-24 11-31-1\"/></svg>";
}

function croix(int $taille = 18): string
{
    $b = $taille - 1;
    return "<svg aria-hidden=\"true\" width=\"$taille\" height=\"$taille\"><path d=\"M1 1L$b {$b}M$b 1L1 $b\"/></svg>";
}

/** Titre sur une ou plusieurs lignes, jamais coupé : --n sert à réduire la taille sur téléphone. */
function titre(string $balise, array $lignes, string $classe = ''): string
{
    $n = max(array_map('mb_strlen', $lignes));
    $html = implode('', array_map(fn (string $l): string => '<span>' . mettre_en_forme($l) . '</span>', $lignes));
    return "<$balise class=\"titre $classe\" style=\"--n:$n\">$html</$balise>";
}

function entete_page(array $lignes, string $sousTitre = '', string $classe = ''): string
{
    return titre('h1', $lignes, $classe) . '<span class="regle" aria-hidden="true"></span>'
        . ($sousTitre === '' ? '' : '<p class="sous-titre">' . mettre_en_forme($sousTitre) . '</p>');
}

function intertitre(string $titre, string $sousTitre = '', string $classe = ''): string
{
    return titre('h2', [$titre], $classe) . ($sousTitre === '' ? '' : "<p class=\"sous-intertitre $classe\">" . mettre_en_forme($sousTitre) . '</p>');
}

function paragraphes(array $textes): string
{
    return implode('', array_map(fn (string $p): string => '<p class="texte">' . mettre_en_forme($p) . '</p>', $textes));
}

function bouton_whatsapp(string $classe = ''): string
{
    return '<a class="bouton ' . $classe . '" href="' . LIEN_WHATSAPP . '" target="_blank" rel="noopener">' . txt('commun.whatsapp') . '</a>';
}

function photo(array $p, string $alt, string $taille = '', string $attributs = 'loading="lazy"'): string
{
    return '<img src="' . e(media($p['fichier'], $taille)) . '" width="' . (int) $p['largeur'] . '" height="' . (int) $p['hauteur'] . '" alt="' . e($alt) . "\" $attributs>";
}

function liens_langues(string $page): string
{
    $page = in_array($page, PAGES, true) ? $page : 'accueil';
    $html = '';
    foreach (['fr' => 'FR', 'he' => 'עב', 'en' => 'EN'] as $code => $nom) {
        $html .= '<a href="' . e(lien($page, $code)) . "\" hreflang=\"$code\" lang=\"$code\"" . ($code === langue() ? ' aria-current="true"' : '') . ' aria-label="' . e(t('langue', $code)) . "\">$nom</a>";
    }
    return '<div class="langues" role="group" aria-label="' . e(t('commun.langues')) . "\">$html</div>";
}

function lien_menu(string $cible, string $page): string
{
    return '<a href="' . e(lien($cible)) . '"' . ($cible === $page ? ' aria-current="page"' : '') . '>' . txt("nav.$cible") . '</a>';
}

function bouton_fermer(): string
{
    return '<button type="button" class="fermer" data-fermer autofocus aria-label="' . e(t('commun.fermer')) . '">' . croix() . '</button>';
}
