<?php
declare(strict_types=1);
// Ontvangt een seintje van main.js bij elke bekeken pagina. Zie inc/bezoek.php.
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/bezoek.php';

header('Cache-Control: no-store');
http_response_code(204);

$tekst = fn(string $naam): string => is_string($_POST[$naam] ?? null) ? substr($_POST[$naam], 0, 500) : '';
$herkomst = (string) parse_url((string) ($_SERVER['HTTP_ORIGIN'] ?? ''), PHP_URL_HOST);
$eigen = (string) preg_replace('~:\d+$~', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
if (!is_post() || $herkomst === '' || strcasecmp($herkomst, $eigen) !== 0
    || bezoek_is_robot((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) || visitor_is_admin()) {
    exit;
}
$pad = bezoek_pad($tekst('pad'), $tekst('soort'));
if ($pad !== null) {
    tel_bezoek($pad, $tekst('bron'));
}
