<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/compte.php';
require_once __DIR__ . '/actions.php';

function post(string $cle, int $maximum = 200): string
{
    $valeur = $_POST[$cle] ?? '';
    return texte_propre($valeur, $maximum);
}

function texte_propre(mixed $valeur, int $maximum): string
{
    if (!is_string($valeur) || !mb_check_encoding($valeur, 'UTF-8')) {
        return '';
    }
    return mb_substr(trim((string) preg_replace('~[\x00-\x1F\x7F]+~u', ' ', $valeur)), 0, $maximum);
}

/** Mot de passe : gardé tel quel, sans nettoyage. */
function post_secret(string $cle): string
{
    return is_string($_POST[$cle] ?? null) ? $_POST[$cle] : '';
}

function administrer(string $page, string $methode): void
{
    envoyer_entetes(true);
    header('Content-Type: text/html; charset=utf-8');
    ouvrir_session();
    $poste = $methode === 'POST';

    if ($poste && !csrf_valide()) {
        // Un envoi plus lourd que la limite du serveur arrive vide : on l'explique clairement.
        $trop = $_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
        if (demande_json()) {
            repondre_json(['erreur' => $trop ? 'Photo trop lourde pour le serveur.' : 'Session expirée : rechargez la page.'], $trop ? 413 : 403);
        }
        annoncer($trop ? 'Envoi trop lourd pour le serveur : envoyez moins de photos à la fois.' : 'La page était ouverte depuis trop longtemps. Recommencez.', true);
        rediriger(lien_admin($page === 'deconnexion' ? '' : $page));
    }

    $libres = ['installation' => 'page_installation', 'connexion' => 'page_connexion', 'oubli' => 'page_oubli', 'nouveau-mot-de-passe' => 'page_nouveau_mot_de_passe'];
    $privees = ['photos' => 'page_photos', 'categories' => 'page_categories', 'tarifs' => 'page_tarifs', 'compte' => 'page_compte'];

    if (!administratrice() && $page !== 'installation') {
        rediriger(lien_admin('installation'));
    }
    if (isset($libres[$page])) {
        $libres[$page]($poste);
        return;
    }
    if (!est_connectee()) {
        if (demande_json()) {
            repondre_json(['erreur' => 'Session expirée : reconnectez-vous.'], 403);
        }
        rediriger(lien_admin('connexion'));
    }
    if ($page === 'deconnexion' && $poste) {
        fermer_session();
        annoncer('Vous êtes déconnectée.');
        rediriger(lien_admin('connexion'));
    }
    if (isset($privees[$page])) {
        $privees[$page]($poste);
        return;
    }
    rediriger(lien_admin('photos'));
}

function demande_json(): bool
{
    return ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
}

function repondre_json(array $donnees, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

function vue(string $nom, string $titre, array $variables = [], int $code = 200): void
{
    http_response_code($code);
    $contenu = capturer("admin/vues/$nom", $variables);
    $annonce = $_SESSION['annonce'] ?? null;
    unset($_SESSION['annonce']);
    gabarit('admin/vues/gabarit', ['titre' => $titre, 'actif' => $nom, 'contenu' => $contenu, 'annonce' => $annonce, 'connectee' => isset($_SESSION['compte'])]);
}
