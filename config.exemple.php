<?php
// Copier ce fichier sous le nom config.php, puis remplir. config.php ne va jamais dans git.
return [
    // Adresse complète du site, sans / à la fin. Sert aux liens des emails, au sitemap et au référencement.
    'url_site' => 'https://www.exemple.com',

    // Fin de l'adresse de l'administration. Choisir un mot difficile à deviner : https://www.exemple.com/<ce-mot>
    'chemin_admin' => 'a-remplacer',

    // Clé demandée une seule fois, pour créer le mot de passe de l'administration. 20 caractères au moins.
    'cle_installation' => '',

    // Longue suite aléatoire (32 caractères au moins), propre à ce site.
    'cle_secrete' => '',

    // Adresse qui reçoit les messages du formulaire.
    'courriel_destinataire' => 'hellomims@hotmail.com',
    // Adresse d'envoi, de préférence du même nom de domaine que le site.
    'courriel_expediteur' => 'site@exemple.com',

    // 'mail' : fonction mail() de l'hébergeur ; 'smtp' : serveur ci-dessous ; 'journal' : écrit dans data/courriels.log (tests).
    'courriel_mode' => 'mail',
    'smtp' => ['hote' => '', 'port' => 587, 'utilisateur' => '', 'mot_de_passe' => ''],
];
