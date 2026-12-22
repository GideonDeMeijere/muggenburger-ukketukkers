<?php
declare(strict_types=1);
// Geserveerd als /robots.txt (zie .htaccess).
require_once __DIR__ . '/inc/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
echo "Disallow: /admin/\n";
echo "Disallow: /install/\n";
echo "\n";
echo 'Sitemap: ' . site_url('sitemap.xml') . "\n";
