<?php
declare(strict_types=1);
// Geserveerd als /sitemap.xml (zie .htaccess): alle openbare pagina's voor zoekmachines,
// met een wijzigingsdatum zodat zoekmachines zien wat vers is.
require_once __DIR__ . '/inc/bootstrap.php';

/** @var array<string, ?string> pad => laatste wijzigingsdatum (YYYY-MM-DD) of null */
$paginas = [
    '' => null,
    'planning.php' => null,
    'fotos.php' => null,
    'nieuws.php' => null,
    'sponsors.php' => null,
    'over-ons.php' => null,
];

$laatste = function (array $data): ?string {
    $data = array_filter($data);
    return $data ? max($data) : null;
};

try {
    // Nieuwsberichten: elk een eigen pagina, met de datum waarop ze zijn toegevoegd
    $nieuwsDatums = [];
    foreach (db()->query('SELECT id, datum, DATE(created_at) AS gewijzigd FROM news WHERE gepubliceerd = 1 ORDER BY id') as $b) {
        $datum = $laatste([$b['datum'], $b['gewijzigd']]);
        $paginas['nieuws.php?id=' . (int) $b['id']] = $datum;
        $nieuwsDatums[] = $datum;
    }
    $paginas['nieuws.php'] = $laatste($nieuwsDatums);

    // Fotoalbums
    $albumDatums = [];
    foreach (db()->query('SELECT id, DATE(created_at) AS gewijzigd FROM albums ORDER BY id') as $a) {
        $paginas['fotos.php?album=' . (int) $a['id']] = $a['gewijzigd'];
        $albumDatums[] = $a['gewijzigd'];
    }
    $paginas['fotos.php'] = $laatste($albumDatums);

    // Planning: de dag waarop voor het laatst een activiteit is toegevoegd of bijgewerkt
    $paginas['planning.php'] = (string) (db()->query('SELECT DATE(MAX(created_at)) FROM events')->fetchColumn() ?: '') ?: null;

    // Startpagina: de verste datum van alles wat erop staat
    $paginas[''] = $laatste([$paginas['nieuws.php'], $paginas['planning.php'], $paginas['fotos.php']]);
} catch (Throwable $fout) {
    // Zonder database tonen we alleen de vaste pagina's, zonder datum.
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($paginas as $pad => $datum) {
    echo '  <url><loc>' . htmlspecialchars(site_url($pad), ENT_XML1) . '</loc>';
    if (is_string($datum) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum)) {
        echo '<lastmod>' . $datum . '</lastmod>';
    }
    echo '</url>' . "\n";
}
echo "</urlset>\n";
