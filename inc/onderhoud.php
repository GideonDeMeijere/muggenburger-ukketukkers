<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const ONDERHOUD_STANDAARD_TEKST = "De website van de Muggenburger Ukketukkers krijgt een opknapbeurt. We bouwen de wagen nog even af, kom snel terug!";

/** Staat de onderhoudsmodus aan? Standaard aan tot een beheerder hem uitzet. */
function maintenance_on(): bool
{
    return setting('onderhoud', '1') === '1';
}

/** Is de bezoeker een ingelogde beheerder? Start alleen een sessie als er al een sessiecookie is. */
function visitor_is_admin(): bool
{
    if (!isset($_COOKIE['ukketukkers'])) {
        return false;
    }
    require_once __DIR__ . '/auth.php';
    return current_user() !== null; // ook controleren of het account nog bestaat
}

/** Toon de onderhoudspagina (of de slagboom) aan gewone bezoekers en stop daarna. */
function maintenance_gate(): void
{
    if (!maintenance_on() || visitor_is_admin()) {
        return;
    }

    // Alleen de voorpagina is de bouwplaats; op alle andere pagina's gaat de slagboom dicht
    if (basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'index.php') {
        onderhoud_404(true);
    }

    require_once __DIR__ . '/layout.php';
    require_once __DIR__ . '/stoet.php';

    http_response_code(503);
    header('Retry-After: 3600');
    header('X-Robots-Tag: noindex');
    $facebook = setting('facebook');
    $instagram = setting('instagram');
    $tekst = setting('onderhoud_tekst') ?: ONDERHOUD_STANDAARD_TEKST;
    onderhoud_kop('Even geduld');
    ?>
<main class="onderhoud">
    <div class="onderhoud-text">
        <p class="onderhoud-brand"><?= mascot_svg('onderhoud-mascot') ?> Muggenburger Ukketukkers</p>
        <h1 class="onderhoud-title">Even geduld, de wagen wordt opgebouwd</h1>
        <div class="onderhoud-lead"><?= paragraphs($tekst) ?></div>
        <div class="bouw-paneel" data-bouw hidden>
            <button class="btn bouw-knop" type="button">Timmer erop los!</button>
            <p class="bouw-status" aria-live="polite">Help ons de hoofdwagen af te bouwen: elke klik is een onderdeel.</p>
        </div>
        <?php if ($facebook || $instagram): ?>
            <p class="hero-actions">
                <?php if ($instagram): ?><a class="btn btn-ghost" href="<?= e($instagram) ?>" rel="noopener">Volg ons op Instagram</a><?php endif; ?>
                <?php if ($facebook): ?><a class="btn btn-ghost" href="<?= e($facebook) ?>" rel="noopener">Volg ons op Facebook</a><?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
    <div class="stoet-vak"><?= stoet_svg(setting('editie', '90'), true) ?></div>
</main>
<div class="onderhoud-band" aria-hidden="true"></div>
</body>
</html>
<?php
    exit;
}

/** Het begin van een losse onderhoudspagina, tot en met <body>. */
function onderhoud_kop(string $titel, string $bodyKlasse = 'page-onderhoud'): void
{
    ?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($titel) ?> – Muggenburger Ukketukkers</title>
<meta name="theme-color" content="#D7141A">
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=28">
<script src="<?= e(url('assets/js/main.js')) ?>?v=18" defer></script>
</head>
<body class="<?= e($bodyKlasse) ?>" data-tel="<?= e(url('tel.php')) ?>" data-tel-soort="onderhoud">
<?php
}

/**
 * De slagboom, terwijl de onderhoudspagina aanstaat. Een pagina die wel bestaat krijgt status 503
 * (tijdelijk dicht) in plaats van 404, anders halen zoekmachines hem uit de resultaten.
 */
function onderhoud_404(bool $bestaat = false): void
{
    require_once __DIR__ . '/layout.php';
    require_once __DIR__ . '/stoet.php';

    if ($bestaat) {
        http_response_code(503);
        header('Retry-After: 3600');
    } else {
        http_response_code(404);
    }
    header('X-Robots-Tag: noindex');
    onderhoud_kop($bestaat ? 'Nog even dicht' : 'Pagina niet gevonden', 'page-pech-onderhoud');
    ?>
<header class="site-header">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <?= mascot_svg('brand-mascot') ?>
        <span class="brand-name">Muggenburger Ukketukkers</span>
    </a>
</header>
<main>
<section class="pech">
    <div class="pech-tekst">
        <p class="pech-code" aria-hidden="true">404</p>
        <h1>Netjes geprobeerd, maar om het onderhoud kom je niet heen!</h1>
        <p>Dacht je via een ander adres stiekem langs de onderhoudspagina te glippen? Elke achterdeur zit op slot en de Raad van Elf houdt de wacht. Zelfs de polonaise wordt hier teruggestuurd.</p>
        <p><?= $bestaat ? 'Deze pagina gaat pas open als de hele website klaar is.' : 'Deze pagina bestaat niet, en de rest van de website is nog in aanbouw.' ?> Ga terug naar de bouwplaats en timmer mee aan de hoofdwagen. Hoe sneller die af is, hoe sneller de deuren opengaan.</p>
        <p class="pech-knoppen"><a class="btn btn-red" href="<?= e(url('index.php')) ?>">Terug naar de bouwplaats</a></p>
    </div>
    <div class="pech-plaat"><?= slagboom_svg() ?></div>
</section>
</main>
<div class="onderhoud-band" aria-hidden="true"></div>
</body>
</html>
<?php
    exit;
}
