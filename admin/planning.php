<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
require_login();

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

function valid_time(string $t): bool
{
    return $t === '' || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) === 1;
}

$errors = [];
$form = ['id' => 0, 'datum' => '', 'start_tijd' => '', 'eind_tijd' => '', 'titel' => '', 'locatie' => '', 'omschrijving' => '', 'uitgelicht' => 0];

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        db()->prepare('DELETE FROM events WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('De activiteit is verwijderd.');
        redirect('planning.php');
    }

    if ($action === 'save') {
        $form = [
            'id' => (int) ($_POST['id'] ?? 0),
            'datum' => trim((string) ($_POST['datum'] ?? '')),
            'start_tijd' => trim((string) ($_POST['start_tijd'] ?? '')),
            'eind_tijd' => trim((string) ($_POST['eind_tijd'] ?? '')),
            'titel' => trim((string) ($_POST['titel'] ?? '')),
            'locatie' => trim((string) ($_POST['locatie'] ?? '')),
            'omschrijving' => trim((string) ($_POST['omschrijving'] ?? '')),
            'uitgelicht' => isset($_POST['uitgelicht']) ? 1 : 0,
        ];
        if (!valid_date($form['datum'])) $errors[] = 'Kies een datum.';
        if ($form['titel'] === '') $errors[] = 'Geef de activiteit een naam.';
        if (mb_strlen($form['titel']) > 150) $errors[] = 'De naam mag maximaal 150 tekens zijn.';
        if (!valid_time($form['start_tijd']) || !valid_time($form['eind_tijd'])) $errors[] = 'Vul tijden in als uu:mm, bijvoorbeeld 19:30.';
        if ($form['eind_tijd'] !== '' && $form['start_tijd'] === '') $errors[] = 'Vul ook een begintijd in als je een eindtijd opgeeft.';

        if (!$errors) {
            $params = [
                $form['datum'],
                $form['start_tijd'] ?: null,
                $form['eind_tijd'] ?: null,
                $form['titel'],
                mb_substr($form['locatie'], 0, 150),
                $form['omschrijving'] !== '' ? $form['omschrijving'] : null,
                $form['uitgelicht'],
            ];
            if ($form['id'] > 0) {
                $params[] = $form['id'];
                db()->prepare('UPDATE events SET datum = ?, start_tijd = ?, eind_tijd = ?, titel = ?, locatie = ?, omschrijving = ?, uitgelicht = ? WHERE id = ?')->execute($params);
                flash('"' . $form['titel'] . '" is opgeslagen.');
            } else {
                db()->prepare('INSERT INTO events (datum, start_tijd, eind_tijd, titel, locatie, omschrijving, uitgelicht) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute($params);
                flash('"' . $form['titel'] . '" is toegevoegd aan de planning.');
            }
            redirect('planning.php');
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    if ($row = $stmt->fetch()) {
        $form = $row;
        $form['start_tijd'] = $row['start_tijd'] ? substr($row['start_tijd'], 0, 5) : '';
        $form['eind_tijd'] = $row['eind_tijd'] ? substr($row['eind_tijd'], 0, 5) : '';
        $form['omschrijving'] = (string) $row['omschrijving'];
    }
} elseif (isset($_GET['kopie'])) {
    $stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([(int) $_GET['kopie']]);
    if ($row = $stmt->fetch()) {
        $form = $row;
        $form['id'] = 0;
        $form['start_tijd'] = $row['start_tijd'] ? substr($row['start_tijd'], 0, 5) : '';
        $form['eind_tijd'] = $row['eind_tijd'] ? substr($row['eind_tijd'], 0, 5) : '';
        $form['omschrijving'] = (string) $row['omschrijving'];
    }
}

$showPast = isset($_GET['alles']);
$events = db()->query('SELECT * FROM events ' . ($showPast ? '' : 'WHERE datum >= CURDATE() ') . 'ORDER BY datum, start_tijd IS NULL, start_tijd')->fetchAll();
$pastCount = (int) db()->query('SELECT COUNT(*) FROM events WHERE datum < CURDATE()')->fetchColumn();
// Nieuwe activiteit: begin op de dag van de laatst toegevoegde komende activiteit, zodat je een
// dag achter elkaar kunt invullen. Na een afgekeurd formulier blijft staan wat er was ingevuld.
if (!is_post() && $form['datum'] === '') {
    $form['datum'] = (string) db()->query('SELECT datum FROM events WHERE datum >= CURDATE() ORDER BY id DESC LIMIT 1')->fetchColumn();
}

$editing = (int) $form['id'] > 0;
admin_header('Planning', 'planning');
?>
<div class="split">
    <section class="panel" id="formulier">
        <h2><?= $editing ? 'Activiteit bewerken' : 'Activiteit toevoegen' ?></h2>
        <?php foreach ($errors as $error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endforeach; ?>
        <form method="post" class="form" action="planning.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label>Naam van de activiteit <input name="titel" maxlength="150" value="<?= e($form['titel']) ?>" required placeholder="Bijv. Verlichte optocht"></label>
            <div class="form-row">
                <label>Datum <input type="date" name="datum" value="<?= e($form['datum']) ?>" required></label>
                <label>Begintijd <input type="time" name="start_tijd" value="<?= e($form['start_tijd']) ?>"></label>
                <label>Eindtijd <span class="optional">(mag leeg)</span> <input type="time" name="eind_tijd" value="<?= e($form['eind_tijd']) ?>"></label>
            </div>
            <label>Locatie <input name="locatie" maxlength="150" value="<?= e($form['locatie']) ?>" placeholder="Bijv. De Gevel, Markt 3"></label>
            <label>Omschrijving <span class="optional">(mag leeg)</span> <textarea name="omschrijving" rows="4"><?= e($form['omschrijving']) ?></textarea></label>
            <label class="check"><input type="checkbox" name="uitgelicht" value="1"<?= $form['uitgelicht'] ? ' checked' : '' ?>> Uitlichten als hoogtepunt</label>
            <div class="form-actions">
                <button class="btn"><?= $editing ? 'Wijzigingen opslaan' : 'Toevoegen aan planning' ?></button>
                <?php if ($editing || isset($_GET['kopie'])): ?><a href="planning.php">Annuleren</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2><?= $showPast ? 'Alle activiteiten' : 'Komende activiteiten' ?></h2>
            <?php if ($pastCount > 0): ?>
                <a href="<?= $showPast ? 'planning.php' : 'planning.php?alles=1' ?>"><?= $showPast ? 'Alleen komende tonen' : "Ook voorbije tonen ($pastCount)" ?></a>
            <?php endif; ?>
        </div>
        <?php if (!$events): ?>
            <p class="muted">Nog niets gepland. Voeg links de eerste activiteit toe.</p>
        <?php endif; ?>
        <?php $lastDate = null; foreach ($events as $event): ?>
            <?php if ($event['datum'] !== $lastDate): $lastDate = $event['datum']; ?>
                <h3 class="admin-day<?= $event['datum'] < date('Y-m-d') ? ' is-past' : '' ?>"><?= e(ucfirst(nl_date($event['datum']))) ?></h3>
            <?php endif; ?>
            <div class="row<?= (int) $event['id'] === (int) $form['id'] ? ' is-active' : '' ?>">
                <span class="row-time"><?= e(time_range($event['start_tijd'], $event['eind_tijd']) ?: '–') ?></span>
                <span class="row-main">
                    <strong><?= e($event['titel']) ?></strong><?= $event['uitgelicht'] ? ' <span class="tag">uitgelicht</span>' : '' ?>
                    <?php if ($event['locatie']): ?><br><span class="muted"><?= e($event['locatie']) ?></span><?php endif; ?>
                </span>
                <span class="row-actions">
                    <a href="planning.php?edit=<?= (int) $event['id'] ?>#formulier">Bewerken</a>
                    <a href="planning.php?kopie=<?= (int) $event['id'] ?>#formulier">Kopiëren</a>
                    <form method="post" data-confirm="Weet je zeker dat je &quot;<?= e($event['titel']) ?>&quot; wilt verwijderen?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                        <button class="link-button danger">Verwijderen</button>
                    </form>
                </span>
            </div>
        <?php endforeach; ?>
    </section>
</div>
<?php admin_footer();
