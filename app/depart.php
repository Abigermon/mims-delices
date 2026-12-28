<?php
declare(strict_types=1);

/** Premier remplissage : catégories, photos provisoires et tarifs de content/. */
function remplir_base(PDO $pdo): void
{
    $lire = fn (string $nom): array => json_decode((string) file_get_contents(RACINE . "/content/$nom"), true, 32, JSON_THROW_ON_ERROR);
    $executer = function (string $sql, array $valeurs) use ($pdo): int {
        $pdo->prepare($sql)->execute($valeurs);
        return (int) $pdo->lastInsertId();
    };

    $photo = function (string $source, string $emplacement, ?int $categorie, int $position) use ($executer): int {
        [$nom, $largeur, $hauteur] = enregistrer_image(RACINE . "/content/photos-depart/$source");
        return $executer('INSERT INTO photos (categorie_id, emplacement, fichier, largeur, hauteur, position, creee_le) VALUES (?,?,?,?,?,?,?)', [$categorie, $emplacement, $nom, $largeur, $hauteur, $position, time()]);
    };
    $categorie = function (array $c, ?int $parent, int $position) use (&$categorie, $executer, $photo): void {
        $id = $executer('INSERT INTO categories (parent_id, slug, nom_fr, nom_he, nom_en, position) VALUES (?,?,?,?,?,?)', [$parent, $c['slug'], $c['fr'], $c['he'], $c['en'], $position]);
        foreach ($c['photos'] ?? [] as $i => $source) {
            $photo($source, 'galerie', $id, $i + 1);
        }
        foreach ($c['sous'] ?? [] as $i => $sous) {
            $categorie($sous, $id, $i + 1);
        }
    };
    foreach ($lire('categories.json') as $i => $c) {
        $categorie($c, null, $i + 1);
    }
    foreach (['carrousel-gateau.jpg', 'carrousel-tarte.jpg', 'mazal-tov.jpg'] as $i => $source) {
        $photo($source, 'carrousel', null, $i + 1);
    }

    $T = $lire('tarifs.json');
    $tr = $lire('tarifs-traductions.json');
    $trois = function (string $fr, string $liste) use ($tr): array {
        if (preg_match('~^[\d/ –-]+ cm$~u', $fr)) {
            return [$fr, str_replace('cm', 'ס״מ', $fr), $fr];
        }
        if (preg_match('~^Plateau de (\d+) (pièces|unités)$~u', $fr, $m)) {
            return [$fr, "מגש של $m[1] יחידות", "Platter of $m[1] pieces"];
        }
        if (!isset($tr[$liste][$fr])) {
            throw new RuntimeException("Traduction manquante : $fr");
        }
        return [$fr, ...$tr[$liste][$fr]];
    };
    $phrase = fn (string $cle, string $fr, array $v = []): array => [vsprintf($fr, $v), vsprintf($tr['phrases'][$cle][0], $v), vsprintf($tr['phrases'][$cle][1], $v)];

    $position = 0;
    $groupe = function (string $rubrique, string $cle, string $titre, array $colonnes, array $lignes, array $notes = []) use (&$position, $executer, $trois): void {
        // La première colonne nomme la ligne ; les autres sont des prix, sauf « Parts ».
        $c = array_map(fn (string $n): array => array_combine(['fr', 'he', 'en'], $trois($n, 'colonnes')) + ['type' => $n === 'Parts' ? 'texte' : 'prix'], $colonnes);
        $id = $executer('INSERT INTO tarif_groupes (rubrique, cle, position, titre_fr, titre_he, titre_en, colonnes) VALUES (?,?,?,?,?,?,?)', [$rubrique, $cle, ++$position, ...($titre === '' ? ['', '', ''] : $trois($titre, 'titres')), json_encode($c, JSON_UNESCAPED_UNICODE)]);
        foreach ($lignes as $i => [$nom, $valeurs]) {
            $executer('INSERT INTO tarif_lignes (groupe_id, position, nom_fr, nom_he, nom_en, valeurs) VALUES (?,?,?,?,?,?)', [$id, $i + 1, ...$trois($nom, 'noms'), json_encode($valeurs, JSON_UNESCAPED_UNICODE)]);
        }
        foreach ($notes as $i => [$titreNote, $textes]) {
            $executer('INSERT INTO tarif_notes (groupe_id, position, titre_fr, titre_he, titre_en, texte_fr, texte_he, texte_en) VALUES (?,?,?,?,?,?,?,?)', [$id, $i + 1, ...($titreNote === '' ? ['', '', ''] : $trois($titreNote, 'titres')), ...$textes]);
        }
    };
    $liste = fn (array $lignes): array => array_map(fn (array $l): array => [$l['nom'], [$l['prix']]], $lignes);
    $tailles = function (array $a, array $b): array {
        return array_map(function (array $x, array $y): array {
            if ($x['diametre_cm'] !== $y['diametre_cm'] || $x['parts'] !== $y['parts']) {
                throw new RuntimeException('Tailles différentes dans tarifs.json');
            }
            return [$x['diametre_cm'] . ' cm', [str_replace('-', '–', $x['parts']), $x['prix'], $y['prix']]];
        }, $a, $b);
    };
    $enumerer = fn (array $noms): array => array_map(fn (int $i): string => implode(', ', array_map(fn (string $n): string => $trois($n, 'noms')[$i], $noms)) . '.', [0, 1, 2]);
    $supplement = fn (array $x): array => ['', $phrase('supplement', 'Supplément sans gluten : +%s ₪. Plaque de vœux (10 mots max) : %s ₪.', [$x['supplement_sans_gluten'], $x['plaque_de_voeux_10_mots_max']])];

    $g = $T['gateaux_entremets'];
    $groupe('gateaux', 'gateaux', '', ['Diamètre', 'Parts', 'Déco standard', 'Déco à thème'], $tailles($g['deco_standard'], $g['deco_a_theme']), [
        ['Parfums, 3 au choix', $enumerer($g['parfums_3_au_choix'])], ['', $phrase('couleur', $g['note'] . '.')], $supplement($g)]);
    $groupe('gateaux', 'gateaux-rectangulaires', 'Forme rectangulaire', ['Format', 'Prix'], $liste($g['rectangulaire']));

    $a = $T['tartes'];
    $groupe('tartes', 'tartes', '', ['Diamètre', 'Parts', 'Classique', 'Composée'], $tailles($a['classique']['tailles'], $a['composee']['tailles']), [
        ['Parfums, tarte classique', $enumerer($a['classique']['parfums'])], ['Parfums, tarte composée, 3 au choix', $enumerer($a['composee']['parfums_3_au_choix'])], $supplement($a)]);
    $groupe('tartes', 'tartes-rectangulaires', 'Forme rectangulaire, 19/9 cm', ['Format', 'Prix'], $liste($a['rectangulaire_19x9']));
    $groupe('tartes', 'number-cake', 'Number cake ou lettre', ['Format', 'M', 'L'], array_map(fn (array $l): array => [$l['nom'], [$l['M'], $l['L']]], $a['number_cake_ou_lettre']));

    $p = $T['pieces_individuelles'];
    $parParfum = fn (string $cle): array => [['', $phrase('minimum_parfum', 'Minimum %s unités par parfum', [$p[$cle]['minimum_par_parfum']])]];
    $groupe('pieces', 'tartelette', 'Tartelette', ['Parfum', 'Prix'], $liste($p['tartelette']));
    $groupe('pieces', 'eclair', 'Éclair / Choux / Gland', ['Parfum', 'Prix'], $liste($p['eclair_choux_gland']));
    $groupe('pieces', 'entremet', 'Entremet', ['Parfum', 'Petits fours', 'Moyen 3/7'], array_map(fn (array $l): array => [$l['nom'], [$l['petits_fours'], $l['moyen_3_7']]], $p['entremet']['lignes']), [
        ['', $phrase('minimum_entremet', 'Minimum : %s petits fours, %s moyens', [$p['entremet']['minimum']['petits_fours'], $p['entremet']['minimum']['moyen_3_7']])]]);
    $groupe('pieces', 'dome', 'Dôme / Bouchée', ['Parfum', 'Prix'], $liste($p['dome_bouchee']['lignes']), $parParfum('dome_bouchee'));
    $groupe('pieces', 'verrines', 'Verrines', ['Parfum', 'Prix'], $liste($p['verrines']['lignes']), $parParfum('verrines'));
    $groupe('pieces', 'macaron', 'Macaron', ['Parfum', 'Prix'], $liste($p['macaron']['lignes']), $parParfum('macaron'));
    $groupe('pieces', 'autres', 'Autres', ['Parfum', 'Prix'], $liste($p['autres']['lignes']), [['', $phrase('minimum_autres', $p['autres']['note'])]]);
    $groupe('pieces', 'chocolat', 'Chocolat', ['Parfum', 'Prix'], $liste($p['chocolat']));

    $r = $T['receptions'];
    $groupe('receptions', 'petits-fours-sales', 'Petits fours salés', ['Format', 'Prix'], $liste($r['petits_fours_sales']));
    $groupe('receptions', 'petits-fours-sucres', 'Petits fours sucrés', ['Format', 'Prix'], $liste($r['petits_fours_sucres']));
    $groupe('receptions', 'beignets', 'Beignets', ['Format', 'Prix'], $liste($r['beignets']));

    $d = $T['petit_dejeuner'];
    $groupe('petit-dejeuner', 'mini-viennoiseries', 'Mini viennoiseries (halavi)', ['Format', 'Prix'], $liste($d['mini_viennoiseries_halavi']));
    $groupe('petit-dejeuner', 'biscuits', 'Biscuits (parve)', ['Format', 'Prix'], $liste($d['biscuits_parve']));
}
