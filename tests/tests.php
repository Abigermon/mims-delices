<?php
// Tests du site complet, avec une base et des photos temporaires. Lancer : php tests/tests.php
declare(strict_types=1);
error_reporting(E_ALL);

$racine = dirname(__DIR__);
$temp = sys_get_temp_dir() . '/mims-tests-' . bin2hex(random_bytes(6));
mkdir($temp);
$secret = bin2hex(random_bytes(32));
$cle = bin2hex(random_bytes(12));
$prise = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($prise, false), ':'), 1);
fclose($prise);
$site = "http://127.0.0.1:$port";
file_put_contents("$temp/config.php", '<?php return ' . var_export([
    'url_site' => $site, 'chemin_admin' => 'porte-de-test', 'cle_installation' => $cle, 'cle_secrete' => $secret,
    'courriel_destinataire' => 'cheffe@example.com', 'courriel_expediteur' => 'site@example.com', 'courriel_mode' => 'journal', 'smtp' => [],
], true) . ';');
$env = ['MIMS_DONNEES' => "$temp/data", 'MIMS_MEDIA' => "$temp/media", 'MIMS_CONFIG' => "$temp/config.php"] + getenv();
$serveur = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', "$racine/public", "$racine/bin/routeur.php"], [['pipe', 'r'], ['file', "$temp/serveur.log", 'w'], ['file', "$temp/serveur.log", 'a']], $tuyaux, $racine, $env);

$total = $rates = 0;
function verifier(string $quoi, bool $bon): void
{
    global $total, $rates;
    $total++;
    if (!$bon) {
        $rates++;
        echo "ÉCHEC  $quoi\n";
    }
}

final class Reponse
{
    public function __construct(public int $code, public string $entetes, public string $corps)
    {
    }

    public function a(string $texte): bool
    {
        return str_contains($this->corps, $texte);
    }

    public function entete(string $nom): string
    {
        return preg_match('~^' . preg_quote($nom) . ':\s*(.+)$~mi', $this->entetes, $m) ? trim($m[1]) : '';
    }
}

final class Visiteur
{
    private array $cookies = [];

    public function aller(string $chemin, ?array $envoi = null, array $entetes = [], string $methode = ''): Reponse
    {
        global $site;
        $c = curl_init($site . $chemin);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $entetes,
            CURLOPT_COOKIE => implode('; ', array_map(fn ($n, $v) => "$n=$v", array_keys($this->cookies), $this->cookies))]);
        if ($envoi !== null) {
            $fichier = array_filter($envoi, fn ($v) => $v instanceof CURLFile);
            curl_setopt($c, CURLOPT_POSTFIELDS, $fichier ? $envoi : http_build_query($envoi));
        }
        if ($methode !== '') {
            curl_setopt($c, CURLOPT_CUSTOMREQUEST, $methode);
        }
        $tout = (string) curl_exec($c);
        $taille = curl_getinfo($c, CURLINFO_HEADER_SIZE);
        $r = new Reponse(curl_getinfo($c, CURLINFO_RESPONSE_CODE), substr($tout, 0, $taille), substr($tout, $taille));
        preg_match_all('~^Set-Cookie:\s*([^=]+)=([^;]*)~mi', $r->entetes, $m, PREG_SET_ORDER);
        foreach ($m as [, $n, $v]) {
            $this->cookies[$n] = $v;
        }
        return $r;
    }

    /** Envoie un formulaire de l'administration avec son jeton. */
    public function poster(string $chemin, array $donnees, array $entetes = []): Reponse
    {
        preg_match('~name="csrf" value="([a-f0-9]+)"~', $this->aller($chemin)->corps, $m);
        return $this->aller($chemin, $donnees + ['csrf' => $m[1] ?? ''], $entetes);
    }

    public function cookies(): array
    {
        return $this->cookies;
    }

    public function reprendre(array $cookies): self
    {
        $this->cookies = $cookies;
        return $this;
    }
}

function base(): PDO
{
    global $temp;
    $b = new PDO("sqlite:$temp/data/mims.sqlite");
    $b->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $b->exec('PRAGMA busy_timeout = 5000');
    return $b;
}

function valeur(string $sql, array $v = []): mixed
{
    $r = base()->prepare($sql);
    $r->execute($v);
    return $r->fetchColumn();
}

function vider_essais(): void
{
    base()->exec('DELETE FROM essais');
}

function courriels(): array
{
    global $temp;
    return is_file("$temp/data/courriels.log") ? array_map(fn ($l) => json_decode($l, true), file("$temp/data/courriels.log")) : [];
}

function tout_effacer(string $dossier): void
{
    foreach (scandir($dossier) as $f) {
        if ($f !== '.' && $f !== '..') {
            is_dir("$dossier/$f") ? tout_effacer("$dossier/$f") : unlink("$dossier/$f");
        }
    }
    rmdir($dossier);
}

try {
    $v = new Visiteur();
    for ($i = 0; $i < 60 && $v->aller('/robots.txt')->code !== 200; $i++) {
        usleep(100000);
    }

    // Pages publiques
    $pages = ['', 'a-propos', 'livraison', 'tarifs', 'contact', 'mentions-legales', 'cgv'];
    foreach (['fr' => '/', 'he' => '/he/', 'en' => '/en/'] as $l => $debut) {
        foreach ($pages as $p) {
            $r = $v->aller($debut . $p);
            verifier("$debut$p répond 200", $r->code === 200);
            verifier("$debut$p a la bonne langue et le bon sens", $r->a("<html lang=\"$l\" dir=\"" . ($l === 'he' ? 'rtl' : 'ltr') . '"'));
            verifier("$debut$p est complète", $r->a('</html>') && !preg_match('~Warning|Notice|Fatal|Texte manquant|momentanément~', $r->corps));
            verifier("$debut$p a un seul h1", substr_count($r->corps, '<h1') === 1);
            verifier("$debut$p donne ses 3 langues", substr_count($r->corps, 'rel="alternate" hreflang=') === 4);
            verifier("$debut$p ne parle pas de l'administration", !$r->a('porte-de-test'));
            verifier("$debut$p ne pose pas de cookie", $r->entete('Set-Cookie') === '');
        }
    }
    $r = $v->aller('/');
    verifier('en-têtes de sécurité', str_contains($r->entete('Content-Security-Policy'), "script-src 'self';") && $r->entete('X-Frame-Options') === 'DENY' && $r->entete('X-Content-Type-Options') === 'nosniff');
    verifier('12 catégories', substr_count($r->corps, 'class="carte"') === 12);
    verifier('3 photos au carrousel', substr_count($r->corps, 'data-aller=') === 3);
    verifier('page inconnue : 404', $v->aller('/nimporte-quoi')->code === 404 && $v->aller('/he/xx')->a('הדף לא נמצא'));
    verifier('POST refusé sur une page simple', $v->aller('/tarifs', ['a' => 1])->code === 405);
    verifier('méthode inconnue refusée', $v->aller('/', null, [], 'DELETE')->code === 405);
    verifier('robots.txt discret', !$v->aller('/robots.txt')->a('porte-de-test'));
    $plan = $v->aller('/sitemap.xml');
    verifier('sitemap : 21 adresses, sans administration', substr_count($plan->corps, '<loc>') === 21 && !$plan->a('porte-de-test') && simplexml_load_string($plan->corps) !== false);
    foreach (['/../config.php', '/..%2fconfig.php', '/%2e%2e/config.php', '/app/base.php', '/data/mims.sqlite', '/.htaccess', '/media/.htaccess', '/index.php'] as $piege) {
        $r = $v->aller($piege);
        verifier("$piege ne livre rien", !$r->a($GLOBALS['secret']) && !$r->a('SQLite format') && !$r->a('<?php') && !$r->a('RewriteEngine'));
    }

    // Tous les prix du fichier de départ sont affichés, dans les 3 langues
    $attendus = [];
    $source = json_decode(file_get_contents("$racine/content/tarifs.json"), true);
    array_walk_recursive($source, function ($x, $cle) use (&$attendus) {
        if (in_array($cle, ['prix', 'M', 'L', 'petits_fours', 'moyen_3_7'], true)) {
            $attendus[] = (string) $x;
        }
    });
    unset($source['pieces_individuelles']['entremet']['minimum']);
    foreach (['/tarifs' => ',', '/he/tarifs' => '.', '/en/tarifs' => '.'] as $adresse => $virgule) {
        $html = $v->aller($adresse)->corps;
        preg_match_all('~class="(?:prix|valeur-prix)">([\d.,]+)\x{A0}₪<~u', $html, $m);
        $vus = array_map(fn ($x) => str_replace($virgule, '.', $x), $m[1]);
        $liste = $attendus;
        // Les minimums de l'entremet (20 et 14) ne sont pas des prix.
        foreach (['20', '14'] as $minimum) {
            unset($liste[array_search($minimum, $liste, true)]);
        }
        sort($vus);
        sort($liste);
        verifier("$adresse : tous les prix (" . count($vus) . '/' . count($liste) . ')', $vus === $liste);
    }
    foreach (['fr', 'he', 'en'] as $l) {
        verifier("aucun nom vide en $l", (int) valeur("SELECT (SELECT COUNT(*) FROM tarif_lignes WHERE nom_$l = '') + (SELECT COUNT(*) FROM categories WHERE nom_$l = '') + (SELECT COUNT(*) FROM tarif_notes WHERE texte_$l = '')") === 0);
    }

    // Contact
    $jeton = function (int $age) use ($secret): string {
        $t = (string) (time() - $age);
        return $t . '.' . hash_hmac('sha256', "contact|$t", $secret);
    };
    $bon = fn (array $x = []) => $x + ['nom' => 'Test', 'email' => 'client@example.com', 'telephone' => '', 'message' => 'Bonjour, un gâteau svp', 'jeton' => $jeton(30)];
    $r = $v->aller('/contact', $bon());
    verifier('message accepté', $r->code === 303 && str_contains($r->entete('Location'), 'merci=1') && count(courriels()) === 1);
    verifier('message transmis avec adresse de réponse', courriels()[0]['repondre'] === 'client@example.com' && str_contains(courriels()[0]['texte'], 'un gâteau svp'));
    verifier('remerciement affiché en hébreu', $v->aller('/he/contact?merci=1')->a('ההודעה שלכם נשלחה'));
    $r = $v->aller('/contact', $bon(['email' => 'pas-un-email', 'nom' => '<script>x</script>']));
    verifier('erreur affichée et saisie échappée', $r->code === 422 && $r->a('adresse email valide') && $r->a('&lt;script&gt;x') && !$r->a('<script>x'));
    $v->aller('/contact', $bon(['site_web' => 'http://robot']));
    verifier('robot pris au piège', count(courriels()) === 1);
    foreach (['trop rapide' => $jeton(0), 'trop vieux' => $jeton(90000), 'faux' => (time() - 30) . '.abc', 'vide' => ''] as $cas => $x) {
        verifier("jeton $cas refusé", $v->aller('/contact', $bon(['jeton' => $x]))->code === 422 && count(courriels()) === 1);
    }
    $v->aller('/contact', $bon(['nom' => "Test\r\nBcc: autre@example.com"]));
    verifier('pas d’en-tête ajouté dans l’email', count(courriels()) === 2 && !str_contains(courriels()[1]['sujet'], "\n"));
    verifier('adresse piégée refusée', $v->aller('/contact', $bon(['email' => "a@example.com\r\nBcc: b@example.com"]))->code === 422);
    for ($i = 0; $i < 5; $i++) {
        $r = $v->aller('/contact', $bon());
    }
    verifier('5 messages par heure au plus', $r->code === 429 && count(courriels()) === 5);
    $r = $v->aller('/contact', ['nom' => ['x'], 'email' => ['x'], 'message' => ['x'], 'jeton' => ['x']]);
    verifier('champs en tableau sans panne', $r->code === 422);
    vider_essais();

    // Installation
    $A = '/porte-de-test';
    $a = new Visiteur();
    verifier('administration fermée avant installation', $a->aller("$A/photos")->entete('Location') === "$A/installation");
    $r = $a->aller("$A/installation");
    verifier('administration hors des moteurs et du cache', str_contains($r->entete('X-Robots-Tag'), 'noindex') && $r->entete('Cache-Control') === 'no-store' && $r->a('noindex'));
    verifier('cookie protégé', (bool) preg_match('~Set-Cookie: mims_admin=[^;]+;.*path=/porte-de-test;.*HttpOnly;.*SameSite=Strict~i', (new Visiteur())->aller("$A/installation")->entetes));
    $mdp = 'Vanille-Pistache-42';
    $creer = ['cle' => $cle, 'email' => 'cheffe@example.com', 'nouveau' => $mdp, 'encore' => $mdp];
    verifier('mauvaise clé refusée', $a->poster("$A/installation", ['cle' => 'faux'] + $creer)->a('incorrecte'));
    verifier('mot de passe court refusé', $a->poster("$A/installation", ['nouveau' => 'court', 'encore' => 'court'] + $creer)->a('12 caractères'));
    $r = $a->poster("$A/installation", $creer);
    verifier('compte créé', $r->code === 303 && valeur('SELECT COUNT(*) FROM administratrice') === 1);
    verifier('mot de passe haché', str_starts_with(valeur('SELECT mot_de_passe FROM administratrice'), '$2y$'));
    verifier('installation impossible deux fois', (new Visiteur())->aller("$A/installation")->entete('Location') === "$A/connexion");

    // Connexion
    foreach (['photos', 'categories', 'tarifs', 'compte'] as $p) {
        verifier("$p fermé sans connexion", (new Visiteur())->aller("$A/$p")->entete('Location') === "$A/connexion");
    }
    $x = new Visiteur();
    verifier('connexion sans jeton refusée', $x->aller("$A/connexion", ['email' => 'cheffe@example.com', 'mot_de_passe' => $mdp])->code === 303 && $x->aller("$A/photos")->code === 303);
    $avant = $x->cookies();
    $r = $x->poster("$A/connexion", ['email' => 'Cheffe@Example.com', 'mot_de_passe' => $mdp]);
    verifier('connexion réussie', $r->code === 303 && $x->aller("$A/photos")->code === 200);
    verifier('numéro de session renouvelé', $avant !== $x->cookies());
    verifier('ancien numéro inutilisable', (new Visiteur())->reprendre($avant)->aller("$A/photos")->code === 303);
    $y = new Visiteur();
    for ($i = 0; $i < 5; $i++) {
        $r = $y->poster("$A/connexion", ['email' => 'cheffe@example.com', 'mot_de_passe' => "faux$i"]);
        verifier('mauvais mot de passe refusé', $r->code === 401);
    }
    verifier('bloqué après 5 erreurs, même avec le bon mot de passe', $y->poster("$A/connexion", ['email' => 'cheffe@example.com', 'mot_de_passe' => $mdp])->code === 429);
    base()->exec('UPDATE essais SET quand = quand - 1000');
    verifier('débloqué après 15 minutes', $y->poster("$A/connexion", ['email' => 'cheffe@example.com', 'mot_de_passe' => $mdp])->code === 303);

    // Photos
    $image = function (string $nom, int $l = 900, int $h = 600) use ($temp): string {
        $i = imagecreatetruecolor($l, $h);
        imagefill($i, 0, 0, imagecolorallocate($i, 200, 150, 90));
        $f = "$temp/$nom";
        str_ends_with($nom, 'png') ? imagepng($i, $f) : (str_ends_with($nom, 'webp') ? imagewebp($i, $f) : imagejpeg($i, $f));
        return $f;
    };
    $json = ['Accept: application/json'];
    $verrines = (int) valeur("SELECT id FROM categories WHERE slug = 'verrines'");
    $compter = fn () => (int) valeur('SELECT COUNT(*) FROM photos WHERE categorie_id = ?', [$verrines]);
    $ajouter = fn (string $f, string $nom) => $a->poster("$A/photos", ['action' => 'ajouter', 'lieu' => (string) $verrines, 'photos[0]' => new CURLFile($f, 'image/jpeg', $nom)], $json);
    foreach (['a.jpg', 'b.png', 'c.webp'] as $f) {
        verifier("$f accepté", $ajouter($image($f), $f)->code === 200);
    }
    verifier('3 photos enregistrées', $compter() === 3);
    $nom = valeur('SELECT fichier FROM photos WHERE categorie_id = ? ORDER BY position LIMIT 1', [$verrines]);
    verifier('image et miniature en webp', getimagesize("$temp/media/$nom.webp")['mime'] === 'image/webp' && getimagesize("$temp/media/$nom-petite.webp")[0] === 700);
    file_put_contents("$temp/faux.jpg", '<?php echo 1;');
    verifier('faux jpg refusé', $ajouter("$temp/faux.jpg", 'x.jpg')->code === 422);
    file_put_contents("$temp/poly.jpg", file_get_contents($image('p.jpg')) . '<?php echo "PIRATE"; ?>');
    $r = $ajouter("$temp/poly.jpg", 'coquin.php');
    $nom2 = valeur('SELECT fichier FROM photos WHERE categorie_id = ? ORDER BY id DESC LIMIT 1', [$verrines]);
    verifier('code caché effacé et nom ignoré', $r->code === 200 && !str_contains(file_get_contents("$temp/media/$nom2.webp"), 'PIRATE') && glob("$temp/media/*.php") === []);
    $i = imagecreatetruecolor(20, 20);
    imagegif($i, "$temp/g.gif");
    verifier('gif refusé', $ajouter("$temp/g.gif", 'g.jpg')->code === 422 && $compter() === 4);
    // Annonce 60000 x 60000 pixels : refusée avant d'être ouverte.
    $png = file_get_contents($image('bombe.png', 10, 10));
    $entete = pack('NN', 60000, 60000) . substr($png, 24, 5);
    file_put_contents("$temp/bombe.png", substr($png, 0, 16) . $entete . pack('N', crc32('IHDR' . $entete)) . substr($png, 33));
    verifier('image géante refusée', $ajouter("$temp/bombe.png", 'b.png')->code === 422);
    verifier('envoi sans connexion refusé', (new Visiteur())->aller("$A/photos", ['action' => 'ajouter', 'photos[0]' => new CURLFile("$temp/a.jpg")], $json)->code === 403);
    $id = (int) valeur('SELECT id FROM photos WHERE fichier = ?', [$nom2]);
    $a->poster("$A/photos", ['action' => 'couverture', 'lieu' => $verrines, 'photo' => $id]);
    verifier('couverture choisie, visible à l’accueil', valeur('SELECT couverture_id FROM categories WHERE id = ?', [$verrines]) === $id && $v->aller('/')->a("$nom2-petite.webp"));
    $a->aller("$A/photos", ['action' => 'supprimer', 'lieu' => $verrines, 'photo' => $id]);
    verifier('suppression sans jeton refusée', $compter() === 4);
    $a->poster("$A/photos", ['action' => 'supprimer', 'lieu' => $verrines, 'photo' => $id]);
    verifier('photo et fichiers supprimés', $compter() === 3 && !is_file("$temp/media/$nom2.webp") && !is_file("$temp/media/$nom2-petite.webp"));
    verifier('couverture remise par défaut', valeur('SELECT couverture_id FROM categories WHERE id = ?', [$verrines]) === null && $v->aller('/')->a("$nom-petite.webp"));
    $trois = (int) valeur("SELECT id FROM photos WHERE emplacement = 'carrousel' ORDER BY position DESC LIMIT 1");
    $a->poster("$A/photos", ['action' => 'premiere', 'lieu' => 'carrousel', 'photo' => $trois]);
    verifier('photo du carrousel mise en premier', valeur("SELECT id FROM photos WHERE emplacement = 'carrousel' ORDER BY position LIMIT 1") === $trois);

    // Catégories
    $a->poster("$A/categories", ['action' => 'enregistrer', 'id' => $verrines, 'nom_fr' => 'Verrines & <b>douceurs</b>', 'nom_he' => 'כוסות', 'nom_en' => '']);
    verifier('nom changé et échappé', $v->aller('/')->a('Verrines &amp; &lt;b&gt;douceurs') && !$v->aller('/')->a('<b>douceurs'));
    verifier('hébreu changé, anglais vide remplacé par le français', $v->aller('/he/')->a('כוסות<') && $v->aller('/en/')->a('Verrines &amp;'));
    $a->poster("$A/categories", ['action' => 'enregistrer', 'nom_fr' => 'Été glacé', 'nom_he' => '', 'nom_en' => '']);
    $a->poster("$A/categories", ['action' => 'enregistrer', 'nom_fr' => 'Été glacé', 'nom_he' => '', 'nom_en' => '']);
    verifier('catégories ajoutées avec des repères uniques', valeur("SELECT COUNT(*) FROM categories WHERE slug IN ('ete-glace', 'ete-glace-2')") === 2);
    verifier('nom vide refusé', $a->poster("$A/categories", ['action' => 'enregistrer', 'nom_fr' => ' '])->code === 303 && valeur("SELECT COUNT(*) FROM categories WHERE nom_fr = ''") === 0);
    $a->poster("$A/categories", ['action' => 'enregistrer', 'parent' => $verrines, 'nom_fr' => 'Sous-test', 'nom_he' => '', 'nom_en' => '']);
    verifier('sous-catégorie ajoutée, anciennes photos toujours visibles', valeur("SELECT parent_id FROM categories WHERE slug = 'sous-test'") === $verrines && $v->aller('/')->a("/media/$nom.webp"));
    $avant = valeur('SELECT position FROM categories WHERE id = ?', [$verrines]);
    $a->poster("$A/categories", ['action' => 'monter', 'id' => $verrines]);
    verifier('ordre changé', valeur('SELECT position FROM categories WHERE id = ?', [$verrines]) === $avant - 1);
    $a->poster("$A/categories", ['action' => 'archiver', 'id' => $verrines]);
    verifier('archivée : cachée du site mais gardée', !$v->aller('/')->a('cat-verrines') && $compter() === 3 && $a->aller("$A/categories")->a('Archives'));
    $a->poster("$A/categories", ['action' => 'retablir', 'id' => $verrines]);
    verifier('rétablie', $v->aller('/')->a('cat-verrines'));

    // Tarifs
    $g = (int) valeur("SELECT id FROM tarif_groupes WHERE cle = 'mini-viennoiseries'");
    $l = base()->query("SELECT id FROM tarif_lignes WHERE groupe_id = $g ORDER BY position")->fetchAll(PDO::FETCH_COLUMN);
    $r = $a->poster("$A/tarifs", ['rubrique' => 'petit-dejeuner', 'lignes' => [$l[0] => ['fr' => 'Pain au chocolat', 'he' => 'א', 'en' => 'B', 'v' => ['12,75']], $l[1] => ['retirer' => '1', 'fr' => 'x', 'v' => ['']]],
        'nouvelles' => [$g => [['fr' => 'Roulé test', 'he' => '', 'en' => '', 'v' => ['9']], ['fr' => '', 'v' => ['']]]]]);
    $page = $v->aller('/tarifs');
    verifier('prix modifié, ligne retirée, ligne ajoutée', $r->code === 303 && $page->a("12,75\u{A0}₪") && !$page->a('>Croissant<') && $page->a('Roulé test') && $page->a('Brioche'));
    verifier('prix en anglais avec un point', $v->aller('/en/tarifs')->a("12.75\u{A0}₪"));
    foreach (['abc', '-5', '1e3', '', '6,555'] as $faux) {
        $r = $a->poster("$A/tarifs", ['rubrique' => 'petit-dejeuner', 'lignes' => [$l[0] => ['fr' => 'Nom changé', 'he' => '', 'en' => '', 'v' => [$faux]]]]);
        verifier("prix « $faux » refusé, rien d’enregistré, saisie gardée", $r->code === 422 && $r->a('Nom changé') && valeur('SELECT nom_fr FROM tarif_lignes WHERE id = ?', [$l[0]]) === 'Pain au chocolat');
    }
    verifier('envoi mal formé sans panne', $a->poster("$A/tarifs", ['rubrique' => 'petit-dejeuner', 'lignes' => 'x', 'nouvelles' => [$g => 'x'], 'notes' => 'x'])->code === 303);
    foreach (['gateaux', 'tartes', 'pieces', 'receptions', 'petit-dejeuner'] as $rub) {
        verifier("tarifs $rub s’affiche", $a->aller("$A/tarifs?rubrique=$rub")->code === 200);
    }
    $note = (int) valeur("SELECT n.id FROM tarif_notes n JOIN tarif_groupes g ON g.id = n.groupe_id WHERE g.cle = 'gateaux' ORDER BY n.position LIMIT 1");
    $a->poster("$A/tarifs", ['rubrique' => 'gateaux', 'notes' => [$note => ['fr' => 'Rose, Violette.', 'he' => 'ורד', 'en' => 'Rose']]]);
    verifier('parfums modifiés', $v->aller('/tarifs')->a('Rose, Violette.') && $v->aller('/he/tarifs')->a('ורד'));

    // Mot de passe oublié
    vider_essais();
    $n = count(courriels());
    $z = new Visiteur();
    $z->poster("$A/oubli", ['email' => 'inconnu@example.com']);
    verifier('pas d’email pour une adresse inconnue', count(courriels()) === $n);
    $inconnu = $z->aller("$A/connexion")->corps;
    $z->poster("$A/oubli", ['email' => 'cheffe@example.com']);
    verifier('même réponse que l’adresse existe ou non', preg_replace('~value="[a-f0-9]{64}"~', '', $inconnu) === preg_replace('~value="[a-f0-9]{64}"~', '', $z->aller("$A/connexion")->corps));
    preg_match('~\?jeton=([a-f0-9]{64})~', courriels()[$n]['texte'], $m);
    verifier('lien envoyé, jeton haché dans la base', isset($m[1]) && valeur('SELECT jeton FROM administratrice') === hash('sha256', $m[1]));
    $lien = "$A/nouveau-mot-de-passe?jeton=" . $m[1];
    verifier('faux jeton refusé', $z->aller("$A/nouveau-mot-de-passe?jeton=" . str_repeat('0', 64))->code === 303);
    base()->exec('UPDATE administratrice SET jeton_expire = 1');
    verifier('lien expiré refusé', $z->aller($lien)->code === 303);
    base()->exec('UPDATE administratrice SET jeton_expire = ' . (time() + 3600));
    $neuf = 'Nouveau-Caramel-77';
    $r = $z->poster($lien, ['jeton' => $m[1], 'nouveau' => $neuf, 'encore' => $neuf]);
    verifier('mot de passe changé par le lien', $r->code === 303 && password_verify($neuf, valeur('SELECT mot_de_passe FROM administratrice')));
    verifier('lien à usage unique', $z->aller($lien)->entete('Location') === "$A/oubli");
    verifier('les anciennes connexions sont fermées', $a->aller("$A/photos")->code === 303);
    verifier('ancien mot de passe refusé', $z->poster("$A/connexion", ['email' => 'cheffe@example.com', 'mot_de_passe' => $mdp])->code === 401);
    $a->poster("$A/connexion", ['email' => 'cheffe@example.com', 'mot_de_passe' => $neuf]);
    verifier('nouveau mot de passe accepté', $a->aller("$A/photos")->code === 200);
    verifier('trois demandes par heure au plus', (function () use ($z, $A) {
        for ($i = 0; $i < 3; $i++) {
            $z->poster("$A/oubli", ['email' => 'inconnu@example.com']);
        }
        return $z->aller("$A/oubli")->a('Trop de demandes');
    })());

    // Compte et déconnexion
    verifier('changement refusé sans le mot de passe actuel', $a->poster("$A/compte", ['email' => 'pirate@example.com', 'actuel' => 'faux'])->code === 303 && valeur('SELECT email FROM administratrice') === 'cheffe@example.com');
    $a->poster("$A/compte", ['email' => 'nouvelle@example.com', 'actuel' => $neuf, 'nouveau' => $mdp, 'encore' => $mdp]);
    verifier('email et mot de passe changés', valeur('SELECT email FROM administratrice') === 'nouvelle@example.com' && password_verify($mdp, valeur('SELECT mot_de_passe FROM administratrice')) && $a->aller("$A/photos")->code === 200);
    $garde = $a->cookies();
    $a->poster("$A/photos", ['action' => 'rien']);
    preg_match('~name="csrf" value="([a-f0-9]+)"~', $a->aller("$A/photos")->corps, $m);
    $a->aller("$A/deconnexion", ['csrf' => $m[1]]);
    verifier('déconnexion', $a->aller("$A/photos")->code === 303 && (new Visiteur())->reprendre($garde)->aller("$A/photos")->code === 303);

    $journal = is_file("$temp/data/erreurs.log") ? file_get_contents("$temp/data/erreurs.log") : '';
    verifier("aucune erreur PHP :\n$journal", $journal === '');
} finally {
    proc_terminate($serveur);
    proc_close($serveur);
    tout_effacer($temp);
}
echo $rates === 0 ? "Tout va bien : $total vérifications.\n" : "$rates échec(s) sur $total vérifications.\n";
exit($rates === 0 ? 0 : 1);
