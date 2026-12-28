<?php
declare(strict_types=1);

const RUBRIQUES = [
    'gateaux' => ['fr' => 'Gâteaux', 'he' => 'עוגות', 'en' => 'Cakes'],
    'tartes' => ['fr' => 'Tartes', 'he' => 'טארטים', 'en' => 'Tarts'],
    'pieces' => ['fr' => 'Pièces individuelles', 'he' => 'מנות אישיות', 'en' => 'Individual pieces'],
    'receptions' => ['fr' => 'Réceptions', 'he' => 'אירועים', 'en' => 'Receptions'],
    'petit-dejeuner' => ['fr' => 'Petit-déjeuner', 'he' => 'ארוחת בוקר', 'en' => 'Breakfast'],
];

function media(string $fichier, string $taille = ''): string
{
    return base_url() . '/media/' . $fichier . ($taille === '' ? '' : "-$taille") . '.webp';
}

/** Catégories visibles, avec leurs sous-catégories, photos et couverture. */
function categories_publiques(): array
{
    $photos = [];
    foreach (requete("SELECT * FROM photos WHERE emplacement = 'galerie' ORDER BY position, id") as $p) {
        $photos[$p['categorie_id']][] = $p;
    }
    $enfants = [];
    foreach (requete('SELECT * FROM categories WHERE archivee = 0 ORDER BY position, id') as $c) {
        $enfants[(int) $c['parent_id']][] = $c;
    }
    $resultat = [];
    foreach ($enfants[0] ?? [] as $c) {
        $c['sous'] = $enfants[$c['id']] ?? [];
        // Les photos rangées directement dans la catégorie restent visibles dans le premier onglet.
        $c['photos'] = $photos[$c['id']] ?? [];
        $toutes = $c['photos'];
        foreach ($c['sous'] as $i => $s) {
            $c['sous'][$i]['photos'] = $photos[$s['id']] ?? [];
            $toutes = [...$toutes, ...$c['sous'][$i]['photos']];
        }
        $c['couverture'] = null;
        foreach ($toutes as $p) {
            if ($c['couverture'] === null || $p['id'] === $c['couverture_id']) {
                $c['couverture'] = $p;
            }
        }
        $resultat[] = $c;
    }
    return $resultat;
}

function photos_emplacement(string $emplacement, int $maximum): array
{
    return requete('SELECT * FROM photos WHERE emplacement = ? ORDER BY position, id LIMIT ' . $maximum, [$emplacement])->fetchAll();
}

/** Groupes de prix, rangés par rubrique. */
function tarifs(): array
{
    $lignes = $notes = $resultat = [];
    foreach (requete('SELECT * FROM tarif_lignes ORDER BY position, id') as $l) {
        $l['valeurs'] = json_decode($l['valeurs'], true);
        $lignes[$l['groupe_id']][] = $l;
    }
    foreach (requete('SELECT * FROM tarif_notes ORDER BY position, id') as $n) {
        $notes[$n['groupe_id']][] = $n;
    }
    foreach (requete('SELECT * FROM tarif_groupes ORDER BY position, id') as $g) {
        $g['colonnes'] = json_decode($g['colonnes'], true);
        $g['lignes'] = $lignes[$g['id']] ?? [];
        $g['notes'] = $notes[$g['id']] ?? [];
        $resultat[$g['rubrique']][$g['cle']] = $g;
    }
    return $resultat;
}
