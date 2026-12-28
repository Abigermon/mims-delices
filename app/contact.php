<?php
declare(strict_types=1);

/** @return array{valeurs:array,erreurs:array,alerte:string,envoye:bool} */
function traiter_contact(string $methode): array
{
    $etat = ['valeurs' => ['nom' => '', 'email' => '', 'telephone' => '', 'message' => ''], 'erreurs' => [], 'alerte' => '', 'envoye' => isset($_GET['merci'])];
    if ($methode !== 'POST') {
        return $etat;
    }
    $lire = function (string $cle, int $maximum): string {
        $valeur = $_POST[$cle] ?? '';
        $valeur = is_string($valeur) && mb_check_encoding($valeur, 'UTF-8') ? $valeur : '';
        return mb_substr(trim(str_replace("\0", '', $valeur)), 0, $maximum);
    };
    $merci = lien('contact') . '?merci=1#formulaire';
    // Champ invisible : seul un robot le remplit. On lui répond comme si tout allait bien.
    if ($lire('site_web', 200) !== '') {
        rediriger($merci);
    }
    $ligne = fn (string $s): string => (string) preg_replace('~\s+~u', ' ', $s);
    $v = $etat['valeurs'] = [
        'nom' => $ligne($lire('nom', 100)), 'email' => $lire('email', 200),
        'telephone' => $ligne($lire('telephone', 30)), 'message' => $lire('message', 4000),
    ];
    $etat['envoye'] = false;
    $erreurs = array_filter([
        'nom' => $v['nom'] === '',
        'email' => !filter_var($v['email'], FILTER_VALIDATE_EMAIL),
        'telephone' => $v['telephone'] !== '' && !preg_match('~^[+()\d .\-/]{7,30}$~', $v['telephone']),
        'message' => mb_strlen($v['message']) < 10,
    ]);
    $etat['erreurs'] = array_map(fn (string $c): string => t("contact.erreur_$c"), array_combine(array_keys($erreurs), array_keys($erreurs)));

    $age = age_jeton_contact($lire('jeton', 200));
    if ($etat['erreurs']) {
        $etat['alerte'] = t('contact.erreur_champs');
    } elseif ($age === null || $age < 2 || $age > 43200) {
        $etat['alerte'] = t('contact.erreur_jeton');
    } elseif (trop_d_essais('contact', origine(), 5, 3600)) {
        $etat['alerte'] = t('contact.erreur_limite');
        http_response_code(429);
        return $etat;
    } else {
        noter_essai('contact', origine());
        $texte = "Nom : {$v['nom']}\nEmail : {$v['email']}\nTéléphone : " . ($v['telephone'] ?: '-') . "\nLangue du site : " . t('langue') . "\n\n{$v['message']}\n";
        if (envoyer_courriel((string) config('courriel_destinataire'), "Message du site : {$v['nom']}", $texte, $v['email'])) {
            rediriger($merci);
        }
        $etat['alerte'] = t('contact.erreur_envoi');
        http_response_code(503);
        return $etat;
    }
    http_response_code(422);
    return $etat;
}
