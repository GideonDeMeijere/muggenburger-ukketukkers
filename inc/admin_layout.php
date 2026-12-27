<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';

function admin_header(string $title, string $active = ''): void
{
    $user = current_user();
    $nav = [
        'dashboard' => ['admin/index.php', 'Overzicht'],
        'planning' => ['admin/planning.php', 'Planning'],
        'fotos' => ['admin/fotos.php', "Foto's"],
        'nieuws' => ['admin/nieuws.php', 'Nieuws'],
        'sponsors' => ['admin/sponsors.php', 'Sponsors'],
        'teksten' => ['admin/teksten.php', 'Teksten'],
        'bezoekers' => ['admin/bezoekers.php', 'Bezoekers'],
        'gebruikers' => ['admin/gebruikers.php', 'Beheerders'],
    ];
    ?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> – Beheer Ukketukkers</title>
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>?v=3">
<script src="<?= e(url('assets/js/admin.js')) ?>?v=2" defer></script>
</head>
<body>
<header class="admin-bar">
    <a class="admin-brand" href="<?= e(url('admin/index.php')) ?>"><?= mascot_svg('admin-mascot') ?> Beheer</a>
    <nav class="admin-nav" aria-label="Beheermenu">
        <?php foreach ($nav as $key => [$href, $label]): ?>
            <a href="<?= e(url($href)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-user">
        <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Website bekijken</a>
        <form method="post" action="<?= e(url('admin/logout.php')) ?>">
            <?= csrf_field() ?>
            <button class="link-button">Uitloggen<?= $user ? ' (' . e($user['naam']) . ')' : '' ?></button>
        </form>
    </div>
</header>
<main class="admin-main">
    <h1><?= e($title) ?></h1>
    <?php foreach (take_flashes() as $f): ?>
        <p class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></p>
    <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    echo "</main>\n</body>\n</html>\n";
}
