<?php
// Serveur local : php -S localhost:8000 -t public bin/routeur.php
$fichier = dirname(__DIR__) . '/public' . rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (is_file($fichier) && !str_ends_with($fichier, '.php') && !str_contains($fichier, '..') && basename($fichier)[0] !== '.') {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/public/index.php';
