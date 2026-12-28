<?php
declare(strict_types=1);

function bdd(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!is_dir(DOSSIER_DONNEES)) {
        mkdir(DOSSIER_DONNEES, 0750, true);
    }
    $pdo = new PDO('sqlite:' . DOSSIER_DONNEES . '/mims.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() === 0) {
        installer_base($pdo);
    }
    return $pdo;
}

function requete(string $sql, array $valeurs = []): PDOStatement
{
    $requete = bdd()->prepare($sql);
    $requete->execute($valeurs);
    return $requete;
}

function transaction(callable $travail): mixed
{
    bdd()->beginTransaction();
    try {
        $resultat = $travail();
        bdd()->commit();
        return $resultat;
    } catch (Throwable $e) {
        bdd()->rollBack();
        throw $e;
    }
}

function installer_base(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        // Un autre visiteur a pu finir l'installation pendant l'attente.
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() === 0) {
            $pdo->exec((string) file_get_contents(__DIR__ . '/schema.sql'));
            require_once __DIR__ . '/depart.php';
            remplir_base($pdo);
            $pdo->exec('PRAGMA user_version = 1');
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}
