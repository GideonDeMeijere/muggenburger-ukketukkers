<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

/** De regels van "In het kort": "Label: waarde", met {editie}, {jaar} en {koning} ingevuld. */
function kort_regels(): array
{
    $vervang = [
        '{editie}' => setting('editie', '90'),
        '{jaar}' => date('Y', strtotime(setting('carnaval_start', 'now'))),
        '{koning}' => setting('koning_titel'),
    ];
    $regels = [];
    foreach (preg_split('/\R/', setting('over_kort', STANDAARD_TEKSTEN['over_kort'])) ?: [] as $regel) {
        $regel = trim(strtr($regel, $vervang));
        if ($regel === '') {
            continue;
        }
        [$label, $waarde] = array_pad(array_map('trim', explode(':', $regel, 2)), 2, '');
        $regels[] = [$label, $waarde];
    }
    return $regels;
}

$photos = db()->query('SELECT p.*, a.titel AS album_titel FROM photos p JOIN albums a ON a.id = p.album_id ORDER BY p.created_at DESC, p.id DESC LIMIT 4')->fetchAll();

page_header('Over ons', 'over', 'Wie zijn de Muggenburger Ukketukkers? De oudste carnavalsvereniging boven het IJ, uit Schagen.', 'over-ons.php');
?>
<section class="page-hero">
    <h1>Over de Ukketukkers</h1>
    <div class="page-lead"><?= paragraphs(setting('over_intro')) ?></div>
</section>

<section class="section prose-grid">
    <article class="prose">
        <h2>Bijna negentig jaar carnaval</h2>
        <?= paragraphs(setting('over_geschiedenis')) ?>
    </article>
    <?php $kort = kort_regels(); if ($kort): ?>
    <aside class="fact-card">
        <h2><?= e(setting('over_kort_titel', STANDAARD_TEKSTEN['over_kort_titel'])) ?></h2>
        <dl>
            <?php foreach ($kort as [$label, $waarde]): ?>
                <dt><?= e($label) ?></dt><dd><?= auto_links(e($waarde)) ?></dd>
            <?php endforeach; ?>
        </dl>
    </aside>
    <?php endif; ?>
</section>

<section class="band band-yellow">
    <div class="section prose-naast">
        <h2>Carnaval voor iedereen</h2>
        <div class="prose"><?= paragraphs(setting('over_voor_wie')) ?></div>
    </div>
</section>

<section class="section prose-naast">
    <h2>Samen met de buren</h2>
    <div class="prose">
        <?= paragraphs(setting('over_samen')) ?>
        <p><a class="btn btn-red" href="<?= e(url('planning.php')) ?>">Bekijk het programma</a></p>
    </div>
</section>

<?php if ($photos): ?>
<section class="section over-fotos">
    <div class="section-head">
        <h2>Zo ziet dat eruit</h2>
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
