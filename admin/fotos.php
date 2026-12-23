<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
require_once __DIR__ . '/../inc/images.php';
require_login();

function find_album(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM albums WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

$albumId = (int) ($_GET['album'] ?? $_POST['album_id'] ?? 0);
$album = $albumId ? find_album($albumId) : null;
$back = $album ? 'fotos.php?album=' . $album['id'] : 'fotos.php';

if (is_post()) {
    // Te grote uploads komen helemaal leeg aan (ook zonder CSRF-veld).
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Dat waren te veel of te grote foto\'s in één keer. Upload ze in kleinere groepjes.', 'error');
        redirect($back);
    }
    csrf_check();
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'album_save':
            $titel = trim((string) ($_POST['titel'] ?? ''));
            $jaar = (int) ($_POST['jaar'] ?? 0);
            $omschrijving = trim((string) ($_POST['omschrijving'] ?? ''));
            if ($titel === '' || $jaar < 1900 || $jaar > 2100) {
                flash('Geef het album een naam en een geldig jaartal.', 'error');
                redirect($back);
            }
            if ($album) {
                db()->prepare('UPDATE albums SET titel = ?, jaar = ?, omschrijving = ? WHERE id = ?')->execute([mb_substr($titel, 0, 150), $jaar, $omschrijving !== '' ? $omschrijving : null, $album['id']]);
                flash('Het album is opgeslagen.');
                redirect($back);
            }
            db()->prepare('INSERT INTO albums (titel, jaar, omschrijving) VALUES (?, ?, ?)')->execute([mb_substr($titel, 0, 150), $jaar, $omschrijving !== '' ? $omschrijving : null]);
            flash('Album "' . $titel . '" is aangemaakt. Voeg nu foto\'s toe.');
            redirect('fotos.php?album=' . db()->lastInsertId());

        case 'album_delete':
            if ($album) {
                $stmt = db()->prepare('SELECT * FROM photos WHERE album_id = ?');
                $stmt->execute([$album['id']]);
                foreach ($stmt as $photo) {
                    delete_photo_files($photo);
                }
                db()->prepare('DELETE FROM albums WHERE id = ?')->execute([$album['id']]);
                flash('Album "' . $album['titel'] . '" en alle foto\'s erin zijn verwijderd.');
            }
            redirect('fotos.php');

        case 'upload':
            if (!$album) redirect('fotos.php');
            $files = $_FILES['fotos'] ?? null;
            $ok = 0;
            $problems = [];
            if ($files && is_array($files['name'])) {
                $insert = db()->prepare('INSERT INTO photos (album_id, bestand, thumb, breedte, hoogte, bijschrift) VALUES (?, ?, ?, ?, ?, ?)');
                foreach ($files['name'] as $i => $name) {
                    if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                    try {
                        $saved = process_photo_upload($files['tmp_name'][$i], (int) $files['error'][$i], (int) $files['size'][$i], basename((string) $name));
                        try {
                            $insert->execute([$album['id'], $saved['bestand'], $saved['thumb'], $saved['breedte'], $saved['hoogte'], '']);
                        } catch (PDOException $ex) {
                            delete_photo_files($saved);
                            throw new RuntimeException(basename((string) $name) . ' kon niet worden opgeslagen. Probeer het opnieuw.');
                        }
                        $ok++;
                    } catch (RuntimeException $ex) {
                        $problems[] = $ex->getMessage();
                    }
                }
            }
            if ($ok) flash($ok === 1 ? '1 foto toegevoegd.' : "$ok foto's toegevoegd.");
            foreach ($problems as $p) flash($p, 'error');
            if (!$ok && !$problems) flash('Kies eerst een of meer foto\'s.', 'error');
            redirect($back);

        case 'captions':
            if ($album) {
                $update = db()->prepare('UPDATE photos SET bijschrift = ? WHERE id = ? AND album_id = ?');
                foreach ((array) ($_POST['bijschrift'] ?? []) as $id => $text) {
                    $update->execute([mb_substr(trim((string) $text), 0, 255), (int) $id, $album['id']]);
                }
                $cover = (int) ($_POST['cover'] ?? 0);
                db()->prepare('UPDATE photos SET is_cover = (id = ?) WHERE album_id = ?')->execute([$cover, $album['id']]);
                flash('Bijschriften en albumfoto opgeslagen.');
            }
            redirect($back);

        case 'photo_delete':
            $stmt = db()->prepare('SELECT * FROM photos WHERE id = ? AND album_id = ?');
            $stmt->execute([(int) ($_POST['photo_id'] ?? 0), $albumId]);
            if ($photo = $stmt->fetch()) {
                delete_photo_files($photo);
                db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$photo['id']]);
                flash('De foto is verwijderd.');
            }
            redirect($back);
    }
    redirect($back);
}

$maxUpload = ini_get('upload_max_filesize');
$maxFiles = (int) ini_get('max_file_uploads');

if ($album) {
    $stmt = db()->prepare('SELECT * FROM photos WHERE album_id = ? ORDER BY created_at, id');
    $stmt->execute([$album['id']]);
    $photos = $stmt->fetchAll();

    admin_header('Album: ' . $album['titel'], 'fotos');
    ?>
    <p><a href="fotos.php">Alle albums</a> <span class="muted">|</span> <a href="<?= e(url('fotos.php?album=' . $album['id'])) ?>" target="_blank" rel="noopener">Album bekijken op de website</a></p>

    <section class="panel upload-panel">
        <h2>Foto's toevoegen</h2>
        <form method="post" enctype="multipart/form-data" class="form" data-upload>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
            <label class="dropzone">
                <span class="dropzone-text">Sleep foto's hierheen of klik om ze te kiezen</span>
                <span class="muted">JPG, PNG of WebP. Maximaal <?= e($maxUpload) ?> per foto en <?= $maxFiles ?> foto's per keer.</span>
                <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple required data-max-files="<?= $maxFiles ?>">
                <span class="dropzone-files" aria-live="polite"></span>
            </label>
            <button class="btn">Foto's uploaden</button>
        </form>
    </section>

    <section class="panel">
        <h2><?= count($photos) ?> <?= count($photos) === 1 ? 'foto' : "foto's" ?> in dit album</h2>
        <?php if (!$photos): ?>
            <p class="muted">Nog geen foto's. Upload ze hierboven.</p>
        <?php else: ?>
            <form method="post" id="captions">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="captions">
                <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
            </form>
            <div class="photo-grid">
                <?php foreach ($photos as $i => $photo): ?>
                    <figure class="photo-card">
                        <img src="<?= e(url('uploads/' . $photo['thumb'])) ?>" alt="" loading="lazy">
                        <label>Bijschrift <input form="captions" name="bijschrift[<?= (int) $photo['id'] ?>]" value="<?= e($photo['bijschrift']) ?>" maxlength="255"></label>
                        <label class="check"><input form="captions" type="radio" name="cover" value="<?= (int) $photo['id'] ?>"<?= $photo['is_cover'] || (!array_filter(array_column($photos, 'is_cover')) && $i === 0) ? ' checked' : '' ?>> Albumfoto</label>
                        <form method="post" data-confirm="Deze foto verwijderen?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="photo_delete">
                            <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                            <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                            <button class="link-button danger">Verwijderen</button>
                        </form>
                    </figure>
                <?php endforeach; ?>
            </div>
            <p><button class="btn" form="captions">Bijschriften opslaan</button></p>
        <?php endif; ?>
    </section>

    <div class="split">
        <section class="panel">
            <h2>Album aanpassen</h2>
            <form method="post" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="album_save">
                <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                <label>Naam <input name="titel" value="<?= e($album['titel']) ?>" maxlength="150" required></label>
                <label>Jaar <input type="number" name="jaar" value="<?= (int) $album['jaar'] ?>" min="1900" max="2100" required></label>
                <label>Omschrijving <span class="optional">(mag leeg)</span> <textarea name="omschrijving" rows="3"><?= e((string) $album['omschrijving']) ?></textarea></label>
                <button class="btn">Album opslaan</button>
            </form>
        </section>
        <section class="panel panel-danger">
            <h2>Album verwijderen</h2>
            <p>Hiermee verwijder je het album en alle <?= count($photos) ?> foto's erin. Dit kun je niet ongedaan maken.</p>
            <form method="post" data-confirm="Weet je zeker dat je het hele album &quot;<?= e($album['titel']) ?>&quot; wilt verwijderen?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="album_delete">
                <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                <button class="btn btn-danger">Album verwijderen</button>
            </form>
        </section>
    </div>
    <?php
    admin_footer();
    exit;
}

$albums = db()->query('SELECT a.*, COUNT(p.id) AS aantal FROM albums a LEFT JOIN photos p ON p.album_id = a.id GROUP BY a.id ORDER BY a.jaar DESC, a.created_at DESC')->fetchAll();

admin_header("Foto's", 'fotos');
?>
<div class="split">
    <section class="panel">
        <h2>Nieuw album</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="album_save">
            <label>Naam <input name="titel" maxlength="150" required placeholder="Bijv. Verlichte optocht"></label>
            <label>Jaar <input type="number" name="jaar" value="<?= (int) date('Y', carnaval_start() ?? time()) ?>" min="1900" max="2100" required></label>
            <label>Omschrijving <span class="optional">(mag leeg)</span> <textarea name="omschrijving" rows="3"></textarea></label>
            <button class="btn">Album aanmaken</button>
        </form>
    </section>
    <section class="panel">
        <h2>Albums</h2>
        <?php if (!$albums): ?><p class="muted">Nog geen albums. Maak links het eerste album aan.</p><?php endif; ?>
        <?php foreach ($albums as $a): ?>
            <div class="row">
                <span class="row-time"><?= (int) $a['jaar'] ?></span>
                <span class="row-main"><strong><?= e($a['titel']) ?></strong><br><span class="muted"><?= (int) $a['aantal'] ?> <?= (int) $a['aantal'] === 1 ? 'foto' : "foto's" ?></span></span>
                <span class="row-actions"><a href="fotos.php?album=<?= (int) $a['id'] ?>">Foto's beheren</a></span>
            </div>
        <?php endforeach; ?>
    </section>
</div>
<?php admin_footer();
