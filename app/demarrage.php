<?php
declare(strict_types=1);

const RACINE = __DIR__ . '/..';
define('DOSSIER_DONNEES', getenv('MIMS_DONNEES') ?: RACINE . '/data');
define('DOSSIER_MEDIA', getenv('MIMS_MEDIA') ?: RACINE . '/public/media');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', DOSSIER_DONNEES . '/erreurs.log');
error_reporting(E_ALL);
mb_internal_encoding('UTF-8');

require __DIR__ . '/outils.php';
require __DIR__ . '/base.php';
require __DIR__ . '/catalogue.php';
require __DIR__ . '/securite.php';
require __DIR__ . '/courriel.php';
require __DIR__ . '/images.php';
require __DIR__ . '/routes.php';

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Mims Délices</title><p>Le site est momentanément indisponible. Merci de réessayer dans quelques minutes.</p></html>';
});
