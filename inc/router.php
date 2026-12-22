<?php
declare(strict_types=1);
// Alleen voor lokaal testen: php -S localhost:8080 inc/router.php
// Doet hetzelfde als de nette adressen in .htaccess.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}
$pad = trim((string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$root = dirname(__DIR__);
if (preg_match('~^(nieuws|fotos)/(\d+)$~', $pad, $m)) {
    $_GET[$m[1] === 'nieuws' ? 'id' : 'album'] = $m[2];
    $pad = $m[1];
} elseif ($pad === 'planning/archief') {
    $_GET['archief'] = '1';
    $pad = 'planning';
} elseif ($pad === 'robots.txt' || $pad === 'sitemap.xml') {
    $pad = substr($pad, 0, -4);
} elseif ($pad === '' || $pad === 'admin') {
    $pad = ltrim($pad . '/index', '/');
}
$bestand = $root . '/' . $pad . '.php';
if (!preg_match('~^(admin/)?[a-z0-9-]+$~', $pad) || !is_file($bestand)) {
    if (is_file($root . '/' . $pad)) {
        return false; // gewoon bestand
    }
    $pad = '404';
    $bestand = $root . '/404.php';
}
$_SERVER['SCRIPT_NAME'] = '/' . $pad . '.php';
chdir(dirname($bestand));
require $bestand;
