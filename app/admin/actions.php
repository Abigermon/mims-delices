<?php
declare(strict_types=1);

const EMPLACEMENTS = ['carrousel' => 'Accueil : photos qui défilent', 'a-propos' => 'À propos : photo de création'];

function categorie(int $id): ?array
{
    return requete('SELECT * FROM categories WHERE id = ?', [$id])->fetch() ?: null;
}

function categories_soeurs(?int $parent, int $archivee = 0): array
{
    return requete('SELECT * FROM categories WHERE parent_id IS ? AND archivee = ? ORDER BY position, id', [$parent, $archivee])->fetchAll();
}

/* Photos */

function page_photos(bool $poste): void
{
    $source = $poste ? $_POST : $_GET;
    $lieu = texte_propre($source['lieu'] ?? '', 40);
    $sous = [];
    $id = null;
    $principale = null;
    if (!isset(EMPLACEMENTS[$lieu])) {
        $principales = categories_soeurs(null);
        $principale = $principales[0] ?? null;
        foreach ($principales as $c) {
            if ((string) $c['id'] === $lieu) {
                $principale = $c;
            }
        }
        $lieu = $principale ? (string) $principale['id'] : 'carrousel';
        if ($principale) {
            $id = (int) $principale['id'];
            $sous = categories_soeurs($id);
            // Avec des sous-catégories, les photos se rangent toujours dans l'une d'elles.
            foreach ($sous as $i => $s) {
                if ($i === 0 || (string) $s['id'] === ($source['sous'] ?? '')) {
                    $id = (int) $s['id'];
                }
            }
        }
    }
    $emplacement = isset(EMPLACEMENTS[$lieu]) ? $lieu : 'galerie';
    $retour = lien_admin('photos') . '?' . http_build_query(['lieu' => $lieu] + ($sous ? ['sous' => $id] : []));

    if ($poste) {
        switch (post('action')) {
            case 'ajouter':
                ajouter_photos($emplacement, $id, $retour);
            case 'supprimer':
                $photo = requete('SELECT * FROM photos WHERE id = ?', [(int) post('photo')])->fetch();
                if ($photo) {
                    requete('DELETE FROM photos WHERE id = ?', [$photo['id']]);
                    supprimer_image($photo['fichier']);
                    annoncer('Photo supprimée.');
                }
                break;
            case 'couverture':
                if ($principale) {
                    $photo = requete('SELECT id FROM photos WHERE id = ? AND categorie_id IN (SELECT id FROM categories WHERE id = ? OR parent_id = ?)', [(int) post('photo'), $principale['id'], $principale['id']])->fetchColumn();
                    if ($photo) {
                        requete('UPDATE categories SET couverture_id = ? WHERE id = ?', [$photo, $principale['id']]);
                        annoncer('Couverture enregistrée.');
                    }
                }
                break;
            case 'premiere':
                requete('UPDATE photos SET position = (SELECT MIN(position) FROM photos p WHERE p.emplacement = photos.emplacement) - 1 WHERE id = ? AND emplacement = ?', [(int) post('photo'), $emplacement]);
                annoncer('Photo mise en premier.');
                break;
        }
        rediriger($retour);
    }

    if ($emplacement !== 'galerie') {
        $photos = photos_emplacement($emplacement, 200);
    } else {
        // Les photos rangées avant la création des sous-catégories restent visibles dans la première.
        $avecParent = $sous && $id === (int) $sous[0]['id'];
        $photos = requete('SELECT * FROM photos WHERE categorie_id IN (?, ?) ORDER BY categorie_id = ? DESC, position, id', [$id, $avecParent ? $principale['id'] : $id, $avecParent ? $principale['id'] : 0])->fetchAll();
    }
    $couverture = 0;
    foreach ($emplacement === 'galerie' ? categories_publiques() : [] as $c) {
        if ($c['id'] === $principale['id']) {
            $couverture = (int) ($c['couverture']['id'] ?? 0);
        }
    }
    vue('photos', 'Photos', compact('lieu', 'sous', 'id', 'emplacement', 'photos', 'couverture') + ['principales' => categories_soeurs(null)]);
}

function ajouter_photos(string $emplacement, ?int $categorie, string $retour): never
{
    $fichiers = $_FILES['photos'] ?? null;
    $ajoutees = 0;
    $erreurs = [];
    foreach (is_array($fichiers['tmp_name'] ?? null) ? $fichiers['tmp_name'] : [] as $i => $temporaire) {
        $nom = texte_propre($fichiers['name'][$i] ?? '', 60) ?: 'photo';
        try {
            if ($fichiers['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($temporaire)) {
                throw new ImageRefusee(in_array($fichiers['error'][$i], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'Photo trop lourde pour le serveur.' : 'Photo mal reçue, recommencez.');
            }
            [$image, $largeur, $hauteur] = enregistrer_image($temporaire);
            try {
                requete('INSERT INTO photos (categorie_id, emplacement, fichier, largeur, hauteur, position, creee_le) VALUES (?,?,?,?,?,(SELECT COALESCE(MAX(position), 0) + 1 FROM photos),?)', [$categorie, $emplacement, $image, $largeur, $hauteur, time()]);
            } catch (Throwable $e) {
                supprimer_image($image);
                throw $e;
            }
            $ajoutees++;
        } catch (ImageRefusee $e) {
            $erreurs[] = "$nom : {$e->getMessage()}";
        }
    }
    if ($ajoutees === 0 && $erreurs === []) {
        $erreurs[] = 'Aucune photo reçue.';
    }
    if (demande_json()) {
        repondre_json($erreurs ? ['erreur' => implode(' ', $erreurs)] : ['ajoutees' => $ajoutees], $erreurs ? 422 : 200);
    }
    annoncer(trim(($ajoutees ? "$ajoutees photo(s) ajoutée(s). " : '') . implode(' ', $erreurs)), $erreurs !== []);
    rediriger($retour);
}

/* Catégories */

function creer_slug(string $nom): string
{
    // L'extension intl peut manquer chez l'hébergeur : l'accent devient alors un tiret.
    $simple = class_exists('Normalizer') ? (string) preg_replace('~\p{M}~u', '', Normalizer::normalize($nom, Normalizer::FORM_D) ?: '') : $nom;
    $base = strtolower((string) preg_replace('~[^A-Za-z0-9]+~', '-', $simple));
    $base = trim($base, '-') ?: 'categorie';
    $slug = $base;
    for ($i = 2; requete('SELECT 1 FROM categories WHERE slug = ?', [$slug])->fetchColumn(); $i++) {
        $slug = "$base-$i";
    }
    return $slug;
}

function page_categories(bool $poste): void
{
    if ($poste) {
        $c = categorie((int) post('id'));
        $parent = $c ? ($c['parent_id'] === null ? null : (int) $c['parent_id']) : null;
        $retour = $parent ? "?modifier=$parent" : '';
        switch (post('action')) {
            case 'enregistrer':
                $noms = [post('nom_fr', 80), post('nom_he', 80), post('nom_en', 80)];
                if ($noms[0] === '') {
                    annoncer('Le nom français est obligatoire.', true);
                    $retour = $c ? "?modifier=$c[id]" : '?ajouter=1';
                } elseif ($c) {
                    requete('UPDATE categories SET nom_fr = ?, nom_he = ?, nom_en = ? WHERE id = ?', [...$noms, $c['id']]);
                    annoncer('Catégorie enregistrée.');
                    $retour = "?modifier=$c[id]";
                } else {
                    $mere = categorie((int) post('parent'));
                    $mere = $mere && $mere['parent_id'] === null ? (int) $mere['id'] : null;
                    transaction(fn () => requete('INSERT INTO categories (parent_id, slug, nom_fr, nom_he, nom_en, position) VALUES (?,?,?,?,?,(SELECT COALESCE(MAX(position), 0) + 1 FROM categories WHERE parent_id IS ?))', [$mere, creer_slug($noms[0]), ...$noms, $mere]));
                    annoncer($mere ? 'Sous-catégorie ajoutée.' : 'Catégorie ajoutée.');
                    $retour = $mere ? "?modifier=$mere" : '';
                }
                break;
            case 'archiver':
            case 'retablir':
                if ($c) {
                    $archive = post('action') === 'archiver' ? 1 : 0;
                    requete('UPDATE categories SET archivee = ? WHERE id = ?', [$archive, $c['id']]);
                    annoncer($archive ? 'Catégorie archivée : elle n’est plus sur le site, ses photos sont gardées.' : 'Catégorie rétablie.');
                }
                break;
            case 'monter':
            case 'descendre':
                if ($c && !$c['archivee']) {
                    deplacer_categorie((int) $c['id'], $parent, post('action') === 'monter' ? -1 : 1);
                }
                break;
        }
        rediriger(lien_admin('categories') . $retour);
    }
    $choisie = isset($_GET['modifier']) ? categorie((int) $_GET['modifier']) : null;
    $parentAjout = isset($_GET['ajouter'], $_GET['parent']) ? categorie((int) $_GET['parent']) : null;
    vue('categories', 'Catégories', [
        'choisie' => $choisie, 'ajout' => isset($_GET['ajouter']), 'parentAjout' => $parentAjout,
        'liste' => categories_soeurs(null), 'archivees' => requete('SELECT c.*, p.nom_fr AS mere FROM categories c LEFT JOIN categories p ON p.id = c.parent_id WHERE c.archivee = 1 ORDER BY c.nom_fr')->fetchAll(),
        'nombres' => requete('SELECT parent_id, COUNT(*) FROM categories WHERE archivee = 0 AND parent_id IS NOT NULL GROUP BY parent_id')->fetchAll(PDO::FETCH_KEY_PAIR),
    ]);
}

function deplacer_categorie(int $id, ?int $parent, int $sens): void
{
    transaction(function () use ($id, $parent, $sens): void {
        $ordre = array_map('intval', array_column(categories_soeurs($parent), 'id'));
        $i = array_search($id, $ordre, true);
        if ($i === false || !isset($ordre[$i + $sens])) {
            return;
        }
        [$ordre[$i], $ordre[$i + $sens]] = [$ordre[$i + $sens], $ordre[$i]];
        foreach ($ordre as $position => $c) {
            requete('UPDATE categories SET position = ? WHERE id = ?', [$position + 1, $c]);
        }
    });
}

/* Tarifs */

final class TarifRefuse extends RuntimeException
{
}

function lire_valeur(mixed $brut, string $type, string $nom): string|int|float
{
    $valeur = texte_propre($brut, 20);
    if ($type !== 'prix') {
        return $valeur;
    }
    $valeur = str_replace([',', ' ', "\u{A0}", '₪'], ['.', '', '', ''], $valeur);
    if (!preg_match('~^\d{1,5}(\.\d{1,2})?$~', $valeur)) {
        throw new TarifRefuse("Prix incorrect pour « $nom ». Exemple : 6,5");
    }
    return $valeur + 0;
}

function page_tarifs(bool $poste): void
{
    $rubrique = texte_propre(($poste ? $_POST : $_GET)['rubrique'] ?? '', 40);
    if (!isset(RUBRIQUES[$rubrique])) {
        $rubrique = array_key_first(RUBRIQUES);
    }
    $groupes = tarifs()[$rubrique] ?? [];
    if ($poste) {
        try {
            transaction(fn () => enregistrer_tarifs($groupes));
            annoncer('Tarifs enregistrés.');
        } catch (TarifRefuse $e) {
            annoncer($e->getMessage() . '. Rien n’a été enregistré.', true);
            // On réaffiche ce qui a été tapé, pour ne rien perdre.
            vue('tarifs', 'Tarifs', ['rubrique' => $rubrique, 'groupes' => groupes_saisis($groupes)], 422);
            return;
        }
        rediriger(lien_admin('tarifs') . "?rubrique=$rubrique");
    }
    vue('tarifs', 'Tarifs', ['rubrique' => $rubrique, 'groupes' => $groupes]);
}

function tableau(mixed $valeur): array
{
    return is_array($valeur) ? $valeur : [];
}

function enregistrer_tarifs(array $groupes): void
{
    foreach ($groupes as $g) {
        $types = array_column(array_slice($g['colonnes'], 1), 'type');
        $lire = function (array $l) use ($types): array {
            $noms = array_map(fn (string $x): string => texte_propre($l[$x] ?? '', 160), ['fr', 'he', 'en']);
            if ($noms[0] === '') {
                throw new TarifRefuse('Le nom français est obligatoire sur chaque ligne');
            }
            $valeurs = array_map(fn (int $i): string|int|float => lire_valeur(tableau($l['v'] ?? null)[$i] ?? '', $types[$i], $noms[0]), array_keys($types));
            return [...$noms, json_encode($valeurs, JSON_UNESCAPED_UNICODE)];
        };
        $recues = tableau($_POST['lignes'] ?? null);
        foreach ($g['lignes'] as $ancienne) {
            $l = tableau($recues[$ancienne['id']] ?? null);
            if ($l === []) {
                continue;
            }
            if (!empty($l['retirer'])) {
                requete('DELETE FROM tarif_lignes WHERE id = ?', [$ancienne['id']]);
            } else {
                requete('UPDATE tarif_lignes SET nom_fr = ?, nom_he = ?, nom_en = ?, valeurs = ? WHERE id = ?', [...$lire($l), $ancienne['id']]);
            }
        }
        foreach (array_slice(tableau(tableau($_POST['nouvelles'] ?? null)[$g['id']] ?? null), 0, 60) as $l) {
            $l = tableau($l);
            // Une nouvelle ligne laissée vide est ignorée.
            if (empty($l['retirer']) && texte_propre(($l['fr'] ?? '') . implode('', array_filter(tableau($l['v'] ?? null), 'is_string')), 200) !== '') {
                requete('INSERT INTO tarif_lignes (groupe_id, position, nom_fr, nom_he, nom_en, valeurs) VALUES (?,(SELECT COALESCE(MAX(position), 0) + 1 FROM tarif_lignes WHERE groupe_id = ?),?,?,?,?)', [$g['id'], $g['id'], ...$lire($l)]);
            }
        }
        foreach ($g['notes'] as $n) {
            $x = tableau(tableau($_POST['notes'] ?? null)[$n['id']] ?? null);
            if ($x !== []) {
                $textes = array_map(fn (string $k): string => texte_propre($x[$k] ?? '', 2000), ['fr', 'he', 'en']);
                if ($textes[0] === '') {
                    throw new TarifRefuse('Le texte français est obligatoire dans « Parfums et précisions »');
                }
                requete('UPDATE tarif_notes SET texte_fr = ?, texte_he = ?, texte_en = ? WHERE id = ?', [...$textes, $n['id']]);
            }
        }
    }
}

/** Remet dans les groupes les valeurs envoyées, après une erreur. */
function groupes_saisis(array $groupes): array
{
    $remplir = function (array $l, array $recu): array {
        foreach (['fr', 'he', 'en'] as $x) {
            $l["nom_$x"] = texte_propre($recu[$x] ?? '', 160);
        }
        $l['valeurs'] = array_map(fn (mixed $v): string => texte_propre($v, 20), array_values(tableau($recu['v'] ?? null)));
        $l['retirer'] = !empty($recu['retirer']);
        return $l;
    };
    foreach ($groupes as &$g) {
        foreach ($g['lignes'] as &$l) {
            $recu = tableau(tableau($_POST['lignes'] ?? null)[$l['id']] ?? null);
            $l = $recu ? $remplir($l, $recu) : $l;
        }
        unset($l);
        foreach ($g['notes'] as &$n) {
            $recu = tableau(tableau($_POST['notes'] ?? null)[$n['id']] ?? null);
            foreach ($recu ? ['fr', 'he', 'en'] : [] as $x) {
                $n["texte_$x"] = texte_propre($recu[$x] ?? '', 2000);
            }
        }
        unset($n);
        foreach (array_slice(tableau(tableau($_POST['nouvelles'] ?? null)[$g['id']] ?? null), 0, 60) as $recu) {
            $g['nouvelles'][] = $remplir([], tableau($recu));
        }
    }
    return $groupes;
}
