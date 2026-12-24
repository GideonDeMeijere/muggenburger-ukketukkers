<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
$me = require_login();

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $naam = trim((string) ($_POST['naam'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pass = (string) ($_POST['wachtwoord'] ?? '');
        if ($naam === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Vul een naam en een geldig e-mailadres in.', 'error');
        } elseif (mb_strlen($pass) < 10) {
            flash('Kies een wachtwoord van minstens 10 tekens.', 'error');
        } else {
            $exists = db()->prepare('SELECT 1 FROM users WHERE email = ?');
            $exists->execute([$email]);
            if ($exists->fetchColumn()) {
                flash('Er is al een beheerder met dit e-mailadres.', 'error');
            } else {
                try {
                    db()->prepare('INSERT INTO users (naam, email, password_hash) VALUES (?, ?, ?)')
                        ->execute([mb_substr($naam, 0, 100), $email, password_hash($pass, PASSWORD_DEFAULT)]);
                    flash("$naam kan nu inloggen met $email. Geef het wachtwoord persoonlijk door.");
                } catch (PDOException $ex) {
                    // Net tegelijk toegevoegd (dubbelklik): de database houdt dubbele adressen tegen
                    if (($ex->errorInfo[1] ?? 0) !== 1062) throw $ex;
                    flash('Er is al een beheerder met dit e-mailadres.', 'error');
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $me['id']) {
            flash('Je kunt jezelf niet verwijderen.', 'error');
        } else {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            flash('De beheerder is verwijderd.');
        }
    } elseif ($action === 'password') {
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$me['id']]);
        $new = (string) ($_POST['nieuw'] ?? '');
        if (!password_verify((string) ($_POST['huidig'] ?? ''), (string) $stmt->fetchColumn())) {
            flash('Je huidige wachtwoord klopt niet.', 'error');
        } elseif (mb_strlen($new) < 10) {
            flash('Kies een nieuw wachtwoord van minstens 10 tekens.', 'error');
        } elseif ($new !== ($_POST['herhaal'] ?? '')) {
            flash('De twee nieuwe wachtwoorden zijn niet gelijk.', 'error');
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $me['id']]);
            log_sessie_in((int) $me['id'], $hash);
            flash('Je wachtwoord is gewijzigd. Op andere apparaten moet je opnieuw inloggen.');
        }
    }
    redirect('gebruikers.php');
}

$users = db()->query('SELECT id, naam, email, created_at FROM users ORDER BY naam')->fetchAll();
admin_header('Beheerders', 'gebruikers');
?>
<section class="panel">
    <h2>Wie kan er inloggen?</h2>
    <?php foreach ($users as $u): ?>
        <div class="row">
            <span class="row-main"><strong><?= e($u['naam']) ?></strong><?= (int) $u['id'] === (int) $me['id'] ? ' <span class="tag">jij</span>' : '' ?><br><span class="muted"><?= e($u['email']) ?></span></span>
            <span class="row-actions">
                <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                    <form method="post" data-confirm="<?= e($u['naam']) ?> verwijderen als beheerder?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button class="link-button danger">Verwijderen</button>
                    </form>
                <?php endif; ?>
            </span>
        </div>
    <?php endforeach; ?>
</section>

<div class="split">
    <section class="panel">
        <h2>Beheerder toevoegen</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <label>Naam <input name="naam" maxlength="100" required></label>
            <label>E-mailadres <input type="email" name="email" required></label>
            <label>Wachtwoord (minstens 10 tekens) <input type="password" name="wachtwoord" minlength="10" autocomplete="new-password" required></label>
            <button class="btn">Beheerder toevoegen</button>
        </form>
    </section>
    <section class="panel">
        <h2>Mijn wachtwoord wijzigen</h2>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Huidig wachtwoord <input type="password" name="huidig" autocomplete="current-password" required></label>
            <label>Nieuw wachtwoord <input type="password" name="nieuw" minlength="10" autocomplete="new-password" required></label>
            <label>Nieuw wachtwoord nog een keer <input type="password" name="herhaal" minlength="10" autocomplete="new-password" required></label>
            <button class="btn">Wachtwoord wijzigen</button>
        </form>
    </section>
</div>
<?php admin_footer();
