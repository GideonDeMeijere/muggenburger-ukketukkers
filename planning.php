<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$archive = isset($_GET['archief']);
$sql = $archive
    ? 'SELECT * FROM events WHERE datum < CURDATE() ORDER BY datum DESC, start_tijd IS NULL, start_tijd'
    // Ook de afgelopen 30 dagen: die staan op de pagina achter de knop "Eerdere activiteiten"
    : 'SELECT * FROM events WHERE datum >= CURDATE() - INTERVAL 30 DAY ORDER BY datum, start_tijd IS NULL, start_tijd';
$days = [];
foreach (db()->query($sql) as $event) {
    $days[$event['datum']][] = $event;
}
$schema = [];
$hasUpcoming = false;
if (!$archive) {
    foreach ($days as $date => $events) {
        if ($date < date('Y-m-d')) {
            continue;
        }
        $hasUpcoming = true;
        foreach ($events as $event) {
            $schema[] = event_schema($event);
        }
    }
}
$hasPast = (bool) db()->query('SELECT 1 FROM events WHERE datum < CURDATE() LIMIT 1')->fetchColumn();

page_header($archive ? 'Eerdere activiteiten' : 'Planning', 'planning', 'Het carnavalsprogramma van de Muggenburger Ukketukkers in Schagen, dag voor dag.', $archive ? 'planning.php?archief' : 'planning.php', $schema);
?>
<section class="page-hero">
    <h1><?= $archive ? 'Eerdere activiteiten' : 'Het programma' ?></h1>
    <?php if (!$archive && setting('planning_notitie') !== ''): ?>
        <div class="page-lead"><?= paragraphs(setting('planning_notitie')) ?></div>
    <?php endif; ?>
</section>

<section class="section">
    <?php if ($archive ? !$days : !$hasUpcoming): ?>
        <p class="empty"><?= $archive ? 'Er staan nog geen eerdere activiteiten in het archief.' : 'Het programma voor het volgende carnaval wordt nog gemaakt. Kom snel terug!' ?></p>
    <?php endif; ?>

    <?php foreach ($days as $date => $events): ?>
        <div class="day">
            <h2 class="day-head">
                <span class="day-name"><?= e(ucfirst(nl_date($date, 'day'))) ?></span>
                <span class="day-date"><?= e(nl_date($date, 'short') . ' ' . date('Y', strtotime($date))) ?></span>
            </h2>
            <ol class="timeline">
                <?php foreach ($events as $event) event_item($event); ?>
            </ol>
        </div>
    <?php endforeach; ?>

    <p class="archive-link">
        <?php if ($archive): ?>
            <a href="<?= e(url('planning.php')) ?>">Terug naar het komende programma</a>
        <?php elseif ($hasPast): ?>
            <a href="<?= e(url('planning.php?archief=1')) ?>">Bekijk alle eerdere activiteiten, ook van vorige jaren</a>
        <?php endif; ?>
    </p>
</section>
<?php page_footer();
