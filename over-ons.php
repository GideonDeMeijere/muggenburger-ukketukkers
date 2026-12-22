<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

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
    <aside class="fact-card">
        <h2>In het kort</h2>
        <dl>
            <dt>Thuisbasis</dt><dd>De Gevel aan de Markt in Schagen</dd>
            <dt>Tijdens carnaval</dt><dd>Heet Schagen Muggenburg</dd>
            <dt>Editie <?= e(date('Y', strtotime(setting('carnaval_start', 'now')))) ?></dt><dd>De <?= e(setting('editie', '90')) ?>e</dd>
            <dt>Aan het hoofd</dt><dd><?= e(setting('koning_titel')) ?></dd>
        </dl>
    </aside>
</section>

<section class="band band-yellow">
    <div class="section prose">
        <h2>Carnaval voor iedereen</h2>
        <?= paragraphs(setting('over_voor_wie')) ?>
    </div>
</section>

<section class="section prose">
    <h2>Samen met de buren</h2>
    <?= paragraphs(setting('over_samen')) ?>
    <p><a class="btn btn-red" href="<?= e(url('planning.php')) ?>">Bekijk het programma</a></p>
</section>
<?php page_footer();
