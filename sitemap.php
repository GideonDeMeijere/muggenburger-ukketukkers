<?php
declare(strict_types=1);
// Geserveerd als /sitemap.xml (zie .htaccess): alle openbare pagina's voor zoekmachines.
require_once __DIR__ . '/inc/bootstrap.php';

$paginas = ['', 'planning.php', 'fotos.php', 'over-ons.php'];
try {
    foreach (db()->query('SELECT id FROM albums ORDER BY id') as $album) {
        $paginas[] = 'fotos.php?album=' . (int) $album['id'];
    }
} catch (Throwable $fout) {
    // Zonder database tonen we alleen de vaste pagina's.
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($paginas as $pad) {
    echo '  <url><loc>' . htmlspecialchars(site_url($pad), ENT_XML1) . '</loc></url>' . "\n";
}
echo "</urlset>\n";
