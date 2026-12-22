<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM news WHERE id = ? AND gepubliceerd = 1');
    $stmt->execute([$id]);
    $bericht = $stmt->fetch() ?: null;

    if ($bericht) {
        $samenvatting = $bericht['inleiding'] !== ''
            ? $bericht['inleiding']
            : kort(trim(preg_replace('/\s+/u', ' ', (string) $bericht['tekst'])), 155);
        $stmt = db()->prepare('SELECT id, titel, datum FROM news WHERE gepubliceerd = 1 AND id <> ? ORDER BY datum DESC, id DESC LIMIT 3');
        $stmt->execute([$id]);
        $ander = $stmt->fetchAll();
        $binnenkort = db()->query('SELECT * FROM events WHERE datum >= CURDATE() ORDER BY datum, start_tijd IS NULL, start_tijd LIMIT 3')->fetchAll();
        $schema = [[
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $bericht['titel'],
            'datePublished' => $bericht['datum'],
            'description' => $samenvatting,
            'image' => [site_url($bericht['foto'] ? 'uploads/' . $bericht['foto'] : 'assets/img/deelplaatje.png')],
            'publisher' => ['@type' => 'Organization', 'name' => 'C.V. Muggenburger Ukketukkers', 'url' => site_url()],
            'mainEntityOfPage' => site_url('nieuws.php?id=' . (int) $bericht['id']),
        ]];
        page_header($bericht['titel'], 'nieuws', $samenvatting, 'nieuws.php?id=' . (int) $bericht['id'], $schema);
        ?>
        <section class="page-hero bericht-kop">
            <p class="crumb"><a href="<?= e(url('nieuws.php')) ?>">Al het nieuws</a></p>
            <h1><?= e($bericht['titel']) ?></h1>
            <p class="bericht-datum"><time datetime="<?= e($bericht['datum']) ?>"><?= e(ucfirst(nl_date($bericht['datum']))) ?></time></p>
        </section>
        <div class="section bericht">
            <article class="bericht-kolom">
            <?php if ($bericht['foto']): ?>
                <img class="bericht-foto" src="<?= e(url('uploads/' . $bericht['foto'])) ?>" alt="">
            <?php endif; ?>
            <div class="prose">
                <?php if ($bericht['inleiding'] !== ''): ?><p class="bericht-inleiding"><?= e($bericht['inleiding']) ?></p><?php endif; ?>
                <?php nieuws_video((string) $bericht['video_url'], $bericht['titel']); ?>
                <?= paragraphs($bericht['tekst']) ?>
            </div>
            <p class="bericht-terug"><a class="btn" href="<?= e(url('nieuws.php')) ?>">Al het nieuws</a></p>
            </article>
            <?php if ($binnenkort || $ander): ?>
            <aside class="bericht-zij">
                <?php if ($binnenkort): ?>
                <section class="fact-card">
                    <h2>Binnenkort</h2>
                    <ul class="zij-agenda">
                        <?php foreach ($binnenkort as $event): ?>
                            <li>
                                <p class="upcoming-date"><span class="upcoming-day"><?= e(date('j', strtotime($event['datum']))) ?></span><?= e(nl_month_short($event['datum'])) ?></p>
                                <p><strong><?= e($event['titel']) ?></strong><?php if ($event['start_tijd']): ?><br><?= e(substr($event['start_tijd'], 0, 5)) ?> uur<?php endif; ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="zij-knop"><a class="btn btn-red" href="<?= e(url('planning.php')) ?>">Het hele programma</a></p>
                </section>
                <?php endif; ?>
                <?php if ($ander): ?>
                <section class="zij-nieuws">
                    <h2>Ander nieuws</h2>
                    <ul>
                        <?php foreach ($ander as $b): ?>
                            <li><a href="<?= e(url('nieuws.php?id=' . (int) $b['id'])) ?>"><?= e($b['titel']) ?></a><span><?= e(ucfirst(nl_date($b['datum']))) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php endif; ?>
            </aside>
            <?php endif; ?>
        </div>
        <?php
        page_footer();
        exit;
    }
    http_response_code(404);
}

$berichten = db()->query('SELECT * FROM news WHERE gepubliceerd = 1 ORDER BY datum DESC, id DESC')->fetchAll();

page_header('Nieuws', 'nieuws', 'Het laatste nieuws van de Muggenburger Ukketukkers, de carnavalsvereniging van Schagen.', 'nieuws.php');
?>
<section class="page-hero">
    <h1>Nieuws</h1>
    <div class="page-lead"><p>Wat er speelt in Muggenburg: nieuws over carnaval, de koningin en de vereniging.</p></div>
</section>
<section class="section">
    <?php if ($id > 0): ?>
        <p class="empty">Dit bericht bestaat niet (meer). Hieronder staat al het nieuws.</p>
    <?php endif; ?>
    <?php if (!$berichten): ?>
        <div class="empty empty-fb">
            <p>Er staat nog geen nieuws op de website. Het laatste nieuws vind je ook op onze Facebook.</p>
            <?php if (setting('facebook')): ?><p><a class="btn" href="<?= e(setting('facebook')) ?>" rel="noopener" target="_blank">Naar onze Facebook</a></p><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="nieuws-lijst">
            <?php foreach ($berichten as $b) nieuws_kaart($b); ?>
        </div>
    <?php endif; ?>
</section>
<?php page_footer();
