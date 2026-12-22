<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/onderhoud.php';

/** De mascotte: een mug met narrenkap. */
function mascot_svg(string $class = 'mascot'): string
{
    return <<<SVG
<svg class="{$class}" viewBox="0 0 240 240" role="img" aria-label="Mug met narrenkap, de mascotte van de Ukketukkers">
  <g stroke="#3B0A0D" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
    <g class="mascot-wings">
      <ellipse cx="72" cy="118" rx="44" ry="20" transform="rotate(-28 72 118)" fill="#fff" fill-opacity=".9"/>
      <ellipse cx="168" cy="118" rx="44" ry="20" transform="rotate(28 168 118)" fill="#fff" fill-opacity=".9"/>
    </g>
    <path d="M104 178 L82 214 M120 184 L120 222 M136 178 L158 214" fill="none"/>
    <ellipse cx="120" cy="164" rx="28" ry="36" fill="#D7141A"/>
    <path d="M95 156 Q120 166 145 156 M97 174 Q120 184 143 174" fill="none" stroke="#FFD21F" stroke-width="6"/>
    <circle cx="120" cy="104" r="34" fill="#FFD21F"/>
    <path d="M106 124 L64 150" fill="none" stroke-width="5"/>
    <circle cx="106" cy="98" r="11" fill="#fff"/>
    <circle cx="136" cy="98" r="11" fill="#fff"/>
    <circle cx="108" cy="100" r="4.5" fill="#3B0A0D" stroke="none"/>
    <circle cx="134" cy="100" r="4.5" fill="#3B0A0D" stroke="none"/>
    <path d="M110 116 Q122 126 134 114" fill="none" stroke-width="4"/>
    <path d="M88 82 L70 34 L104 70 Z" fill="#D7141A"/>
    <path d="M104 72 L120 18 L136 72 Z" fill="#FFD21F"/>
    <path d="M136 70 L170 34 L152 82 Z" fill="#D7141A"/>
    <path d="M86 84 Q120 66 154 84 L150 92 Q120 76 90 92 Z" fill="#3B0A0D"/>
    <circle cx="70" cy="32" r="7" fill="#FFD21F"/>
    <circle cx="120" cy="16" r="7" fill="#D7141A"/>
    <circle cx="170" cy="32" r="7" fill="#FFD21F"/>
  </g>
</svg>
SVG;
}

function page_header(string $title, string $active = '', string $description = '', string $canonical = '', array $schema = []): void
{
    maintenance_gate();
    $canonical = site_url($canonical);
    $deelplaatje = site_url('assets/img/deelplaatje.png');
    $schema[] = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => site_url('#vereniging'),
        'name' => 'C.V. Muggenburger Ukketukkers',
        'alternateName' => 'Muggenburger Ukketukkers',
        'description' => 'De oudste carnavalsvereniging boven het IJ, uit Schagen (tijdens carnaval: Muggenburg).',
        'url' => site_url(),
        'logo' => site_url('assets/img/favicon.svg'),
        'image' => $deelplaatje,
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Schagen', 'addressCountry' => 'NL'],
        'sameAs' => array_values(array_filter([setting('facebook'), setting('instagram')])),
    ];
    $nav = [
        'home' => ['index.php', 'Home'],
        'planning' => ['planning.php', 'Planning'],
        'fotos' => ['fotos.php', "Foto's"],
        'over' => ['over-ons.php', 'Over ons'],
    ];
    $fullTitle = $active === 'home' ? 'C.V. Muggenburger Ukketukkers – carnaval in Schagen' : $title . ' – Muggenburger Ukketukkers';
    $description = $description ?: 'De Muggenburger Ukketukkers zijn de oudste carnavalsvereniging boven het IJ. Programma, foto\'s en nieuws over carnaval in Schagen.';
    ?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($description) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="nl_NL">
<meta property="og:site_name" content="Muggenburger Ukketukkers">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:image" content="<?= e($deelplaatje) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="De hoofdwagen van de Muggenburger Ukketukkers">
<meta name="twitter:card" content="summary_large_image">
<?php foreach ($schema as $item): ?>
<script type="application/ld+json"><?= json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach; ?>
<meta name="theme-color" content="#D7141A">
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(url('assets/fonts/bagel-fat-one-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=11">
<script src="<?= e(url('assets/js/main.js')) ?>?v=7" defer></script>
</head>
<body class="page-<?= e($active) ?>">
<a class="skip-link" href="#inhoud">Direct naar de inhoud</a>
<?php if (maintenance_on()): ?>
<p class="maintenance-bar">De onderhoudspagina staat aan: bezoekers zien deze site nu niet. <a href="<?= e(url('admin/index.php')) ?>">Zet hem uit in het beheer</a></p>
<?php endif; ?>
<header class="site-header">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <?= mascot_svg('brand-mascot') ?>
        <span class="brand-name">Muggenburger Ukketukkers</span>
    </a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="hoofdmenu">Menu</button>
    <nav id="hoofdmenu" class="site-nav" aria-label="Hoofdmenu">
        <?php foreach ($nav as $key => [$href, $label]): ?>
            <a href="<?= e(url($href)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main id="inhoud">
<?php
}

function page_footer(): void
{
    $facebook = setting('facebook');
    $instagram = setting('instagram');
    $email = setting('email');
    ?>
</main>
<footer class="site-footer">
    <div class="ruit-band" aria-hidden="true"></div>
    <div class="footer-inner">
        <div class="footer-brand">
            <?= mascot_svg('footer-mascot') ?>
            <p class="footer-title">C.V. Muggenburger Ukketukkers</p>
            <p>De oudste carnavalsvereniging boven het IJ.</p>
        </div>
        <div>
            <h2 class="footer-heading">Thuishaven</h2>
            <p><?= nl2br(e(setting('adres'))) ?></p>
        </div>
        <div>
            <h2 class="footer-heading">Volg ons</h2>
            <ul class="footer-links">
                <?php if ($facebook): ?><li><a href="<?= e($facebook) ?>" rel="noopener" target="_blank">Facebook</a></li><?php endif; ?>
                <?php if ($instagram): ?><li><a href="<?= e($instagram) ?>" rel="noopener" target="_blank">Instagram</a></li><?php endif; ?>
                <?php if ($email): ?><li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
            </ul>
        </div>
    </div>
    <p class="footer-bottom">Alaaf! &copy; <?= date('Y') ?> Muggenburger Ukketukkers <a class="footer-admin" href="<?= e(url('admin/')) ?>">Beheer</a></p>
</footer>
</body>
</html>
<?php
}

/** Gestructureerde gegevens (schema.org Event) zodat Google activiteiten als evenement kan tonen. */
function event_schema(array $event): array
{
    $tz = new DateTimeZone('Europe/Amsterdam');
    $tijd = function (?string $t) use ($event, $tz): ?string {
        if ($t === null || $t === '') {
            return null;
        }
        return (new DateTimeImmutable($event['datum'] . ' ' . $t, $tz))->format('c');
    };
    $start = $tijd($event['start_tijd']) ?? $event['datum'];
    $eind = $tijd($event['eind_tijd']);
    $plaats = $event['locatie'] !== '' ? $event['locatie'] : 'Schagen';
    $item = [
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => $event['titel'],
        'startDate' => $start,
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location' => [
            '@type' => 'Place',
            'name' => $plaats,
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Schagen', 'addressCountry' => 'NL'],
        ],
        'image' => [site_url('assets/img/deelplaatje.png')],
        'organizer' => ['@type' => 'Organization', 'name' => 'C.V. Muggenburger Ukketukkers', 'url' => site_url()],
        'url' => site_url('planning.php'),
    ];
    if ($eind !== null && $eind > $start) {
        $item['endDate'] = $eind;
    }
    if (!empty($event['omschrijving'])) {
        $item['description'] = $event['omschrijving'];
    }
    return $item;
}

/** Een tijdlijnregel voor een activiteit. */
function event_item(array $event): void
{
    $time = time_range($event['start_tijd'], $event['eind_tijd']);
    ?>
    <li class="event<?= $event['uitgelicht'] ? ' event-featured' : '' ?>">
        <span class="event-time"><?= $time !== '' ? e($time) : 'Hele dag' ?></span>
        <div class="event-body">
            <h3 class="event-title"><?= e($event['titel']) ?></h3>
            <?php if ($event['locatie'] !== ''): ?><p class="event-place"><?= e($event['locatie']) ?></p><?php endif; ?>
            <?php if (!empty($event['omschrijving'])): ?><p class="event-text"><?= nl2br(e($event['omschrijving'])) ?></p><?php endif; ?>
        </div>
    </li>
    <?php
}
