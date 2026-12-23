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

/** Zijn er al beheerders? Een onbereikbare database telt niet als 'nog niet geïnstalleerd'. */
function is_installed(): bool
{
    try {
        return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') { // de tabel bestaat nog niet
            return false;
        }
        throw $e;
    }
}

const CODE_BESTAND = ROOT . '/installatiecode.php';

/**
 * De installatiecode staat in een bestand op de server. Alleen wie bij de bestanden kan,
 * kan dus installeren; een toevallige bezoeker niet. Geeft null als er geen code is.
 */
function installatiecode(): ?string
{
    if (!is_file(CODE_BESTAND) && ($f = @fopen(CODE_BESTAND, 'x'))) {
        fwrite($f, "<?php return '" . bin2hex(random_bytes(8)) . "';\n");
        fclose($f);
    }
    $inhoud = (string) @file_get_contents(CODE_BESTAND);
    return preg_match("/return\s*'([^']{10,})'/", $inhoud, $m) === 1 ? $m[1] : null;
}

if (config('db_name') !== null) {
    try {
        $step = is_installed() ? 'done' : 'admin';
    } catch (PDOException $e) {
        error_log('Installatie: ' . $e->getMessage());
        http_response_code(503);
        $step = 'storing';
    }
}
// Al geïnstalleerd: de installatiepagina is dicht en verwijst naar het beheer.
if ($step === 'done') {
    redirect('../admin/login.php');
}

// Eerst laten zien dat je bij de bestanden op de server kunt.
if ($step !== 'storing') {
    $code = installatiecode();
    if ($code === null || !hash_equals($code, (string) ($_SESSION['installatiecode'] ?? ''))) {
        $step = 'code';
    }
}

if (is_post()) {
    csrf_check();

    if ($step === 'code') {
        $ingevuld = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
        if ($code !== null && hash_equals($code, $ingevuld)) {
            session_regenerate_id(true);
            $_SESSION['installatiecode'] = $code;
            redirect('install.php');
        }
        $errors[] = 'Deze code klopt niet. Kopieer hem precies uit het bestand installatiecode.php.';
    } elseif ($step === 'db') {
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
            try {
                // Eén installatie tegelijk: na een dubbelklik ziet de tweede dat het al klaar is
                $slot = (int) db()->query("SELECT GET_LOCK('ukketukkers_installatie', 15)")->fetchColumn();
                if ($slot !== 1) {
                    throw new RuntimeException('Er loopt al een installatie.');
                }
                if (is_installed()) {
                    redirect('../admin/login.php');
                }
                run_schema(db());
                db()->prepare('INSERT INTO users (naam, email, password_hash) VALUES (?, ?, ?)')
                    ->execute([mb_substr($naam, 0, 100), $email, password_hash($pass, PASSWORD_DEFAULT)]);
                db()->query("SELECT RELEASE_LOCK('ukketukkers_installatie')")->fetchColumn();
                unset($_SESSION['installatiecode']);
                @unlink(CODE_BESTAND);
                $step = 'done';
                $justInstalled = true;
            } catch (RuntimeException $e) { // ook databasefouten (PDOException)
                error_log('Installatie: ' . $e->getMessage());
                $errors[] = 'De installatie is niet gelukt. Probeer het nog eens. (Melding: ' . $e->getMessage() . ')';
            }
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

    <?php if ($step === 'storing'): ?>
        <p class="alert alert-error">De database is niet bereikbaar. Probeer het over een paar minuten opnieuw.</p>
        <p>Blijft dit zo? Controleer dan de databasegegevens in <code>config.local.php</code>, of vraag je hostingpartij of de database aan staat.</p>
    <?php elseif ($step === 'code'): ?>
        <p>Zo weten we zeker dat jij de eigenaar bent, en geen toevallige bezoeker.</p>
        <?php if ($code !== null): ?>
            <p>Open op de server het bestand <code>installatiecode.php</code> (in de File Manager, in dezelfde map als <code>index.php</code>). Kopieer de code die tussen de aanhalingstekens staat.</p>
        <?php else: ?>
            <p>Maak op de server het bestand <code>installatiecode.php</code>, in dezelfde map als <code>index.php</code>, met deze inhoud. Verzin zelf een code van minstens 10 tekens en ververs daarna deze pagina.</p>
            <textarea readonly rows="2" class="code">&lt;?php return 'jouw-eigen-code';</textarea>
        <?php endif; ?>
        <?php if ($code !== null): ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <label>Installatiecode <input name="code" autocomplete="off" required autofocus></label>
            <button class="btn">Verder</button>
        </form>
        <?php endif; ?>
    <?php elseif ($step === 'db'): ?>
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
