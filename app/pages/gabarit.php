<?php
/** @var string $page @var string $contenu */
[$titre, $description] = t("meta.$page");
$existe = in_array($page, PAGES, true);
$menu = ['accueil', 'a-propos', 'livraison', 'tarifs', 'contact'];
$logo = '<img src="' . image('logo.webp') . '" width="180" height="187" alt="Mims Délices">';
$fiche = ['@context' => 'https://schema.org', '@type' => 'Bakery', 'name' => 'Mims Délices', 'url' => lien_absolu('accueil', 'fr'), 'telephone' => TELEPHONE, 'email' => COURRIEL_PUBLIC, 'sameAs' => [LIEN_INSTAGRAM]];
?>
<!doctype html>
<html lang="<?= langue() ?>" dir="<?= rtl() ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page === 'accueil' ? $titre : "$titre – Mims Délices") ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="#1F1712">
<?php if ($existe): ?>
<link rel="canonical" href="<?= e(lien_absolu($page)) ?>">
<?php foreach (LANGUES as $l): ?>
<link rel="alternate" hreflang="<?= $l ?>" href="<?= e(lien_absolu($page, $l)) ?>">
<?php endforeach ?>
<link rel="alternate" hreflang="x-default" href="<?= e(lien_absolu($page, 'fr')) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Mims Délices">
<meta property="og:title" content="<?= e($titre) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e(lien_absolu($page)) ?>">
<meta property="og:locale" content="<?= ['fr' => 'fr_FR', 'he' => 'he_IL', 'en' => 'en_US'][langue()] ?>">
<?php else: ?>
<meta name="robots" content="noindex">
<?php endif ?>
<link rel="icon" type="image/png" href="<?= image('icone.png') ?>">
<link rel="apple-touch-icon" href="<?= image('icone.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;1,400&amp;family=Frank+Ruhl+Libre:wght@400;500;600&amp;family=Great+Vibes&amp;family=Heebo:wght@400;500&amp;family=Jost:wght@400;500&amp;family=Playfair+Display:ital,wght@0,400;0,500;1,400&amp;display=swap">
<link rel="stylesheet" href="<?= fichier('css/site.css') ?>">
<script src="<?= fichier('js/site.js') ?>" defer></script>
<?php if ($page === 'accueil'): ?>
<script type="application/ld+json"><?= json_encode($fiche, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif ?>
</head>
<body class="page-<?= e($page) ?>">
<a class="evitement" href="#contenu"><?= txt('commun.aller_contenu') ?></a>
<?php if ($page === 'accueil'): ?><div><?php endif /* fermé après la recherche : l'en-tête reste collé jusque-là */ ?>
<button type="button" class="bandeau" data-ouvrir="badats"><span class="etoile" aria-hidden="true">✦</span> <?= txt('commun.badats_bandeau') ?> <span class="souligne"><?= txt('commun.badats_lien') ?></span></button>
<header class="entete">
<button type="button" class="hamburger" data-ouvrir="menu" aria-label="<?= e(t('commun.menu')) ?>"><svg aria-hidden="true" width="26" height="16"><path d="M0 1h26M0 8h26M0 15h18"/></svg></button>
<nav class="nav-debut" aria-label="<?= e(t('commun.menu')) ?>"><?php foreach (array_slice($menu, 0, 3) as $m) echo lien_menu($m, $page) ?></nav>
<a class="logo" href="<?= e(lien()) ?>"><?= $logo ?></a>
<div class="entete-fin"><nav class="nav-fin" aria-label="<?= e(t('commun.menu')) ?> 2"><?php foreach (array_slice($menu, 3) as $m) echo lien_menu($m, $page) ?></nav><?= liens_langues($page) ?></div>
</header>
<?= $contenu ?>
<footer class="pied">
<span class="droits"><?= txt('commun.droits') ?></span>
<div class="pied-liens"><button type="button" data-ouvrir="badats"><?= txt('commun.badats_bandeau') ?></button><a href="<?= e(lien('mentions-legales')) ?>"><?= txt('commun.mentions') ?></a><a href="<?= e(lien('cgv')) ?>"><?= txt('commun.cgv') ?></a><a href="<?= LIEN_INSTAGRAM ?>" target="_blank" rel="noopener"><?= txt('commun.instagram') ?></a></div>
</footer>

<dialog id="menu" class="menu" aria-label="<?= e(t('commun.menu')) ?>">
<div class="menu-page">
<div class="menu-haut"><button type="button" class="hamburger" data-fermer autofocus aria-label="<?= e(t('commun.fermer')) ?>"><?= croix(20) ?></button><a class="logo" href="<?= e(lien()) ?>"><?= $logo ?></a><?= liens_langues($page) ?></div>
<div class="menu-arche"><div class="menu-arche-2"><img class="monte" src="<?= image('toque.svg') ?>" width="56" height="63" alt=""><nav aria-label="<?= e(t('commun.menu')) ?>"><?php foreach ($menu as $i => $m): ?><a class="monte" style="animation-delay:<?= number_format(.12 + .06 * $i, 2, '.', '') ?>s" href="<?= e(lien($m)) ?>"<?= $m === $page ? ' aria-current="page"' : '' ?>><?= txt("nav.$m") ?></a><?php endforeach ?></nav></div></div>
<div class="menu-bas monte" style="animation-delay:.5s"><a class="menu-whatsapp" href="<?= LIEN_WHATSAPP ?>" target="_blank" rel="noopener"><?= txt('commun.whatsapp') ?></a><span aria-hidden="true"></span><a class="menu-instagram" href="<?= LIEN_INSTAGRAM ?>" target="_blank" rel="noopener"><bdi dir="ltr">@mimsdelices</bdi></a></div>
</div>
</dialog>

<dialog id="badats" class="fenetre" aria-labelledby="badats-titre">
<div class="fenetre-panneau fenetre-badats"><?= bouton_fermer() ?>
<h2 id="badats-titre"><?= txt('commun.badats_titre') ?></h2>
<img class="certificat" src="<?= image('certificat.webp') ?>" width="1000" height="1416" loading="lazy" alt="<?= e(t('commun.badats_alt')) ?>">
</div>
</dialog>
</body>
</html>
