<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/stoet.php';

$upcoming = db()->query('SELECT * FROM events WHERE datum >= CURDATE() ORDER BY datum, start_tijd IS NULL, start_tijd LIMIT 4')->fetchAll();
$photos = db()->query('SELECT p.*, a.titel AS album_titel FROM photos p JOIN albums a ON a.id = p.album_id ORDER BY p.created_at DESC, p.id DESC LIMIT 6')->fetchAll();
$editie = setting('editie', '90');
$start = setting('carnaval_start');
$eind = setting('carnaval_eind');

page_header('Home', 'home', '', '', array_map('event_schema', $upcoming));
?>
<section class="hero">
    <h1 class="hero-title"><span>Muggenburger</span> <span>Ukketukkers</span></h1>
    <div class="hero-bord">
        <p class="sticker sticker-oldest">De oudste boven het IJ</p>
        <?php if ($start !== ''): ?>
        <div class="countdown lichtbak" data-start="<?= e($start) ?>" data-end="<?= e($eind) ?>" aria-live="polite">
            <div class="lichtbak-paneel">
                <h2 class="countdown-heading">Nog even en Schagen is Muggenburg</h2>
                <div class="countdown-clock" hidden>
                    <p><span data-unit="d">0</span> dagen</p>
                    <p><span data-unit="h">0</span> uur</p>
                    <p><span data-unit="m">0</span> min</p>
                    <p><span data-unit="s">0</span> sec</p>
                </div>
                <p class="countdown-date">Carnaval begint op <?= e(nl_date($start)) ?> om <?= e(date('H:i', strtotime($start))) ?> uur.</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="hero-text">
        <div class="hero-lead"><?= paragraphs(setting('hero_tekst')) ?></div>
        <p class="hero-actions">
            <a class="btn" href="<?= e(url('planning.php')) ?>">Bekijk het programma</a>
            <a class="btn btn-ghost" href="<?= e(url('over-ons.php')) ?>">Over de vereniging</a>
        </p>
    </div>
    <div class="stoet-vak"><?= stoet_svg($editie) ?></div>
</section>

<section class="section">
    <div class="section-head">
        <h2>Binnenkort in Muggenburg</h2>
        <a class="link-more" href="<?= e(url('planning.php')) ?>">Het hele programma</a>
    </div>
    <?php if ($upcoming): ?>
        <ul class="upcoming">
            <?php foreach ($upcoming as $event): ?>
                <li class="upcoming-item<?= $event['uitgelicht'] ? ' is-featured' : '' ?>">
                    <p class="upcoming-date"><span class="upcoming-day"><?= e(date('j', strtotime($event['datum']))) ?></span><?= e(nl_month_short($event['datum'])) ?></p>
                    <div>
                        <h3><?= e($event['titel']) ?></h3>
                        <p class="upcoming-meta"><?= e(ucfirst(nl_date($event['datum'], 'day'))) ?><?= $event['start_tijd'] ? ', ' . e(substr($event['start_tijd'], 0, 5)) . ' uur' : '' ?><?= $event['locatie'] !== '' ? ', ' . e($event['locatie']) : '' ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">Het nieuwe programma komt eraan. Hou deze pagina en onze Facebook in de gaten.</p>
    <?php endif; ?>
</section>

<section class="royal">
    <div class="royal-inner">
        <div class="royal-crown" aria-hidden="true">
            <svg viewBox="0 0 120 80"><path d="M8 70 L14 18 L38 44 L60 8 L82 44 L106 18 L112 70 Z" fill="#FFD21F" stroke="#3B0A0D" stroke-width="5" stroke-linejoin="round"/><circle cx="60" cy="56" r="7" fill="#D7141A" stroke="#3B0A0D" stroke-width="4"/></svg>
        </div>
        <div>
            <h2 class="royal-title"><?= e(setting('koning_titel')) ?></h2>
            <?= paragraphs(setting('koning_tekst')) ?>
            <?php if (setting('hofhouding') !== ''): ?>
                <p class="royal-court">Hofhouding: <?= e(setting('hofhouding')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($photos): ?>
<section class="section">
    <div class="section-head">
        <h2>Uit het fotoalbum</h2>
        <a class="link-more" href="<?= e(url('fotos.php')) ?>">Alle foto's</a>
    </div>
    <div class="photo-strip">
        <?php foreach ($photos as $photo): ?>
            <a href="<?= e(url('fotos.php?album=' . $photo['album_id'])) ?>">
                <img src="<?= e(url('uploads/' . $photo['thumb'])) ?>" alt="<?= e($photo['bijschrift'] ?: $photo['album_titel']) ?>" loading="lazy">
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php page_footer();
