<?php
declare(strict_types=1);

const TAILLE_MAX_FICHIER = 20 * 1024 * 1024;
const PIXELS_MAX = 50_000_000;

final class ImageRefusee extends RuntimeException
{
}

/**
 * Vérifie le vrai type du fichier, puis recrée l'image en webp (grande + miniature).
 * Recréer l'image supprime tout contenu caché et les données de la photo (lieu, appareil).
 * @return array{0:string,1:int,2:int} nom sans extension, largeur, hauteur
 */
function enregistrer_image(string $source): array
{
    if (!is_file($source) || filesize($source) > TAILLE_MAX_FICHIER) {
        throw new ImageRefusee('Photo trop lourde (20 Mo maximum).');
    }
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($source);
    $infos = @getimagesize($source);
    if (!in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true) || !$infos || $infos['mime'] !== $type) {
        throw new ImageRefusee('Format refusé : seulement jpg, png ou webp.');
    }
    [$largeur, $hauteur] = $infos;
    if ($largeur < 1 || $hauteur < 1 || $largeur * $hauteur > PIXELS_MAX) {
        throw new ImageRefusee('Photo trop grande (50 millions de pixels maximum).');
    }
    @ini_set('memory_limit', '512M');
    $image = match ($type) {
        'image/jpeg' => @imagecreatefromjpeg($source),
        'image/png' => @imagecreatefrompng($source),
        'image/webp' => @imagecreatefromwebp($source),
    };
    if (!$image) {
        throw new ImageRefusee('Photo illisible ou abîmée.');
    }
    $image = redresser($image, $source, $type);
    if (!is_dir(DOSSIER_MEDIA) && !mkdir(DOSSIER_MEDIA, 0755, true)) {
        throw new RuntimeException('Dossier media impossible à créer.');
    }
    $nom = bin2hex(random_bytes(12));
    $grande = reduire($image, 1800);
    $petite = reduire($image, 700);
    if (!imagewebp($grande, DOSSIER_MEDIA . "/$nom.webp", 86) || !imagewebp($petite, DOSSIER_MEDIA . "/$nom-petite.webp", 84)) {
        supprimer_image($nom);
        throw new RuntimeException('Écriture impossible dans le dossier media.');
    }
    return [$nom, imagesx($grande), imagesy($grande)];
}

/** Applique l'orientation enregistrée par le téléphone. */
function redresser(GdImage $image, string $source, string $type): GdImage
{
    if ($type !== 'image/jpeg' || !function_exists('exif_read_data')) {
        return $image;
    }
    $angle = match ((int) ((@exif_read_data($source) ?: [])['Orientation'] ?? 1)) {
        3 => 180, 6 => -90, 8 => 90, default => 0,
    };
    return $angle === 0 ? $image : imagerotate($image, $angle, 0);
}

function reduire(GdImage $image, int $cote): GdImage
{
    $l = imagesx($image);
    $h = imagesy($image);
    $rapport = min(1, $cote / max($l, $h));
    $nl = max(1, (int) round($l * $rapport));
    $nh = max(1, (int) round($h * $rapport));
    $copie = imagecreatetruecolor($nl, $nh);
    imagealphablending($copie, false);
    imagesavealpha($copie, true);
    imagecopyresampled($copie, $image, 0, 0, 0, 0, $nl, $nh, $l, $h);
    return $copie;
}

function supprimer_image(string $nom): void
{
    if (preg_match('~^[a-f0-9]{24}$~', $nom)) {
        foreach (['', '-petite'] as $suffixe) {
            @unlink(DOSSIER_MEDIA . "/$nom$suffixe.webp");
        }
    }
}
