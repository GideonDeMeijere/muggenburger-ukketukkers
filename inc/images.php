<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const MAX_UPLOAD_BYTES = 15 * 1024 * 1024;
const PHOTO_MAX_SIDE = 1920;
const THUMB_MAX_SIDE = 640;

/**
 * Verwerk één geüpload bestand: controleer dat het echt een foto is,
 * draai hem rechtop, verklein hem en maak een thumbnail.
 * Geeft ['bestand' => ..., 'thumb' => ..., 'breedte' => ..., 'hoogte' => ...] terug.
 *
 * @throws RuntimeException met een melding voor de beheerder
 */
function process_photo_upload(string $tmpPath, int $error, int $size, string $originalName): array
{
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException("$originalName is te groot. Maximaal 15 MB per foto.");
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException("$originalName kon niet worden geüpload. Probeer het opnieuw.");
    }
    if ($size > MAX_UPLOAD_BYTES) {
        throw new RuntimeException("$originalName is te groot. Maximaal 15 MB per foto.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
    $allowed = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($tmpPath) === false) {
        throw new RuntimeException("$originalName is geen JPG-, PNG- of WebP-foto.");
    }

    @ini_set('memory_limit', '512M');
    $image = match ($allowed[$mime]) {
        'jpeg' => @imagecreatefromjpeg($tmpPath),
        'png' => @imagecreatefrompng($tmpPath),
        'webp' => @imagecreatefromwebp($tmpPath),
    };
    if (!$image) {
        throw new RuntimeException("$originalName kon niet worden gelezen. Is het bestand beschadigd?");
    }

    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmpPath);
        $image = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }

    $name = date('Y') . '-' . bin2hex(random_bytes(10)) . '.jpg';
    $full = resize_to_jpeg($image, PHOTO_MAX_SIDE, UPLOAD_DIR . '/' . $name, 84);
    resize_to_jpeg($image, THUMB_MAX_SIDE, UPLOAD_DIR . '/thumbs/' . $name, 78);
    imagedestroy($image);

    return ['bestand' => $name, 'thumb' => 'thumbs/' . $name, 'breedte' => $full[0], 'hoogte' => $full[1]];
}

/** @return array{0:int,1:int} de nieuwe afmetingen */
function resize_to_jpeg(GdImage $src, int $maxSide, string $target, int $quality): array
{
    $w = imagesx($src);
    $h = imagesy($src);
    $scale = min(1, $maxSide / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));

    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // transparantie wordt wit
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imageinterlace($dst, true);
    if (!imagejpeg($dst, $target, $quality)) {
        imagedestroy($dst);
        throw new RuntimeException('De foto kon niet worden opgeslagen. Is de map uploads schrijfbaar?');
    }
    imagedestroy($dst);
    return [$nw, $nh];
}

function delete_photo_files(array $photo): void
{
    foreach ([$photo['bestand'], $photo['thumb']] as $file) {
        $path = str_starts_with($file, 'thumbs/') ? UPLOAD_DIR . '/thumbs/' . basename($file) : UPLOAD_DIR . '/' . basename($file);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
