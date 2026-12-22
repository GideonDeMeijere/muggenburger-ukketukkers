<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$sponsors = db()->query('SELECT * FROM sponsors ORDER BY volgorde, naam')->fetchAll();
$email = setting('email');

page_header('Sponsors', 'sponsors', 'De sponsors die carnaval in Muggenburg mogelijk maken. Met dank aan alle ondernemers die de Muggenburger Ukketukkers steunen.', 'sponsors.php');
?>
<section class="page-hero">
    <h1>Onze sponsors</h1>
    <?php if (setting('sponsors_tekst') !== ''): ?>
        <div class="page-lead"><?= paragraphs(setting('sponsors_tekst')) ?></div>
    <?php endif; ?>
</section>
<section class="section">
    <?php if (!$sponsors): ?>
        <p class="empty">Hier komen binnenkort de logo's van onze sponsors.</p>
    <?php else: ?>
        <ul class="sponsor-raster">
            <?php foreach ($sponsors as $s): ?>
                <li>
                    <?php sponsor_logo($s, 'sponsor-kaart', true); ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <div class="sponsor-oproep">
        <h2>Ook sponsor worden?</h2>
        <p>Wil je met je bedrijf carnaval in Muggenburg steunen? Dan staat jouw logo hier ook, met een link naar je website. Neem contact met ons op<?= $email ? '' : ' via Facebook' ?>.</p>
        <?php if ($email): ?>
            <p><a class="btn" href="mailto:<?= e($email) ?>?subject=<?= rawurlencode('Sponsor worden') ?>">Mail ons</a></p>
        <?php elseif (setting('facebook')): ?>
            <p><a class="btn" href="<?= e(setting('facebook')) ?>" rel="noopener" target="_blank">Stuur ons een bericht</a></p>
        <?php endif; ?>
    </div>
</section>
<?php page_footer();
