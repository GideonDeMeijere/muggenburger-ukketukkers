<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/onderhoud.php';
require_once __DIR__ . '/schema_upgrade.php';

upgrade_schema();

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
        'areaServed' => ['@type' => 'City', 'name' => 'Schagen'],
        'sameAs' => array_values(array_filter([setting('facebook'), setting('instagram')])),
    ];
    if (setting('email') !== '') {
        $schema[count($schema) - 1]['email'] = setting('email');
    }
    $nav = [
        'home' => ['index.php', 'Home'],
        'planning' => ['planning.php', 'Planning'],
        'fotos' => ['fotos.php', "Foto's"],
        'nieuws' => ['nieuws.php', 'Nieuws'],
        'sponsors' => ['sponsors.php', 'Sponsors'],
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
<?php if (http_response_code() === 404): ?>
<meta name="robots" content="noindex">
<?php else: ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php endif; ?>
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
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=28">
<script src="<?= e(url('assets/js/main.js')) ?>?v=18" defer></script>
</head>
<body class="page-<?= e($active) ?>" data-tel="<?= e(url('tel.php')) ?>"<?= http_response_code() === 404 ? ' data-tel-soort="404"' : '' ?>>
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
    $sponsors = db()->query('SELECT * FROM sponsors ORDER BY volgorde, naam')->fetchAll();
    ?>
</main>
<?php if ($sponsors): ?>
<section class="sponsorbalk" aria-labelledby="sponsorbalk-kop">
    <h2 id="sponsorbalk-kop" class="sponsorbalk-kop">Met dank aan <a href="<?= e(url('sponsors.php')) ?>">onze sponsors</a></h2>
    <div class="sponsorbalk-logos">
        <?php foreach ($sponsors as $s) sponsor_logo($s, 'sponsorbalk-logo'); ?>
    </div>
</section>
<?php endif; ?>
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
            <?php $adres = trim((string) setting('adres')); ?>
            <address class="footer-adres"><?= nl2br(e($adres)) ?></address>
            <?php if ($adres !== ''): ?>
                <a class="footer-route" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode(preg_replace('/\s+/', ' ', $adres)) ?>" rel="noopener" target="_blank">Route plannen</a>
            <?php endif; ?>
        </div>
        <div>
            <h2 class="footer-heading">Contact</h2>
            <ul class="footer-contact">
                <?php if ($email): ?><li><a class="contact-knop" href="mailto:<?= e($email) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="m3.5 7 8.5 6.5L20.5 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/></svg>
                    <span><span class="contact-soort">Mail ons</span><span class="contact-waarde"><?= e($email) ?></span></span>
                </a></li><?php endif; ?>
                <?php if ($facebook): ?><li><a class="contact-knop" href="<?= e($facebook) ?>" rel="noopener" target="_blank">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4a21 21 0 0 0-2.3-.1c-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21z"/></svg>
                    <span><span class="contact-soort">Facebook</span><span class="contact-waarde">Volg ons nieuws</span></span>
                </a></li><?php endif; ?>
                <?php if ($instagram): ?><li><a class="contact-knop" href="<?= e($instagram) ?>" rel="noopener" target="_blank">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="17.3" cy="6.7" r="1.3" fill="currentColor"/></svg>
                    <span><span class="contact-soort">Instagram</span><span class="contact-waarde">Foto's en filmpjes</span></span>
                </a></li><?php endif; ?>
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
    if ((string) ($event['omschrijving'] ?? '') !== '') {
        $item['description'] = $event['omschrijving'];
    }
    return $item;
}

/** Een sponsorlogo, met een link naar de website van de sponsor als die er is. */
function sponsor_logo(array $s, string $klasse, bool $metNaam = false): void
{
    $img = '<img src="' . e(url('uploads/' . $s['logo'])) . '" alt="' . e($s['naam']) . '" loading="lazy">'
        . ($metNaam ? '<span class="sponsor-naam" aria-hidden="true">' . e($s['naam']) . '</span>' : '');
    if ($s['website'] !== '') {
        echo '<a class="' . e($klasse) . '" href="' . e($s['website']) . '" target="_blank" rel="noopener sponsored" title="' . e($s['naam']) . '">' . $img . '</a>';
    } else {
        echo '<span class="' . e($klasse) . '" title="' . e($s['naam']) . '">' . $img . '</span>';
    }
}

/**
 * Zet een videolink om naar iets dat we kunnen tonen:
 * YouTube en Vimeo als ingebouwde speler, andere sites als link.
 */
function video_info(string $link): ?array
{
    $link = trim($link);
    if ($link === '' || filter_var($link, FILTER_VALIDATE_URL) === false || !preg_match('~^https?://~i', $link)) {
        return null;
    }
    $host = strtolower(preg_replace('/^www\./i', '', (string) parse_url($link, PHP_URL_HOST)));
    $pad = (string) parse_url($link, PHP_URL_PATH);
    parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

    $youtubeId = null;
    if ($host === 'youtu.be') {
        $youtubeId = trim($pad, '/');
    } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true)) {
        if (preg_match('~^/(?:embed|shorts|live|v)/([^/?#]+)~', $pad, $m)) {
            $youtubeId = $m[1];
        } elseif (isset($query['v']) && is_string($query['v'])) {
            $youtubeId = $query['v'];
        }
    }
    if ($youtubeId !== null && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $youtubeId)) {
        $start = isset($query['t']) && is_string($query['t']) ? (int) $query['t'] : 0;
        return ['soort' => 'speler', 'src' => 'https://www.youtube-nocookie.com/embed/' . $youtubeId . ($start > 0 ? '?start=' . $start : ''), 'host' => 'YouTube', 'link' => $link];
    }
    if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('~/(?:video/)?(\d{5,12})~', $pad, $m)) {
        return ['soort' => 'speler', 'src' => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1', 'host' => 'Vimeo', 'link' => $link];
    }
    return ['soort' => 'link', 'host' => $host, 'link' => $link];
}

/** Toon de video van een nieuwsbericht. */
function nieuws_video(string $link, string $titel): void
{
    $video = video_info($link);
    if ($video === null) {
        return;
    }
    if ($video['soort'] === 'speler') {
        echo '<div class="bericht-video"><iframe src="' . e($video['src']) . '" title="' . e('Video: ' . $titel) . '" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
        return;
    }
    echo '<a class="bericht-videolink" href="' . e($video['link']) . '" target="_blank" rel="noopener">'
        . '<span class="bericht-videolink-play" aria-hidden="true"></span>'
        . '<span><strong>Bekijk de video</strong><br>op ' . e($video['host']) . '</span></a>';
}

/** Een kaart in het nieuwsoverzicht. */
function nieuws_kaart(array $b): void
{
    $samenvatting = $b['inleiding'] !== '' ? $b['inleiding'] : kort(trim(preg_replace('/\s+/u', ' ', (string) $b['tekst'])), 160);
    ?>
    <a class="nieuws-kaart" href="<?= e(url('nieuws.php?id=' . (int) $b['id'])) ?>">
        <span class="nieuws-beeld">
            <?php if ($b['thumb']): ?>
                <img src="<?= e(url('uploads/' . $b['thumb'])) ?>" alt="" loading="lazy">
            <?php else: ?>
                <?= mascot_svg('album-placeholder') ?>
            <?php endif; ?>
        </span>
        <span class="nieuws-inhoud">
            <span class="nieuws-datum"><?= e(ucfirst(nl_date($b['datum']))) ?></span>
            <span class="nieuws-titel"><?= e($b['titel']) ?><?= ($b['video_url'] ?? '') !== '' ? ' <span class="nieuws-videotag">video</span>' : '' ?></span>
            <span class="nieuws-tekst"><?= e($samenvatting) ?></span>
            <span class="nieuws-verder" aria-hidden="true">Lees verder</span>
        </span>
    </a>
    <?php
}

/** De plek van een activiteit, of leeg als die al letterlijk in de titel staat. */
function toon_locatie(array $event): string
{
    $plek = trim((string) $event['locatie']);
    return $plek !== '' && mb_stripos($event['titel'], $plek) !== false ? '' : $plek;
}

/** Een tijdlijnregel voor een activiteit. */
function event_item(array $event): void
{
    $time = time_range($event['start_tijd'], $event['eind_tijd']);
    $tz = new DateTimeZone('Europe/Amsterdam');
    $start = new DateTimeImmutable($event['datum'] . ' ' . ($event['start_tijd'] ?: '00:00:00'), $tz);
    $eind = $event['eind_tijd'] ? new DateTimeImmutable($event['datum'] . ' ' . $event['eind_tijd'], $tz) : null;
    if (!$event['start_tijd']) {
        $eind = new DateTimeImmutable($event['datum'] . ' 23:59:59', $tz);
    }
    if ($eind !== null && $eind <= $start) {
        $eind = $eind->modify('+1 day'); // loopt door na middernacht
    }
    ?>
    <li class="event<?= $event['uitgelicht'] ? ' event-featured' : '' ?>" data-start="<?= e($start->format('c')) ?>"<?= $eind ? ' data-eind="' . e($eind->format('c')) . '"' : '' ?> data-dag="<?= e($event['datum']) ?>">
        <span class="event-time"><?= $time !== '' ? e($time) : 'Hele dag' ?></span>
        <span class="event-punt" aria-hidden="true"></span>
        <div class="event-body">
            <h3 class="event-title"><?= e($event['titel']) ?></h3>
            <?php if (toon_locatie($event) !== ''): ?><p class="event-place"><?= e(toon_locatie($event)) ?></p><?php endif; ?>
            <?php if ((string) ($event['omschrijving'] ?? '') !== ''): ?><p class="event-text"><?= nl2br(e($event['omschrijving'])) ?></p><?php endif; ?>
        </div>
    </li>
    <?php
}
