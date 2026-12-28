<?php
declare(strict_types=1);

function router(): void
{
    $chemin = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if (base_url() !== '' && str_starts_with($chemin, base_url())) {
        $chemin = substr($chemin, strlen(base_url()));
    }
    $chemin = trim($chemin, '/');
    $methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (!in_array($methode, ['GET', 'HEAD', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, HEAD, POST');
        return;
    }

    $admin = (string) config('chemin_admin');
    if ($chemin === $admin || str_starts_with($chemin, "$admin/")) {
        require_once __DIR__ . '/admin/administration.php';
        administrer(substr($chemin, strlen($admin) + 1), $methode);
        return;
    }
    if ($chemin === 'robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nAllow: /\n\nSitemap: " . rtrim((string) config('url_site'), '/') . "/sitemap.xml\n";
        return;
    }
    if ($chemin === 'sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        gabarit('pages/sitemap');
        return;
    }

    $morceaux = $chemin === '' ? [] : explode('/', $chemin);
    if (in_array($morceaux[0] ?? '', ['he', 'en'], true)) {
        langue(array_shift($morceaux));
    }
    $page = $morceaux === [] ? 'accueil' : implode('/', $morceaux);
    if ($page === 'accueil' && $morceaux !== [] || !in_array($page, PAGES, true)) {
        afficher_page('introuvable', [], 404);
        return;
    }
    if ($page === 'contact') {
        require_once __DIR__ . '/contact.php';
        afficher_page('contact', traiter_contact($methode));
        return;
    }
    if ($methode === 'POST') {
        http_response_code(405);
        header('Allow: GET, HEAD');
        return;
    }
    afficher_page($page);
}

function afficher_page(string $page, array $variables = [], int $code = 200): void
{
    require_once __DIR__ . '/pages/elements.php';
    $contenu = capturer(in_array($page, ['mentions-legales', 'cgv'], true) ? 'pages/legal' : "pages/$page", ['page' => $page] + $variables);
    if (http_response_code() === 200 || $code !== 200) {
        http_response_code($code);
    }
    envoyer_entetes();
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache');
    gabarit('pages/gabarit', ['page' => $page, 'contenu' => $contenu]);
}
