<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
require_once __DIR__ . '/../inc/bezoek.php';
$user = require_login();

if (is_post() && ($_POST['action'] ?? '') === 'onderhoud') {
    csrf_check();
    $aan = ($_POST['aan'] ?? '') === '1';
    save_setting('onderhoud', $aan ? '1' : '0');
    flash($aan ? 'De onderhoudspagina staat aan. Bezoekers zien de website nu niet.' : 'De onderhoudspagina staat uit. De website is weer voor iedereen zichtbaar.');
    redirect('index.php');
}

$stats = [
    'komend' => (int) db()->query('SELECT COUNT(*) FROM events WHERE datum >= CURDATE()')->fetchColumn(),
    'albums' => (int) db()->query('SELECT COUNT(*) FROM albums')->fetchColumn(),
    'fotos' => (int) db()->query('SELECT COUNT(*) FROM photos')->fetchColumn(),
    'nieuws' => (int) db()->query('SELECT COUNT(*) FROM news WHERE gepubliceerd = 1')->fetchColumn(),
    'sponsors' => (int) db()->query('SELECT COUNT(*) FROM sponsors')->fetchColumn(),
];
$next = db()->query('SELECT * FROM events WHERE datum >= CURDATE() ORDER BY datum, start_tijd LIMIT 1')->fetch();

admin_header('Hoi ' . explode(' ', $user['naam'])[0] . '!', 'dashboard');
?>
<section class="panel maintenance-panel<?= maintenance_on() ? ' is-on' : '' ?>">
    <h2>Onderhoudspagina</h2>
    <?php if (maintenance_on()): ?>
        <p><strong>Staat aan.</strong> Bezoekers zien alleen de onderhoudspagina. Jij ziet als ingelogde beheerder de echte website.</p>
    <?php else: ?>
        <p><strong>Staat uit.</strong> De website is voor iedereen zichtbaar.</p>
    <?php endif; ?>
    <form method="post" class="form-actions">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="onderhoud">
        <input type="hidden" name="aan" value="<?= maintenance_on() ? '0' : '1' ?>">
        <button class="btn"><?= maintenance_on() ? 'Website openzetten' : 'Onderhoudspagina aanzetten' ?></button>
        <a href="teksten.php#onderhoudspagina">Tekst aanpassen</a>
    </form>
</section>

<div class="cards">
    <a class="card" href="bezoekers.php">
        <span class="card-number"><?= $bezoekVandaag = bezoek_totaal('bezoekers', date('Y-m-d'), date('Y-m-d')) ?></span>
        <span class="card-label"><?= $bezoekVandaag === 1 ? 'bezoeker' : 'bezoekers' ?> vandaag</span>
        <span class="card-action">Bezoekers bekijken</span>
    </a>
    <a class="card" href="planning.php">
        <span class="card-number"><?= $stats['komend'] ?></span>
        <span class="card-label">komende activiteiten</span>
        <span class="card-action">Planning aanpassen</span>
    </a>
    <a class="card" href="fotos.php">
        <span class="card-number"><?= $stats['fotos'] ?></span>
        <span class="card-label">foto's in <?= $stats['albums'] ?> <?= $stats['albums'] === 1 ? 'album' : 'albums' ?></span>
        <span class="card-action">Foto's toevoegen</span>
    </a>
    <a class="card" href="nieuws.php">
        <span class="card-number"><?= $stats['nieuws'] ?></span>
        <span class="card-label"><?= $stats['nieuws'] === 1 ? 'nieuwsbericht' : 'nieuwsberichten' ?></span>
        <span class="card-action">Nieuws schrijven</span>
    </a>
    <a class="card" href="sponsors.php">
        <span class="card-number"><?= $stats['sponsors'] ?></span>
        <span class="card-label">sponsors</span>
        <span class="card-action">Sponsors beheren</span>
    </a>
    <a class="card" href="teksten.php">
        <span class="card-number"><?= e(setting('editie')) ?>e</span>
        <span class="card-label">editie<?= carnaval_start() !== null ? ', start ' . e(nl_date(date('Y-m-d', carnaval_start()), 'short')) : '' ?></span>
        <span class="card-action">Teksten en datum aanpassen</span>
    </a>
</div>

<?php if ($next): ?>
<section class="panel">
    <h2>Eerstvolgende activiteit</h2>
    <p><strong><?= e($next['titel']) ?></strong><br><?= e(ucfirst(nl_date($next['datum']))) ?><?= $next['start_tijd'] ? ', ' . e(substr($next['start_tijd'], 0, 5)) . ' uur' : '' ?><?= $next['locatie'] ? ', ' . e($next['locatie']) : '' ?></p>
    <p><a class="btn btn-small" href="planning.php?edit=<?= (int) $next['id'] ?>">Bewerken</a></p>
</section>
<?php endif; ?>

<section class="panel">
    <h2>Zo werkt het</h2>
    <ul class="help-list">
        <li><strong>Planning:</strong> voeg activiteiten toe met datum, tijd en plek. Vink 'Uitlichten' aan voor de hoogtepunten. Die krijgen op de website een gele kaart.</li>
        <li><strong>Foto's:</strong> maak eerst een album aan (bijvoorbeeld 'Verlichte optocht 2027'). Daarna kun je meerdere foto's tegelijk uploaden. Grote foto's worden automatisch verkleind.</li>
        <li><strong>Nieuws:</strong> schrijf een bericht met een titel, korte samenvatting en eventueel een foto. Vink 'Tonen op de website' uit om het eerst als concept te bewaren.</li>
        <li><strong>Sponsors:</strong> upload het logo van een sponsor en vul hun website in. Het logo verschijnt op de sponsorpagina en onderaan elke pagina, en linkt naar hun website.</li>
        <li><strong>Teksten:</strong> pas de teksten op de voorpagina en Over ons aan, en de startdatum voor de aftelklok.</li>
        <li><strong>Bezoekers:</strong> zie hoeveel mensen de website bekijken, welke pagina's populair zijn en hoe ze jullie vinden.</li>
        <li><strong>Beheerders:</strong> geef andere leden van de vereniging een eigen account.</li>
    </ul>
</section>
<?php admin_footer();
