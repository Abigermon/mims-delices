<?php
declare(strict_types=1);

function page_installation(bool $poste): void
{
    if (administratrice()) {
        rediriger(lien_admin('connexion'));
    }
    $cle = (string) config('cle_installation');
    $prete = strlen($cle) >= 20;
    if ($poste && $prete) {
        $email = post('email');
        $nouveau = post_secret('nouveau');
        $erreur = match (true) {
            !essai_permis('installation') => 'Trop d’essais. Attendez 15 minutes.',
            !hash_equals($cle, post_secret('cle')) => 'Clé d’installation incorrecte.',
            !filter_var($email, FILTER_VALIDATE_EMAIL) => 'Adresse email incorrecte.',
            default => erreur_mot_de_passe($nouveau, post_secret('encore')),
        };
        if ($erreur === '') {
            requete('INSERT INTO administratrice (id, email, mot_de_passe) VALUES (1, ?, ?)', [$email, password_hash($nouveau, PASSWORD_DEFAULT)]);
            oublier_essais('installation');
            connecter(administratrice());
            annoncer('Votre espace est prêt.');
            rediriger(lien_admin('photos'));
        }
        annoncer($erreur, true);
    }
    vue('installation', 'Première connexion', ['prete' => $prete, 'email' => post('email')]);
}

function page_connexion(bool $poste): void
{
    if (est_connectee()) {
        rediriger(lien_admin('photos'));
    }
    $code = 200;
    if ($poste) {
        if (!essai_permis('connexion')) {
            annoncer('Trop d’essais. Attendez 15 minutes avant de recommencer.', true);
            $code = 429;
        } else {
            $compte = administratrice();
            $emailBon = hash_equals(mb_strtolower($compte['email']), mb_strtolower(post('email')));
            // Le mot de passe est toujours vérifié : la durée ne révèle pas si l'email est bon.
            $motBon = password_verify(post_secret('mot_de_passe'), $compte['mot_de_passe']);
            if ($emailBon && $motBon) {
                oublier_essais('connexion');
                if (password_needs_rehash($compte['mot_de_passe'], PASSWORD_DEFAULT)) {
                    requete('UPDATE administratrice SET mot_de_passe = ?', [password_hash(post_secret('mot_de_passe'), PASSWORD_DEFAULT)]);
                }
                connecter(administratrice());
                rediriger(lien_admin('photos'));
            }
            annoncer('Email ou mot de passe incorrect.', true);
            $code = 401;
        }
    }
    vue('connexion', 'Connexion', ['email' => post('email')], $code);
}

function page_oubli(bool $poste): void
{
    if ($poste) {
        if (trop_d_essais('oubli', origine(), 3, 3600)) {
            annoncer('Trop de demandes. Réessayez dans une heure.', true);
            rediriger(lien_admin('oubli'));
        }
        noter_essai('oubli', origine());
        $compte = administratrice();
        if (hash_equals(mb_strtolower($compte['email']), mb_strtolower(post('email')))) {
            $jeton = bin2hex(random_bytes(32));
            requete('UPDATE administratrice SET jeton = ?, jeton_expire = ?', [hash('sha256', $jeton), time() + 3600]);
            // Adresse prise dans config.php, jamais dans la demande reçue.
            $lien = rtrim((string) config('url_site'), '/') . '/' . config('chemin_admin') . "/nouveau-mot-de-passe?jeton=$jeton";
            envoyer_courriel($compte['email'], 'Nouveau mot de passe', "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien dans l'heure. Il ne sert qu'une fois :\n\n$lien\n\nSi vous n'avez rien demandé, ignorez ce message.\n");
        }
        annoncer('Si cette adresse est la bonne, un email vient de partir. Le lien est valable une heure.');
        rediriger(lien_admin('connexion'));
    }
    vue('oubli', 'Mot de passe oublié');
}

function page_nouveau_mot_de_passe(bool $poste): void
{
    $jeton = $poste ? post('jeton') : texte_propre($_GET['jeton'] ?? '', 200);
    $compte = administratrice();
    $valide = $compte['jeton'] !== null && $jeton !== '' && $compte['jeton_expire'] >= time() && hash_equals($compte['jeton'], hash('sha256', $jeton));
    if (!$valide) {
        annoncer('Ce lien a déjà servi ou a expiré. Demandez-en un nouveau.', true);
        rediriger(lien_admin('oubli'));
    }
    if ($poste) {
        $erreur = erreur_mot_de_passe(post_secret('nouveau'), post_secret('encore'));
        if ($erreur === '') {
            // Le jeton dans la condition garantit un seul usage, même avec deux envois simultanés.
            $change = requete('UPDATE administratrice SET mot_de_passe = ?, jeton = NULL, jeton_expire = NULL WHERE jeton = ?', [password_hash(post_secret('nouveau'), PASSWORD_DEFAULT), $compte['jeton']]);
            if ($change->rowCount() === 1) {
                oublier_essais('connexion');
                annoncer('Mot de passe changé. Vous pouvez vous connecter.');
            }
            fermer_session_en_gardant_annonce();
            rediriger(lien_admin('connexion'));
        }
        annoncer($erreur, true);
    }
    vue('nouveau-mot-de-passe', 'Nouveau mot de passe', ['jeton' => $jeton]);
}

function fermer_session_en_gardant_annonce(): void
{
    $annonce = $_SESSION['annonce'] ?? null;
    fermer_session();
    if ($annonce) {
        $_SESSION['annonce'] = $annonce;
    }
}

function page_compte(bool $poste): void
{
    $compte = administratrice();
    if ($poste) {
        $email = post('email');
        $nouveau = post_secret('nouveau');
        $erreur = match (true) {
            !essai_permis('compte') => 'Trop d’essais. Attendez 15 minutes.',
            !password_verify(post_secret('actuel'), $compte['mot_de_passe']) => 'Mot de passe actuel incorrect.',
            !filter_var($email, FILTER_VALIDATE_EMAIL) => 'Adresse email incorrecte.',
            $nouveau !== '' => erreur_mot_de_passe($nouveau, post_secret('encore')),
            default => '',
        };
        if ($erreur === '') {
            requete('UPDATE administratrice SET email = ?, mot_de_passe = ?, jeton = NULL, jeton_expire = NULL', [$email, $nouveau === '' ? $compte['mot_de_passe'] : password_hash($nouveau, PASSWORD_DEFAULT)]);
            oublier_essais('compte');
            connecter(administratrice());
            annoncer('Compte enregistré.');
        } else {
            annoncer($erreur, true);
        }
        rediriger(lien_admin('compte'));
    }
    vue('compte', 'Mon compte', ['compte' => $compte]);
}
