<?php
declare(strict_types=1);

/*
 * Gedeelde basis voor elke pagina: configuratie, database, sessie,
 * helpers voor escapen, CSRF, instellingen en meldingen.
 */

define('ROOT', dirname(__DIR__));
define('UPLOAD_DIR', ROOT . '/uploads');

date_default_timezone_set('Europe/Amsterdam');

/* Beveiligingsheaders voor elke PHP-pagina */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; "
        . "frame-src https://www.youtube-nocookie.com https://player.vimeo.com; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}
mb_internal_encoding('UTF-8');

/* Fouten horen in het logboek van de server, nooit op het scherm van de bezoeker */
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    set_exception_handler(function (Throwable $e): void {
        // Zonder de aanroepen erbij: daar kan een wachtwoord in staan
        error_log('PHP Fatal error:  Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex"><title>Even pech onderweg</title>'
            . '<style>body{font:1.05rem/1.6 system-ui,sans-serif;max-width:40rem;margin:3rem auto;padding:0 1rem;color:#3B0A0D}</style></head>'
            . '<body><h1>Even pech onderweg</h1><p>Er ging iets mis op de website. Probeer het over een paar minuten opnieuw.</p></body></html>';
    });
}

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

/**
 * Volledige URL voor zoekmachines en deelknoppen, altijd op https en zonder www.
 * Stel 'site_url' in config.local.php in om dit te overschrijven.
 */
function site_url(string $path = ''): string
{
    $base = (string) config('site_url', '');
    if ($base === '') {
        $host = preg_replace('/^www\./i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $local = preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host) === 1;
        $base = ($local ? 'http://' : 'https://') . $host . rtrim((string) config('base_url', ''), '/');
    }
    return rtrim($base, '/') . '/' . mooi_pad(ltrim($path, '/'));
}

/**
 * Maak van een bestandsnaam een net adres: 'planning.php' wordt 'planning', 'index.php' wordt ''
 * en 'nieuws.php?id=5' wordt 'nieuws/5'. De regels in .htaccess vertalen het terug.
 */
function mooi_pad(string $pad): string
{
    $pad = preg_replace([
        '~^nieuws\.php\?id=(\d+)(?=$|#)~',
        '~^fotos\.php\?album=(\d+)(?=$|#)~',
        '~^planning\.php\?archief(=1)?(?=$|#)~',
        '~^(admin/)?index\.php(?=$|[?#])~',
        '~^((?:admin/)?[a-z0-9-]+)\.php(?=$|[?#])~',
    ], ['nieuws/$1', 'fotos/$1', 'planning/archief', '$1', '$1'], $pad, 1);
    return (string) $pad;
}

/** Kort een tekst in tot hooguit $max tekens (veilig voor UTF-8, ook zonder mbstring). */
function kort(string $tekst, int $max): string
{
    if (preg_match_all('/./su', $tekst) <= $max) {
        return $tekst;
    }
    preg_match('/^.{0,' . ($max - 1) . '}/su', $tekst, $m);
    return rtrim($m[0]) . '…';
}

/** Bouw een URL relatief aan de hoofdmap van de site. */
function url(string $path = ''): string
{
    return rtrim((string) config('base_url', ''), '/') . '/' . mooi_pad(ltrim($path, '/'));
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Standaardteksten voor instellingen die nog niet in de database staan. */
const STANDAARD_TEKSTEN = [
    'over_kort_titel' => 'In het kort',
    'over_kort' => "Thuisbasis: De Gevel aan de Markt in Schagen\nTijdens carnaval: Heet Schagen Muggenburg\nEditie {jaar}: De {editie}e\nAan het hoofd: {koning}",
];

/** Tekst met witregels omzetten naar alinea's. */
function paragraphs(?string $text): string
{
    $blocks = preg_split("/\R{2,}/", trim((string) $text)) ?: [];
    $out = '';
    foreach ($blocks as $block) {
        if ($block === '') {
            continue;
        }
        // Regels die met "- ", "* " of "• " beginnen worden een opsomming
        $regels = preg_split('/\R/', $block) ?: [];
        $tekst = [];
        $lijst = [];
        foreach ($regels as $regel) {
            if (preg_match('/^\s*(?:[-*•])\s+(.+)$/u', $regel, $m)) {
                $lijst[] = '<li>' . auto_links(e(trim($m[1]))) . '</li>';
                continue;
            }
            if ($lijst) {
                $out .= ($tekst ? '<p>' . implode('<br>', $tekst) . '</p>' : '') . '<ul>' . implode('', $lijst) . '</ul>';
                $tekst = [];
                $lijst = [];
            }
            $tekst[] = auto_links(e($regel));
        }
        if ($tekst) {
            $out .= '<p>' . implode('<br>', $tekst) . '</p>';
        }
        if ($lijst) {
            $out .= '<ul>' . implode('', $lijst) . '</ul>';
        }
    }
    return $out;
}

/** Maak webadressen in (al ontsnapte) tekst klikbaar, ook zonder https:// ervoor. */
function auto_links(string $html): string
{
    return preg_replace_callback(
        '~(?<![\w@/.])((?:https?://)?(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+(?:nl|com|org|net|eu|be|de|info|tv)(?::\d+)?(?:/[^\s<]*)?)~i',
        function (array $m): string {
            $link = rtrim($m[1], '.,;:!?)');
            $rest = substr($m[1], strlen($link));
            $href = preg_match('~^https?://~i', $link) ? $link : 'https://' . $link;
            $eigen = stripos($link, 'muggenburgerukketukkers') !== false;
            return '<a href="' . $href . '"' . ($eigen ? '' : ' target="_blank" rel="noopener"') . '>' . $link . '</a>' . $rest;
        },
        $html
    ) ?? $html;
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

/** Het startmoment van carnaval (Nederlandse tijd), of null als er geen geldige datum is ingevuld. */
function carnaval_start(): ?int
{
    $tijd = strtotime(setting('carnaval_start'));
    return $tijd === false ? null : $tijd;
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
    ensure_session_dir();
    ini_set('session.use_strict_mode', '1'); // geen zelfbedachte sessienummers aannemen
    session_start();
}

/**
 * Zorg dat PHP sessies ergens kan opslaan. Op Plesk staat de sessiemap naast
 * httpdocs (map tmp); is die weg of niet schrijfbaar, dan kiezen we zelf een map.
 */
function ensure_session_dir(): void
{
    if (ini_get('session.save_handler') !== 'files') {
        return;
    }
    $current = (string) session_save_path();
    $current = substr($current, (int) strrpos(';' . $current, ';')); // "N;/pad" -> "/pad"
    if ($current !== '' && is_dir($current) && is_writable($current)) {
        return;
    }
    $candidates = [
        dirname(ROOT) . '/tmp',
        rtrim(sys_get_temp_dir(), '/') . '/ukketukkers-sessies',
        __DIR__ . '/.sessies', // binnen inc/, dat door .htaccess is afgeschermd
    ];
    foreach ($candidates as $dir) {
        if (!@is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        if (@is_dir($dir) && @is_writable($dir)) {
            session_save_path($dir);
            return;
        }
    }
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
    $verwacht = $_SESSION['csrf'] ?? '';
    // Zonder code in de sessie nooit goedkeuren: twee lege codes zijn ook 'gelijk'
    if (!is_string($sent) || !is_string($verwacht) || $verwacht === '' || !hash_equals($verwacht, $sent)) {
        http_response_code(400);
        $sessionLost = empty($_SESSION['csrf']);
        $back = e((string) ($_SERVER['REQUEST_URI'] ?? '/'));
        $tip = $sessionLost
            ? '<p>De website kon je gegevens tussen twee klikken niet onthouden. Meestal komt dat doordat de map <code>tmp</code> naast <code>httpdocs</code> ontbreekt of niet schrijfbaar is. Maak die map aan in de File Manager van Plesk, of vraag je hostingpartij om de mappen van het domein te herstellen. Controleer ook of cookies aan staan in je browser.</p>'
            : '<p>Je hebt de pagina waarschijnlijk te lang open laten staan, of in een ander tabblad opnieuw geopend.</p>';
        exit('<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Formulier verlopen</title><style>body{font:1.05rem/1.6 system-ui,sans-serif;max-width:40rem;margin:3rem auto;padding:0 1rem;color:#3B0A0D}'
            . 'a{display:inline-block;margin-top:1rem;padding:.7em 1.3em;background:#FFD21F;color:#3B0A0D;border:2px solid #3B0A0D;border-radius:999px;font-weight:800;text-decoration:none}'
            . 'code{background:#FFF1A8;padding:0 .3rem}</style></head><body><h1>Het formulier is verlopen</h1>'
            . $tip . '<a href="' . $back . '">Terug naar het formulier</a></body></html>');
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
