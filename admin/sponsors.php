<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
require_once __DIR__ . '/../inc/images.php';
require_login();

/** Maak van "bakkerjansen.nl" een nette link; geeft null bij een ongeldig adres. */
function sponsor_website(string $invoer): ?string
{
    $invoer = trim($invoer);
    if ($invoer === '') {
        return '';
    }
    if (!preg_match('~^https?://~i', $invoer)) {
        $invoer = 'https://' . $invoer;
    }
    if (filter_var($invoer, FILTER_VALIDATE_URL) === false || !preg_match('~^https?://[^/\s]+\.[^/\s]+~i', $invoer)) {
        return null;
    }
    return mb_substr($invoer, 0, 255);
}

function find_sponsor(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM sponsors WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

$errors = [];
$form = ['id' => 0, 'naam' => '', 'website' => '', 'volgorde' => 0, 'logo' => ''];

if (is_post()) {
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Het logo is te groot om te uploaden. Kies een kleiner bestand.', 'error');
        redirect('sponsors.php');
    }
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'tekst') {
        save_setting('sponsors_tekst', trim((string) ($_POST['sponsors_tekst'] ?? '')));
        flash('De tekst op de sponsorpagina is opgeslagen.');
        redirect('sponsors.php');
    }

    if ($action === 'delete') {
        if ($sponsor = find_sponsor((int) ($_POST['id'] ?? 0))) {
            delete_upload($sponsor['logo']);
            db()->prepare('DELETE FROM sponsors WHERE id = ?')->execute([$sponsor['id']]);
            flash('Sponsor "' . $sponsor['naam'] . '" is verwijderd.');
        }
        redirect('sponsors.php');
    }

    if ($action === 'save') {
        $bestaand = find_sponsor((int) ($_POST['id'] ?? 0));
        $form = [
            'id' => $bestaand ? (int) $bestaand['id'] : 0,
            'naam' => trim((string) ($_POST['naam'] ?? '')),
            'website' => trim((string) ($_POST['website'] ?? '')),
            'volgorde' => (int) ($_POST['volgorde'] ?? 0),
            'logo' => $bestaand['logo'] ?? '',
        ];
        $website = sponsor_website($form['website']);
        if ($form['naam'] === '') $errors[] = 'Vul de naam van de sponsor in.';
        if (mb_strlen($form['naam']) > 150) $errors[] = 'De naam mag maximaal 150 tekens zijn.';
        if ($website === null) $errors[] = 'Het websiteadres klopt niet. Vul iets in als www.bakkerjansen.nl.';

        $bestand = $_FILES['logo'] ?? null;
        $nieuwLogo = null;
        $heeftBestand = $bestand && $bestand['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$errors && ($heeftBestand || !$bestaand)) {
            try {
                $nieuwLogo = process_logo_upload((string) ($bestand['tmp_name'] ?? ''), (int) ($bestand['error'] ?? UPLOAD_ERR_NO_FILE), (int) ($bestand['size'] ?? 0), basename((string) ($bestand['name'] ?? 'Het logo')));
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }

        if (!$errors) {
            $volgorde = max(-999, min(999, $form['volgorde']));
            if ($bestaand) {
                db()->prepare('UPDATE sponsors SET naam = ?, website = ?, logo = ?, volgorde = ? WHERE id = ?')
                    ->execute([$form['naam'], $website, $nieuwLogo ?? $bestaand['logo'], $volgorde, $bestaand['id']]);
                if ($nieuwLogo) {
                    delete_upload($bestaand['logo']);
                }
                flash('Sponsor "' . $form['naam'] . '" is opgeslagen.');
            } else {
                db()->prepare('INSERT INTO sponsors (naam, website, logo, volgorde) VALUES (?, ?, ?, ?)')
                    ->execute([$form['naam'], $website, $nieuwLogo, $volgorde]);
                flash('Sponsor "' . $form['naam'] . '" staat nu op de website.');
            }
            redirect('sponsors.php');
        }
    }
} elseif (isset($_GET['edit']) && ($sponsor = find_sponsor((int) $_GET['edit']))) {
    $form = $sponsor;
}

$sponsors = db()->query('SELECT * FROM sponsors ORDER BY volgorde, naam')->fetchAll();
$editing = (int) $form['id'] > 0;

admin_header('Sponsors', 'sponsors');
?>
<div class="split">
    <section class="panel" id="formulier">
        <h2><?= $editing ? 'Sponsor bewerken' : 'Sponsor toevoegen' ?></h2>
        <?php foreach ($errors as $error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endforeach; ?>
        <form method="post" class="form" action="sponsors.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label>Naam <input name="naam" maxlength="150" value="<?= e($form['naam']) ?>" required placeholder="Bijv. Bakkerij Jansen"></label>
            <label>Website <span class="optional">(mag leeg)</span> <input name="website" maxlength="255" value="<?= e($form['website']) ?>" inputmode="url" placeholder="www.bakkerijjansen.nl"></label>
            <?php if ($editing && $form['logo']): ?>
                <p class="logo-huidig"><img src="<?= e(url('uploads/' . $form['logo'])) ?>" alt="Huidig logo van <?= e($form['naam']) ?>"></p>
            <?php endif; ?>
            <label><?= $editing ? 'Ander logo kiezen' : 'Logo' ?> <?= $editing ? '<span class="optional">(laat leeg om het huidige te houden)</span>' : '' ?>
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif"<?= $editing ? '' : ' required' ?>>
            </label>
            <p class="muted">PNG met een doorzichtige achtergrond ziet er het mooist uit. JPG, WebP en GIF kan ook.</p>
            <label>Volgorde <span class="optional">(lager staat eerder)</span> <input type="number" name="volgorde" value="<?= (int) $form['volgorde'] ?>" min="-999" max="999"></label>
            <div class="form-actions">
                <button class="btn"><?= $editing ? 'Wijzigingen opslaan' : 'Sponsor toevoegen' ?></button>
                <?php if ($editing): ?><a href="sponsors.php">Annuleren</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2><?= count($sponsors) ?> <?= count($sponsors) === 1 ? 'sponsor' : 'sponsors' ?></h2>
            <a href="<?= e(url('sponsors.php')) ?>" target="_blank" rel="noopener">Sponsorpagina bekijken</a>
        </div>
        <?php if (!$sponsors): ?>
            <p class="muted">Nog geen sponsors. Voeg links de eerste toe.</p>
        <?php endif; ?>
        <?php foreach ($sponsors as $s): ?>
            <div class="row<?= (int) $s['id'] === (int) $form['id'] ? ' is-active' : '' ?>">
                <span class="row-logo"><img src="<?= e(url('uploads/' . $s['logo'])) ?>" alt=""></span>
                <span class="row-main">
                    <strong><?= e($s['naam']) ?></strong>
                    <br><span class="muted"><?= $s['website'] !== '' ? e(preg_replace('~^https?://(www\.)?~i', '', rtrim($s['website'], '/'))) : 'geen website' ?></span>
                </span>
                <span class="row-actions">
                    <a href="sponsors.php?edit=<?= (int) $s['id'] ?>#formulier">Bewerken</a>
                    <form method="post" data-confirm="Weet je zeker dat je &quot;<?= e($s['naam']) ?>&quot; wilt verwijderen?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                        <button class="link-button danger">Verwijderen</button>
                    </form>
                </span>
            </div>
        <?php endforeach; ?>
    </section>
</div>

<section class="panel">
    <h2>Tekst boven de sponsors</h2>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="tekst">
        <label>Tekst <textarea name="sponsors_tekst" rows="3"><?= e(setting('sponsors_tekst')) ?></textarea></label>
        <button class="btn">Tekst opslaan</button>
    </form>
</section>
<?php admin_footer();
