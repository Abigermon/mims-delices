<?php /** @var string $titre @var string $actif @var string $contenu @var ?array $annonce @var bool $connectee */ ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titre) ?> – Administration</title>
<link rel="icon" type="image/png" href="<?= image('icone.png') ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;600&amp;family=Frank+Ruhl+Libre:wght@400&amp;family=Playfair+Display:wght@400&amp;display=swap">
<link rel="stylesheet" href="<?= fichier('css/admin.css') ?>">
<script src="<?= fichier('js/admin.js') ?>" defer></script>
</head>
<body>
<header class="haut"><span>Administration</span><?php if ($connectee): ?><div><a href="<?= e(lien_admin('compte')) ?>"<?= $actif === 'compte' ? ' aria-current="page"' : '' ?>>Compte</a><form method="post" action="<?= e(lien_admin('deconnexion')) ?>"><?= champ_csrf() ?><button type="submit">Se déconnecter</button></form></div><?php endif ?></header>
<?php if ($connectee): ?><nav class="menu" aria-label="Administration"><?php foreach (['photos' => 'Photos', 'categories' => 'Catégories', 'tarifs' => 'Tarifs'] as $cle => $nom): ?><a href="<?= e(lien_admin($cle)) ?>"<?= $actif === $cle ? ' aria-current="page"' : '' ?>><?= $nom ?></a><?php endforeach ?></nav><?php endif ?>
<main>
<?php if ($annonce): ?><p class="annonce<?= $annonce[1] ? ' erreur' : '' ?>" role="<?= $annonce[1] ? 'alert' : 'status' ?>"><?= e($annonce[0]) ?></p><?php endif ?>
<?= $contenu ?>
</main>
</body>
</html>
