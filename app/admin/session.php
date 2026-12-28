<?php
declare(strict_types=1);

const INACTIVITE_MAX = 2 * 3600;
const SESSION_MAX = 12 * 3600;
const BLOCAGE_ESSAIS = 5;
const BLOCAGE_DUREE = 900;

function ouvrir_session(): void
{
    $dossier = DOSSIER_DONNEES . '/sessions';
    if (!is_dir($dossier)) {
        mkdir($dossier, 0700, true);
    }
    session_name('mims_admin');
    session_start([
        'save_path' => $dossier, 'use_strict_mode' => true, 'use_only_cookies' => true, 'cache_limiter' => '',
        'cookie_lifetime' => 0, 'cookie_path' => lien_admin(), 'cookie_secure' => est_https(),
        'cookie_httponly' => true, 'cookie_samesite' => 'Strict',
        'gc_maxlifetime' => SESSION_MAX, 'gc_probability' => 1, 'gc_divisor' => 50,
    ]);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function administratrice(): ?array
{
    return requete('SELECT * FROM administratrice WHERE id = 1')->fetch() ?: null;
}

/** Change dès que le mot de passe change : toutes les autres sessions sont alors fermées. */
function empreinte_compte(array $compte): string
{
    return signer('session|' . $compte['mot_de_passe']);
}

function connecter(array $compte): void
{
    session_regenerate_id(true);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32)), 'compte' => empreinte_compte($compte), 'debut' => time(), 'vu' => time()];
}

function est_connectee(): bool
{
    $compte = administratrice();
    if (!$compte || !isset($_SESSION['compte'], $_SESSION['debut'], $_SESSION['vu'])) {
        return false;
    }
    if (!hash_equals(empreinte_compte($compte), $_SESSION['compte'])
        || time() - $_SESSION['vu'] > INACTIVITE_MAX || time() - $_SESSION['debut'] > SESSION_MAX) {
        fermer_session();
        return false;
    }
    $_SESSION['vu'] = time();
    return true;
}

function fermer_session(): void
{
    session_regenerate_id(true);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
}

function champ_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_valide(): bool
{
    return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function annoncer(string $texte, bool $erreur = false): void
{
    $_SESSION['annonce'] = [$texte, $erreur];
}

/** Bloque après 5 erreurs en 15 minutes. L'essai est compté avant la vérification. */
function essai_permis(string $sorte): bool
{
    if (trop_d_essais($sorte, origine(), BLOCAGE_ESSAIS, BLOCAGE_DUREE)) {
        return false;
    }
    noter_essai($sorte, origine());
    return true;
}

function oublier_essais(string $sorte): void
{
    requete('DELETE FROM essais WHERE sorte = ? AND origine = ?', [$sorte, origine()]);
}

function erreur_mot_de_passe(string $nouveau, string $encore): string
{
    return match (true) {
        mb_strlen($nouveau) < 12 => 'Le mot de passe doit avoir 12 caractères au moins.',
        strlen($nouveau) > 72 => 'Le mot de passe est trop long (72 caractères au plus).',
        count(array_unique(mb_str_split($nouveau))) < 5 => 'Le mot de passe est trop simple.',
        !hash_equals($nouveau, $encore) => 'Les deux mots de passe sont différents.',
        default => '',
    };
}
