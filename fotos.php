<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$albumId = (int) ($_GET['album'] ?? 0);
$album = null;
if ($albumId > 0) {
    $stmt = db()->prepare('SELECT * FROM albums WHERE id = ?');
    $stmt->execute([$albumId]);
    $album = $stmt->fetch() ?: null;
    if ($album === null) {
        http_response_code(404);
    }
}

if ($album) {
    $stmt = db()->prepare('SELECT * FROM photos WHERE album_id = ? ORDER BY created_at, id');
    $stmt->execute([$album['id']]);
    $photos = $stmt->fetchAll();
    page_header(
        $album['titel'],
        'fotos',
        (string) $album['omschrijving'] !== ''
            ? kort(trim(preg_replace('/\s+/u', ' ', $album['omschrijving'])), 155)
            : "Foto's van " . $album['titel'] . ' bij de Muggenburger Ukketukkers, carnaval in Schagen.',
        'fotos.php?album=' . (int) $album['id']
    );
    ?>
    <section class="page-hero">
        <p class="crumb"><a href="<?= e(url('fotos.php')) ?>">Alle albums</a></p>
        <h1><?= e($album['titel']) ?></h1>
        <?php if ((string) $album['omschrijving'] !== ''): ?><div class="page-lead"><?= paragraphs($album['omschrijving']) ?></div><?php endif; ?>
    </section>
    <section class="section">
        <?php if (!$photos): ?>
            <p class="empty">Dit album is nog leeg.</p>
        <?php else: ?>
            <div class="gallery" data-lightbox>
                <?php foreach ($photos as $photo): ?>
                    <a class="gallery-item" href="<?= e(url('uploads/' . $photo['bestand'])) ?>" data-caption="<?= e($photo['bijschrift']) ?>">
                        <img src="<?= e(url('uploads/' . $photo['thumb'])) ?>" alt="<?= e($photo['bijschrift'] ?: 'Foto uit ' . $album['titel']) ?>" loading="lazy"
                             <?php if ($photo['breedte']): ?>style="aspect-ratio: <?= (int) $photo['breedte'] ?> / <?= (int) $photo['hoogte'] ?>"<?php endif; ?>>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    page_footer();
    exit;
}

$albums = db()->query('
    SELECT a.*, COUNT(p.id) AS aantal,
        COALESCE(
            (SELECT thumb FROM photos WHERE album_id = a.id AND is_cover = 1 LIMIT 1),
            (SELECT thumb FROM photos WHERE album_id = a.id ORDER BY id LIMIT 1)
        ) AS cover
    FROM albums a LEFT JOIN photos p ON p.album_id = a.id
    GROUP BY a.id ORDER BY a.jaar DESC, a.created_at DESC
')->fetchAll();

$byYear = [];
foreach ($albums as $a) {
    $byYear[$a['jaar']][] = $a;
}

page_header("Foto's", 'fotos', "Foto's van carnaval in Muggenburg: optochten, de sleuteloverdracht, de kindermiddag en meer.", 'fotos.php');
?>
<section class="page-hero">
    <h1>Foto's</h1>
    <div class="page-lead"><p>Zag je jezelf hossen? Hier vind je de foto's van de afgelopen jaren, per album.</p></div>
</section>
<section class="section">
    <?php $facebook = setting('facebook'); ?>
    <?php if (!$byYear): ?>
        <div class="empty empty-fb">
            <p>Er staan hier nog geen foto's. Op onze Facebook vind je de foto's van de afgelopen jaren: optochten, de sleuteloverdracht en meer.</p>
            <?php if ($facebook): ?><p><a class="btn" href="<?= e($facebook) ?>" rel="noopener" target="_blank">Bekijk de foto's op Facebook</a></p><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php foreach ($byYear as $year => $items): ?>
        <h2 class="year-head"><?= (int) $year ?></h2>
        <div class="albums">
            <?php foreach ($items as $a): ?>
                <a class="album" href="<?= e(url('fotos.php?album=' . $a['id'])) ?>">
                    <span class="album-cover">
                        <?php if ($a['cover']): ?>
                            <img src="<?= e(url('uploads/' . $a['cover'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <?= mascot_svg('album-placeholder') ?>
                        <?php endif; ?>
                    </span>
                    <span class="album-title"><?= e($a['titel']) ?></span>
                    <span class="album-count"><?= (int) $a['aantal'] ?> <?= (int) $a['aantal'] === 1 ? 'foto' : "foto's" ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <?php if ($byYear && $facebook): ?>
        <p class="fb-meer">Nog meer foto's? <a href="<?= e($facebook) ?>" rel="noopener" target="_blank">Bekijk ze op onze Facebook</a>.</p>
    <?php endif; ?>
</section>
<?php page_footer();
