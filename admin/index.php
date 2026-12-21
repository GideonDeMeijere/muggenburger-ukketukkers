<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
$user = require_login();

$stats = [
    'komend' => (int) db()->query('SELECT COUNT(*) FROM events WHERE datum >= CURDATE()')->fetchColumn(),
    'albums' => (int) db()->query('SELECT COUNT(*) FROM albums')->fetchColumn(),
    'fotos' => (int) db()->query('SELECT COUNT(*) FROM photos')->fetchColumn(),
];
$next = db()->query('SELECT * FROM events WHERE datum >= CURDATE() ORDER BY datum, start_tijd LIMIT 1')->fetch();

admin_header('Hoi ' . explode(' ', $user['naam'])[0] . '!', 'dashboard');
?>
<div class="cards">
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
    <a class="card" href="teksten.php">
        <span class="card-number"><?= e(setting('editie')) ?>e</span>
        <span class="card-label">editie, start <?= e(nl_date(setting('carnaval_start', 'now'), 'short')) ?></span>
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
        <li><strong>Teksten:</strong> pas de teksten op de voorpagina en Over ons aan, en de startdatum voor de aftelklok.</li>
        <li><strong>Beheerders:</strong> geef andere leden van de vereniging een eigen account.</li>
    </ul>
</section>
<?php admin_footer();
