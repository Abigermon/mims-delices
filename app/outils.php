<?php
declare(strict_types=1);

const LANGUES = ['fr', 'he', 'en'];
const PAGES = ['accueil', 'a-propos', 'livraison', 'tarifs', 'contact', 'mentions-legales', 'cgv'];
const TELEPHONE = '+972-52-699-0127';
const LIEN_WHATSAPP = 'https://wa.me/972526990127';
const COURRIEL_PUBLIC = 'hellomims@hotmail.com';
const LIEN_INSTAGRAM = 'https://instagram.com/mimsdelices';

function config(string $cle): mixed
{
    static $config = null;
    if ($config === null) {
        $fichier = getenv('MIMS_CONFIG') ?: RACINE . '/config.php';
        if (!is_file($fichier)) {
            throw new RuntimeException('config.php manque : copier config.exemple.php sous ce nom et le remplir.');
        }
        $config = require $fichier;
        if (strlen((string) ($config['cle_secrete'] ?? '')) < 32) {
            throw new RuntimeException('config.php : cle_secrete doit avoir 32 caractères au moins.');
        }
        if (!preg_match('~^[a-z0-9-]{6,}$~', (string) ($config['chemin_admin'] ?? '')) || $config['chemin_admin'] === 'a-remplacer') {
            throw new RuntimeException('config.php : chemin_admin doit être personnalisé (6 caractères au moins : a-z, 0-9, tiret).');
        }
    }
    return $config[$cle] ?? null;
}

function e(string|int|float|null $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Langue de la page en cours. */
function langue(?string $nouvelle = null): string
{
    static $langue = 'fr';
    if ($nouvelle !== null) {
        $langue = $nouvelle;
    }
    return $langue;
}

function rtl(): bool
{
    return langue() === 'he';
}

/** Texte brut de content/textes/<langue>.json, par exemple t('accueil.titre'). */
function t(string $chemin, ?string $langue = null): mixed
{
    static $textes = [];
    $langue ??= langue();
    $textes[$langue] ??= json_decode((string) file_get_contents(RACINE . "/content/textes/$langue.json"), true, 32, JSON_THROW_ON_ERROR);
    $valeur = $textes[$langue];
    foreach (explode('.', $chemin) as $cle) {
        if (!is_array($valeur) || !array_key_exists($cle, $valeur)) {
            throw new OutOfBoundsException("Texte manquant ($langue) : $chemin");
        }
        $valeur = $valeur[$cle];
    }
    return $valeur;
}

/** Texte prêt à afficher : échappé, *mot* en italique, savoir-faire jamais coupé. */
function mettre_en_forme(string $texte): string
{
    $texte = preg_replace('~\*([^*]+)\*~u', '<em>$1</em>', e($texte));
    return str_replace('savoir-faire', '<span class="insecable">savoir-faire</span>', $texte);
}

function txt(string $chemin): string
{
    return mettre_en_forme((string) t($chemin));
}

/** Nom traduit d'une ligne de la base ; le français remplace une traduction absente. */
function nom(array $ligne, string $prefixe = 'nom'): string
{
    $valeur = trim((string) ($ligne[$prefixe . '_' . langue()] ?? ''));
    return $valeur !== '' ? $valeur : (string) $ligne[$prefixe . '_fr'];
}

/** Dossier d'installation, vide si le site est à la racine du domaine. */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        if (str_ends_with($base, '/public') && !str_starts_with($_SERVER['REQUEST_URI'] ?? '', $base)) {
            $base = substr($base, 0, -7);
        }
    }
    return $base;
}

function lien(string $page = 'accueil', ?string $langue = null): string
{
    $langue ??= langue();
    $chemin = ($langue === 'fr' ? '' : "/$langue") . ($page === 'accueil' ? '/' : "/$page");
    return base_url() . $chemin;
}

function lien_absolu(string $page = 'accueil', ?string $langue = null): string
{
    return rtrim((string) config('url_site'), '/') . substr(lien($page, $langue), strlen(base_url()));
}

function lien_admin(string $suite = ''): string
{
    return base_url() . '/' . config('chemin_admin') . ($suite === '' ? '' : "/$suite");
}

function fichier(string $chemin): string
{
    $reel = RACINE . "/public/assets/$chemin";
    return base_url() . "/assets/$chemin?v=" . (is_file($reel) ? dechex((int) filemtime($reel)) : '0');
}

function image(string $nom): string
{
    return fichier("img/$nom");
}

function prix(string|int|float $valeur): string
{
    $texte = rtrim(rtrim(number_format((float) $valeur, 2, '.', ''), '0'), '.');
    return (langue() === 'fr' ? str_replace('.', ',', $texte) : $texte) . "\u{A0}₪";
}

function rediriger(string $adresse, int $code = 303): never
{
    header("Location: $adresse", true, $code);
    exit;
}

/** Affiche un gabarit de app/ avec ses variables. */
function gabarit(string $nom, array $variables = []): void
{
    extract($variables, EXTR_SKIP);
    require __DIR__ . "/$nom.php";
}

function capturer(string $nom, array $variables = []): string
{
    ob_start();
    gabarit($nom, $variables);
    return (string) ob_get_clean();
}
