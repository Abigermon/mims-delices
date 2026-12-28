<?php
declare(strict_types=1);

function est_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || str_starts_with((string) config('url_site'), 'https://');
}

function envoyer_entetes(bool $prive = false): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Referrer-Policy: ' . ($prive ? 'no-referrer' : 'strict-origin-when-cross-origin'));
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    if (est_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    if ($prive) {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
    }
}

function signer(string $texte): string
{
    return hash_hmac('sha256', $texte, (string) config('cle_secrete'));
}

/** Empreinte de l'adresse du visiteur : l'adresse elle-même n'est jamais conservée. */
function origine(): string
{
    return substr(signer('origine|' . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 32);
}

function noter_essai(string $sorte, string $origine): void
{
    requete('DELETE FROM essais WHERE quand < ?', [time() - 86400]);
    requete('INSERT INTO essais (sorte, origine, quand) VALUES (?,?,?)', [$sorte, $origine, time()]);
}

function trop_d_essais(string $sorte, string $origine, int $maximum, int $secondes): bool
{
    return (int) requete('SELECT COUNT(*) FROM essais WHERE sorte = ? AND origine = ? AND quand > ?', [$sorte, $origine, time() - $secondes])->fetchColumn() >= $maximum;
}

/** Jeton du formulaire de contact : date signée, sans cookie. */
function jeton_contact(): string
{
    $quand = (string) time();
    return $quand . '.' . signer("contact|$quand");
}

/** Âge du jeton en secondes, ou null s'il est faux. */
function age_jeton_contact(string $jeton): ?int
{
    [$quand, $signature] = explode('.', $jeton, 2) + ['', ''];
    if (!ctype_digit($quand) || !hash_equals(signer("contact|$quand"), $signature)) {
        return null;
    }
    return time() - (int) $quand;
}
