# Mims Délices : le site

Site vitrine en français, hébreu et anglais, avec une administration pour les photos, les catégories et les tarifs.
PHP et SQLite, sans autre dépendance : un hébergement web simple suffit.

## Mettre en ligne

L'hébergeur doit proposer **PHP 8.1 ou plus** avec `pdo_sqlite`, `gd` (webp), `mbstring`, `fileinfo` et `openssl`, et le **HTTPS**. `exif` est conseillé : il redresse les photos de téléphone.

1. Copier tout le projet chez l'hébergeur.
2. Faire pointer le domaine sur le dossier `public/`. Si c'est impossible, un hébergeur Apache utilise le fichier `.htaccess` fourni à la racine, qui protège les autres dossiers.
3. Copier `config.exemple.php` sous le nom `config.php` et le remplir : adresse du site, adresse secrète de l'administration, deux clés, emails. Pour créer une clé : `php -r "echo bin2hex(random_bytes(32));"`
4. Autoriser l'écriture dans `data/` et `public/media/`.
5. Ouvrir le site : la base se crée toute seule à la première visite.
6. Ouvrir `https://le-site/<chemin_admin>`, entrer la clé d'installation, choisir l'email et le mot de passe. Puis vider `cle_installation` dans `config.php`.
7. Vérifier que `https://le-site/config.php`, `/data/mims.sqlite` et `/app/base.php` ne montrent rien.
8. Tester le formulaire de contact et « Mot de passe oublié ».

Avec nginx, les `.htaccess` ne servent pas : la racine doit être `public/`, avec `try_files $uri /index.php?$query_string;` et l'exécution de PHP limitée à `index.php`.

## Modifier le site

| Quoi | Où |
|---|---|
| Photos, couvertures, carrousel de l'accueil, photo de la page À propos | Administration > Photos |
| Catégories et sous-catégories : noms, ordre, archives | Administration > Catégories |
| Prix, lignes, parfums, minimums | Administration > Tarifs |
| Email et mot de passe | Administration > Compte |
| Textes des pages | `content/textes/fr.json`, `he.json`, `en.json` |
| Téléphone, email public, Instagram | en haut de `app/outils.php` |

Une traduction laissée vide dans l'administration est remplacée par le français.
`content/tarifs.json` et `content/categories.json` ne servent qu'à créer la base : ensuite, tout se change dans l'administration.

## Sauvegarder

Copier régulièrement `config.php`, `data/mims.sqlite` et `public/media/`. Ces fichiers ne sont pas dans git.

## Travailler sur son ordinateur

    php -S localhost:8000 -t public bin/routeur.php
    php tests/tests.php

Les tests utilisent une base temporaire : ils ne touchent ni aux photos ni aux prix du site. Ils ont aussi besoin de l'extension `curl`. En local, mettre `'courriel_mode' => 'journal'` : les emails sont écrits dans `data/courriels.log` au lieu de partir.

## Sécurité

- Mot de passe haché ; blocage de 15 minutes après 5 erreurs ; session fermée après 2 heures sans activité.
- Lien de récupération valable une heure, une seule fois. Changer le mot de passe ferme les autres sessions.
- Chaque photo est vérifiée puis recréée en webp : nom, position GPS et contenu caché disparaissent.
- L'administration n'a aucun lien sur le site et n'apparaît ni dans le sitemap ni dans robots.txt.
- Le formulaire est protégé par un champ piège, un jeton daté et une limite de 5 messages par heure. Aucun cookie pour les visiteurs.
- Les polices viennent de Google Fonts : à signaler dans les mentions légales.

## À compléter avant l'ouverture

- Photos de la cheffe. Celles en place viennent de la maquette et restent provisoires.
- Zones de livraison : `livraison.zones_liste` dans les trois fichiers de textes.
- Mentions légales et CGV : seuls les titres des parties sont proposés, le contenu affiche « À compléter » (`app/pages/legal.php`).
- Délai minimum de commande.
- Relecture de l'hébreu et de l'anglais (textes, catégories, tarifs) : ce sont des propositions.
- Accord sur la formule « Ingrédients Badats » : le document affiché est une lettre de recommandation.
