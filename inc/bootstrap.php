<?php
declare(strict_types=1);

/*
 * Gedeelde basis voor elke pagina: configuratie, database, sessie,
 * helpers voor escapen, CSRF, instellingen en meldingen.
 */

define('ROOT', dirname(__DIR__));
define('UPLOAD_DIR', ROOT . '/uploads');

date_default_timezone_set('Europe/Amsterdam');
mb_internal_encoding('UTF-8');

$configFile = ROOT . '/config.local.php';
$GLOBALS['config'] = is_file($configFile) ? require $configFile : null;

if ($GLOBALS['config'] === null && !defined('INSTALLER')) {
    header('Location: ' . (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../' : '') . 'install/install.php');
    exit;
}

function config(string $key, $default = null)
{
    return $GLOBALS['config'][$key] ?? $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', config('db_host', 'localhost'), config('db_name'));
        $pdo = new PDO($dsn, config('db_user'), config('db_pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

/** Bouw een URL relatief aan de hoofdmap van de site. */
function url(string $path = ''): string
{
    return rtrim((string) config('base_url', ''), '/') . '/' . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Tekst met witregels omzetten naar alinea's. */
function paragraphs(?string $text): string
{
    $blocks = preg_split("/\R{2,}/", trim((string) $text)) ?: [];
    $out = '';
    foreach ($blocks as $block) {
        if ($block !== '') {
            $out .= '<p>' . nl2br(e($block)) . '</p>';
        }
    }
    return $out;
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT sleutel, waarde FROM settings') as $row) {
                $cache[$row['sleutel']] = (string) $row['waarde'];
            }
        } catch (PDOException $e) {
            // Database nog niet klaar: val terug op standaardwaarden.
        }
    }
    return $cache[$key] ?? $default;
}

function save_setting(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings (sleutel, waarde) VALUES (?, ?) ON DUPLICATE KEY UPDATE waarde = VALUES(waarde)');
    $stmt->execute([$key, $value]);
}

/* ---------- Sessie, CSRF en meldingen ---------- */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('ukketukkers');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    start_session();
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Het formulier is verlopen. Ga terug, ververs de pagina en probeer het opnieuw.');
    }
}

function flash(string $message, string $type = 'ok'): void
{
    start_session();
    $_SESSION['flash'][] = ['msg' => $message, 'type' => $type];
}

function take_flashes(): array
{
    start_session();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- Datums ---------- */

function nl_date(string $date, string $format = 'full'): string
{
    $days = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
    $months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $day = $days[(int) date('w', $ts)];
    $month = $months[(int) date('n', $ts) - 1];
    return match ($format) {
        'day' => $day,
        'short' => date('j', $ts) . ' ' . $month,
        default => $day . ' ' . date('j', $ts) . ' ' . $month . ' ' . date('Y', $ts),
    };
}

function nl_month_short(string $date): string
{
    $months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
    return $months[(int) date('n', strtotime($date)) - 1];
}

function time_range(?string $start, ?string $end): string
{
    $s = $start ? substr($start, 0, 5) : '';
    $t = $end ? substr($end, 0, 5) : '';
    if ($s && $t) {
        return $s . '–' . $t;
    }
    return $s;
}
