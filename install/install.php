<?php
declare(strict_types=1);

define('INSTALLER', true);
require_once __DIR__ . '/../inc/bootstrap.php';

start_session();
$errors = [];
$step = 'db';
$configContent = null;

function run_schema(PDO $pdo): void
{
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (preg_split('/;\s*\R/', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

function is_installed(): bool
{
    try {
        return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

if (config('db_name') !== null) {
    $step = is_installed() ? 'done' : 'admin';
}
// Al geïnstalleerd: de installatiepagina is dicht en verwijst naar het beheer.
if ($step === 'done') {
    redirect('../admin/login.php');
}

if (is_post()) {
    csrf_check();

    if ($step === 'db') {
        $cfg = [
            'db_host' => trim($_POST['db_host'] ?? 'localhost'),
            'db_name' => trim($_POST['db_name'] ?? ''),
            'db_user' => trim($_POST['db_user'] ?? ''),
            'db_pass' => (string) ($_POST['db_pass'] ?? ''),
            'base_url' => rtrim(trim($_POST['base_url'] ?? ''), '/'),
        ];
        try {
            new PDO("mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4", $cfg['db_user'], $cfg['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $configContent = "<?php\nreturn " . var_export($cfg, true) . ";\n";
            if (@file_put_contents(ROOT . '/config.local.php', $configContent) !== false) {
                redirect('install.php');
            }
            $step = 'copy';
        } catch (PDOException $e) {
            $errors[] = 'Geen verbinding met de database. Controleer de gegevens. (Melding: ' . $e->getMessage() . ')';
        }
    } elseif ($step === 'admin') {
        $naam = trim($_POST['naam'] ?? '');
        $email = mb_strtolower(trim($_POST['email'] ?? ''));
        $pass = (string) ($_POST['wachtwoord'] ?? '');
        if ($naam === '') $errors[] = 'Vul je naam in.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Vul een geldig e-mailadres in.';
        if (mb_strlen($pass) < 10) $errors[] = 'Kies een wachtwoord van minstens 10 tekens.';
        if (!$errors) {
            run_schema(db());
            db()->prepare('INSERT INTO users (naam, email, password_hash) VALUES (?, ?, ?)')
                ->execute([$naam, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $step = 'done';
            $justInstalled = true;
        }
    }
}
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Installatie website Ukketukkers</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <h1>Website installeren</h1>
    <?php foreach ($errors as $error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endforeach; ?>

    <?php if ($step === 'db'): ?>
        <p>Vul de gegevens in van de MySQL-database die je bij je hostingpartij hebt aangemaakt.</p>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <label>Databaseserver <input name="db_host" value="<?= e($_POST['db_host'] ?? 'localhost') ?>" required></label>
            <label>Databasenaam <input name="db_name" value="<?= e($_POST['db_name'] ?? '') ?>" required></label>
            <label>Gebruikersnaam <input name="db_user" value="<?= e($_POST['db_user'] ?? '') ?>" required></label>
            <label>Wachtwoord <input type="password" name="db_pass"></label>
            <label>Submap (meestal leeg laten) <input name="base_url" placeholder="bijv. /carnaval" value="<?= e($_POST['base_url'] ?? '') ?>"></label>
            <button class="btn">Verbinding opslaan</button>
        </form>
    <?php elseif ($step === 'copy'): ?>
        <p>De verbinding werkt, maar het bestand <code>config.local.php</code> kon niet automatisch worden opgeslagen. Maak dit bestand zelf aan in de hoofdmap van de website met deze inhoud, en ververs daarna deze pagina:</p>
        <textarea readonly rows="10" class="code"><?= e($configContent) ?></textarea>
    <?php elseif ($step === 'admin'): ?>
        <p>De database is gekoppeld. Maak nu het eerste beheerdersaccount aan. Daarna worden de tabellen en de startteksten aangemaakt.</p>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <label>Je naam <input name="naam" value="<?= e($_POST['naam'] ?? '') ?>" required></label>
            <label>E-mailadres <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></label>
            <label>Wachtwoord (minstens 10 tekens) <input type="password" name="wachtwoord" minlength="10" required></label>
            <button class="btn">Installeren</button>
        </form>
    <?php else: ?>
        <?php if (!empty($justInstalled)): ?>
            <p class="alert alert-ok">Alaaf! De website is geïnstalleerd.</p>
        <?php else: ?>
            <p>De website is al geïnstalleerd. Deze pagina doet niets meer.</p>
        <?php endif; ?>
        <p>Verwijder voor de zekerheid de map <code>install</code> van de server.</p>
        <p><a class="btn" href="../admin/login.php">Naar het beheer</a></p>
    <?php endif; ?>
</main>
</body>
</html>
