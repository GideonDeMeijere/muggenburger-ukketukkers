<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
require_once __DIR__ . '/../inc/images.php';
require_login();

function find_bericht(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM news WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function verwijder_nieuwsfoto(array $bericht): void
{
    delete_upload($bericht['foto']);
    delete_upload($bericht['thumb']);
}

$errors = [];
$form = ['id' => 0, 'titel' => '', 'datum' => date('Y-m-d'), 'inleiding' => '', 'tekst' => '', 'video_url' => '', 'foto' => null, 'thumb' => null, 'gepubliceerd' => 1];

if (is_post()) {
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('De foto is te groot om te uploaden. Kies een kleiner bestand.', 'error');
        redirect('nieuws.php');
    }
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        if ($bericht = find_bericht((int) ($_POST['id'] ?? 0))) {
            verwijder_nieuwsfoto($bericht);
            db()->prepare('DELETE FROM news WHERE id = ?')->execute([$bericht['id']]);
            flash('"' . $bericht['titel'] . '" is verwijderd.');
        }
        redirect('nieuws.php');
    }

    if ($action === 'save') {
        $bestaand = find_bericht((int) ($_POST['id'] ?? 0));
        $form = [
            'id' => $bestaand ? (int) $bestaand['id'] : 0,
            'titel' => trim((string) ($_POST['titel'] ?? '')),
            'datum' => trim((string) ($_POST['datum'] ?? '')),
            'inleiding' => trim((string) ($_POST['inleiding'] ?? '')),
            'tekst' => trim((string) ($_POST['tekst'] ?? '')),
            'video_url' => trim((string) ($_POST['video_url'] ?? '')),
            'foto' => $bestaand['foto'] ?? null,
            'thumb' => $bestaand['thumb'] ?? null,
            'gepubliceerd' => isset($_POST['gepubliceerd']) ? 1 : 0,
        ];
        $dt = DateTime::createFromFormat('Y-m-d', $form['datum']);
        if ($form['titel'] === '') $errors[] = 'Geef het bericht een titel.';
        if (mb_strlen($form['titel']) > 150) $errors[] = 'De titel mag maximaal 150 tekens zijn.';
        if (!$dt || $dt->format('Y-m-d') !== $form['datum']) $errors[] = 'Kies een datum.';
        if (mb_strlen($form['inleiding']) > 300) $errors[] = 'De korte samenvatting mag maximaal 300 tekens zijn.';
        if ($form['inleiding'] === '' && $form['tekst'] === '') $errors[] = 'Schrijf een samenvatting of een tekst.';
        if ($form['video_url'] !== '' && !preg_match('~^https?://~i', $form['video_url'])) $form['video_url'] = 'https://' . $form['video_url'];
        if ($form['video_url'] !== '' && (mb_strlen($form['video_url']) > 500 || video_info($form['video_url']) === null)) $errors[] = 'De videolink klopt niet. Kopieer de link uit de adresbalk van de video.';

        $nieuweFoto = null;
        $bestand = $_FILES['foto'] ?? null;
        if (!$errors && $bestand && $bestand['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $nieuweFoto = process_photo_upload((string) $bestand['tmp_name'], (int) $bestand['error'], (int) $bestand['size'], basename((string) $bestand['name']));
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }

        if (!$errors) {
            $foto = $form['foto'];
            $thumb = $form['thumb'];
            if ($nieuweFoto || isset($_POST['foto_weg'])) {
                if ($bestaand) verwijder_nieuwsfoto($bestaand);
                $foto = $nieuweFoto['bestand'] ?? null;
                $thumb = $nieuweFoto['thumb'] ?? null;
            }
            $params = [$form['titel'], $form['datum'], $form['inleiding'], $form['tekst'] !== '' ? $form['tekst'] : null, $form['video_url'], $foto, $thumb, $form['gepubliceerd']];
            if ($bestaand) {
                $params[] = $bestaand['id'];
                db()->prepare('UPDATE news SET titel = ?, datum = ?, inleiding = ?, tekst = ?, video_url = ?, foto = ?, thumb = ?, gepubliceerd = ? WHERE id = ?')->execute($params);
                flash('"' . $form['titel'] . '" is opgeslagen.');
            } else {
                db()->prepare('INSERT INTO news (titel, datum, inleiding, tekst, video_url, foto, thumb, gepubliceerd) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute($params);
                flash($form['gepubliceerd'] ? '"' . $form['titel'] . '" staat nu op de website.' : '"' . $form['titel'] . '" is bewaard als concept.');
            }
            redirect('nieuws.php');
        }
    }
} elseif (isset($_GET['edit']) && ($bericht = find_bericht((int) $_GET['edit']))) {
    $form = $bericht;
    $form['tekst'] = (string) $bericht['tekst'];
}

$berichten = db()->query('SELECT * FROM news ORDER BY datum DESC, id DESC')->fetchAll();
$editing = (int) $form['id'] > 0;

admin_header('Nieuws', 'nieuws');
?>
<div class="split">
    <section class="panel" id="formulier">
        <h2><?= $editing ? 'Bericht bewerken' : 'Nieuw bericht' ?></h2>
        <?php foreach ($errors as $error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endforeach; ?>
        <form method="post" class="form" action="nieuws.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label>Titel <input name="titel" maxlength="150" value="<?= e($form['titel']) ?>" required placeholder="Bijv. Desi de Eerste opent carnaval 2027"></label>
            <label>Datum <input type="date" name="datum" value="<?= e($form['datum']) ?>" required></label>
            <label>Korte samenvatting <span class="optional">(staat in het overzicht, max. 300 tekens)</span> <textarea name="inleiding" rows="2" maxlength="300"><?= e($form['inleiding']) ?></textarea></label>
            <label>Tekst <span class="optional">(witregel tussen alinea's; begin een regel met - voor een opsomming)</span> <textarea name="tekst" rows="9"><?= e($form['tekst']) ?></textarea></label>
            <label>Link naar video <span class="optional">(mag leeg)</span> <input name="video_url" maxlength="500" value="<?= e($form['video_url']) ?>" inputmode="url" placeholder="https://www.youtube.com/watch?v=..."></label>
            <p class="muted">Een link van YouTube of Vimeo wordt een videospeler in het bericht. Een link naar een andere site, zoals NH Nieuws, wordt een knop naar die video.</p>
            <?php if ($editing && $form['thumb']): ?>
                <p class="logo-huidig"><img src="<?= e(url('uploads/' . $form['thumb'])) ?>" alt=""></p>
                <label class="check"><input type="checkbox" name="foto_weg" value="1"> Foto weghalen</label>
            <?php endif; ?>
            <label><?= $editing && $form['thumb'] ? 'Andere foto kiezen' : 'Foto' ?> <span class="optional">(mag leeg)</span>
                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
            </label>
            <label class="check"><input type="checkbox" name="gepubliceerd" value="1"<?= $form['gepubliceerd'] ? ' checked' : '' ?>> Tonen op de website <span class="optional">(uitvinken bewaart het als concept)</span></label>
            <div class="form-actions">
                <button class="btn"><?= $editing ? 'Wijzigingen opslaan' : 'Bericht plaatsen' ?></button>
                <?php if ($editing): ?><a href="nieuws.php">Annuleren</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2><?= count($berichten) ?> <?= count($berichten) === 1 ? 'bericht' : 'berichten' ?></h2>
            <a href="<?= e(url('nieuws.php')) ?>" target="_blank" rel="noopener">Nieuwspagina bekijken</a>
        </div>
        <?php if (!$berichten): ?>
            <p class="muted">Nog geen nieuws. Schrijf links het eerste bericht.</p>
        <?php endif; ?>
        <?php foreach ($berichten as $b): ?>
            <div class="row<?= (int) $b['id'] === (int) $form['id'] ? ' is-active' : '' ?>">
                <span class="row-time"><?= e(nl_date($b['datum'], 'short')) ?></span>
                <span class="row-main">
                    <strong><?= e($b['titel']) ?></strong><?= $b['gepubliceerd'] ? '' : ' <span class="tag">concept</span>' ?>
                </span>
                <span class="row-actions">
                    <a href="nieuws.php?edit=<?= (int) $b['id'] ?>#formulier">Bewerken</a>
                    <form method="post" data-confirm="Weet je zeker dat je &quot;<?= e($b['titel']) ?>&quot; wilt verwijderen?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                        <button class="link-button danger">Verwijderen</button>
                    </form>
                </span>
            </div>
        <?php endforeach; ?>
    </section>
</div>
<?php admin_footer();
