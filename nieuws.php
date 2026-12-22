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
        <article class="section bericht<?= $bericht['foto'] ? ' met-foto' : '' ?>">
            <?php if ($bericht['foto']): ?>
                <img class="bericht-foto" src="<?= e(url('uploads/' . $bericht['foto'])) ?>" alt="">
            <?php endif; ?>
            <div class="bericht-kolom">
                <div class="prose">
                    <?php if ($bericht['inleiding'] !== ''): ?><p class="bericht-inleiding"><?= e($bericht['inleiding']) ?></p><?php endif; ?>
                    <?php nieuws_video((string) $bericht['video_url'], $bericht['titel']); ?>
                    <?= paragraphs($bericht['tekst']) ?>
                </div>
                <p class="bericht-terug"><a class="btn" href="<?= e(url('nieuws.php')) ?>">Al het nieuws</a></p>
            </div>
        </article>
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
