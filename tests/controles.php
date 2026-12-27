<?php
declare(strict_types=1);
/*
 * Automatische controles. Draait in een tijdelijke kopie van de site en een aparte,
 * lege database, dus raakt de echte site nooit aan. Zie README.md bij "Lokaal testen".
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$dbNaam = (string) getenv('TEST_DB');
$dbUser = (string) getenv('TEST_DB_USER');
$dbPass = (string) getenv('TEST_DB_PASS');
$dbHost = getenv('TEST_DB_HOST') ?: 'localhost';
if (!str_ends_with($dbNaam, '_test')) {
    exit("Stel TEST_DB in op een aparte database waarvan de naam eindigt op _test. Alles erin wordt gewist.\n");
}
$db = new PDO("mysql:host=$dbHost;dbname=$dbNaam;charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$leeg = function () use ($db): void {
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tabel) {
        $db->exec("DROP TABLE `$tabel`");
    }
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
};
$tel = fn(string $sql): int => (int) $db->query($sql)->fetchColumn();
$leeg();

/* ---------- Kopie van de site en een testserver ---------- */
$bron = getenv('TEST_SITE') ?: dirname(__DIR__);
$tijdelijk = sys_get_temp_dir() . '/ukk-controle-' . bin2hex(random_bytes(4));
$site = $tijdelijk . '/site';
mkdir($site, 0700, true);
foreach (['admin', 'assets', 'inc', 'install'] as $map) {
    exec('cp -r ' . escapeshellarg("$bron/$map") . ' ' . escapeshellarg($site));
}
foreach (glob("$bron/*.php") as $bestand) {
    if (!in_array(basename($bestand), ['config.local.php', 'installatiecode.php'], true)) {
        copy($bestand, $site . '/' . basename($bestand));
    }
}
mkdir("$site/uploads/thumbs", 0700, true);
$poort = random_int(20000, 40000);
$proces = proc_open([PHP_BINARY, '-d', 'display_errors=1', '-S', "127.0.0.1:$poort", '-t', $site, "$site/inc/router.php"],
    [1 => ['file', "$tijdelijk/server.log", 'a'], 2 => ['file', "$tijdelijk/server.log", 'a']], $pipes, $site, ['PHP_CLI_SERVER_WORKERS' => '6'] + getenv());
register_shutdown_function(function () use ($proces, $tijdelijk): void {
    proc_terminate($proces);
    exec('rm -rf ' . escapeshellarg($tijdelijk));
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $poort); $i++) {
    usleep(100000);
}

/* ---------- Kleine browser ---------- */
final class Bezoeker
{
    private string $koekjes = '';
    public int $status = 0;
    public string $naar = '';
    public string $html = '';

    public function __construct(private int $poort) {}

    public function ga(string $pad, ?array $velden = null, string $extra = ''): string
    {
        $this->naar = '';
        $kop = "Cookie: {$this->koekjes}\r\n" . $extra . ($velden === null ? '' : "Content-Type: application/x-www-form-urlencoded\r\n");
        $this->html = (string) file_get_contents("http://127.0.0.1:{$this->poort}$pad", false, stream_context_create(['http' => [
            'method' => $velden === null ? 'GET' : 'POST', 'header' => $kop, 'content' => http_build_query($velden ?? []),
            'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 30,
        ]]));
        foreach ($http_response_header as $regel) {
            if (preg_match('~^HTTP/\S+ (\d+)~', $regel, $m)) $this->status = (int) $m[1];
            if (preg_match('~^Location: (.+)~i', $regel, $m)) $this->naar = trim($m[1]);
            if (preg_match('~^Set-Cookie: (ukketukkers=[^;]+)~i', $regel, $m)) $this->koekjes = $m[1];
        }
        return $this->html;
    }

    public function code(string $pad): string
    {
        $this->ga($pad);
        return preg_match('~name="csrf" value="([^"]+)"~', $this->html, $m) ? $m[1] : '';
    }

    public function verstuur(string $pad, array $velden): string
    {
        return $this->ga($pad, ['csrf' => $this->code($pad)] + $velden);
    }

    public function cookie(): string { return $this->koekjes; }
}

$fouten = 0;
$controle = function (string $wat, bool $goed) use (&$fouten): void {
    echo ($goed ? 'goed  ' : 'FOUT  ') . $wat . "\n";
    $fouten += $goed ? 0 : 1;
};
$nieuw = fn(): Bezoeker => new Bezoeker($poort);
$installeer = '/install/install.php';
$configBestand = "$site/config.local.php";
$config = fn(string $wachtwoord): string => '<?php return ' . var_export(['db_host' => $dbHost, 'db_name' => $dbNaam, 'db_user' => $dbUser, 'db_pass' => $wachtwoord, 'base_url' => ''], true) . ';';
$beheerder = ['naam' => 'Eerste', 'email' => 'eerste@example.org', 'wachtwoord' => 'geheim-wachtwoord'];

/* ---------- Installatie ---------- */
file_put_contents($configBestand, $config($dbPass . '-fout'));
$b = $nieuw();
$b->ga($installeer);
$controle('installatie: database onbereikbaar geeft een melding, geen formulier', $b->status === 503 && !str_contains($b->html, '<form'));

file_put_contents($configBestand, $config($dbPass));
$vreemde = $nieuw();
$vreemde->verstuur($installeer, $beheerder);
$vreemde->verstuur($installeer, ['code' => 'verkeerde-code'] + $beheerder);
$gekaapt = (bool) $db->query("SHOW TABLES LIKE 'users'")->fetch() && $tel('SELECT COUNT(*) FROM users') > 0;
$controle('installatie: een bezoeker zonder code kan geen beheerder worden', !$gekaapt);
$leeg();

$eigenaar = $nieuw();
$eigenaar->ga($installeer);
if (preg_match("/return '([^']+)'/", (string) @file_get_contents("$site/installatiecode.php"), $m)) {
    $eigenaar->verstuur($installeer, ['code' => $m[1]]);
}
$schema = file_get_contents("$site/install/schema.sql");
file_put_contents("$site/install/schema.sql", "DIT IS GEEN SQL;\n" . $schema);
$eigenaar->verstuur($installeer, $beheerder);
$controle('installatie: een databasefout geeft een nette melding', $eigenaar->status === 200 && str_contains($eigenaar->html, 'De installatie is niet gelukt'));
file_put_contents("$site/install/schema.sql", $schema);

// Twee browsers van de eigenaar versturen tegelijk, elk met een eigen e-mailadres. Een trage
// opdracht vooraan in het schema zorgt dat ze elkaar echt overlappen.
file_put_contents("$site/install/schema.sql", "SELECT SLEEP(2) INTO @wacht;\n" . $schema);
$tweede = $nieuw();
$tweede->ga($installeer);
if (isset($m[1])) {
    $tweede->verstuur($installeer, ['code' => $m[1]]);
}
$klaar = [];
foreach (['a' => $eigenaar, 'b' => $tweede] as $wie => $browser) {
    $klaar[$wie] = [$browser->code($installeer), $browser->cookie()];
}
$stromen = [];
foreach ($klaar as $wie => [$csrf, $koekje]) {
    $inhoud = http_build_query(['csrf' => $csrf, 'email' => "$wie@example.org"] + $beheerder);
    $s = fsockopen('127.0.0.1', $poort);
    fwrite($s, "POST $installeer HTTP/1.0\r\nHost: 127.0.0.1\r\nCookie: $koekje\r\nContent-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($inhoud) . "\r\n\r\n" . $inhoud);
    $stromen[] = $s;
    usleep(300000); // zodat een ander proces van de testserver het tweede verzoek oppakt
}
array_map('stream_get_contents', $stromen);
file_put_contents("$site/install/schema.sql", $schema);
$controle('installatie: de eigenaar kan installeren, en dubbel versturen geeft één beheerder', $tel('SELECT COUNT(*) FROM users') === 1);
$controle('installatie: het voorbeeldprogramma staat klaar', $tel('SELECT COUNT(*) FROM events') > 0);
$controle('installatie: de code is na afloop opgeruimd', !is_file("$site/installatiecode.php"));

$db->exec('DELETE FROM events');
foreach (preg_split('/;\s*\R/', preg_replace('/^--.*$/m', '', $schema)) as $opdracht) {
    if (trim($opdracht) !== '') $db->exec($opdracht);
}
$controle('installatie: een leeggemaakte planning wordt niet opnieuw gevuld', $tel('SELECT COUNT(*) FROM events') === 0);

/* ---------- Inloggen ---------- */
$db->exec("UPDATE settings SET waarde = '0' WHERE sleutel = 'onderhoud'");
$db->exec('DELETE FROM users');
$maak = $db->prepare('INSERT INTO users (naam, email, password_hash) VALUES (?, ?, ?)');
$maak->execute(['Een', 'een@example.org', password_hash('wachtwoord-een', PASSWORD_DEFAULT)]);
$maak->execute(['Twee', 'twee@example.org', password_hash('wachtwoord-twee', PASSWORD_DEFAULT)]);

$b = $nieuw();
$b->ga('/admin/login', ['csrf' => '', 'email' => 'een@example.org', 'wachtwoord' => 'wachtwoord-een']);
$controle('beveiliging: een lege formuliercode wordt geweigerd', $b->status === 400);

$b = $nieuw();
for ($i = 0; $i < 3; $i++) $b->verstuur('/admin/login', ['email' => 'twee@example.org', 'wachtwoord' => 'gok']);
$b->verstuur('/admin/login', ['email' => 'een@example.org', 'wachtwoord' => 'wachtwoord-een']);
$controle('inloggen: het juiste wachtwoord werkt', str_contains($b->naar, '/admin/'));
$controle('inloggen: eigen account wist de gokken op een ander account niet', $tel("SELECT COUNT(*) FROM login_attempts WHERE email = 'twee@example.org'") === 3);
$db->exec('DELETE FROM login_attempts');

$duur = function (string $email) use ($nieuw, $db): float {
    $tijden = [];
    for ($i = 0; $i < 5; $i++) {
        $db->exec('DELETE FROM login_attempts');
        $x = $nieuw();
        $csrf = $x->code('/admin/login');
        $t = microtime(true);
        $x->ga('/admin/login', ['csrf' => $csrf, 'email' => $email, 'wachtwoord' => 'gok']);
        $tijden[] = microtime(true) - $t;
    }
    sort($tijden);
    return $tijden[2];
};
$verhouding = $duur('bestaat-niet@example.org') / $duur('een@example.org');
$controle(sprintf('inloggen: onbekend adres duurt even lang als een bekend adres (%.2f)', $verhouding), $verhouding > 0.7 && $verhouding < 1.4);
$db->exec('DELETE FROM login_attempts');

/* ---------- Beheer (als "Een" ingelogd) ---------- */
$b->verstuur('/admin/fotos', ['action' => 'album_save', 'titel' => 'Nul', 'jaar' => '2027', 'omschrijving' => '0']);
$controle('foto\'s: omschrijving "0" blijft bewaard', $tel("SELECT COUNT(*) FROM albums WHERE omschrijving = '0'") === 1);
$b->verstuur('/admin/planning', ['action' => 'save', 'titel' => 'Nul', 'datum' => '2099-02-09', 'omschrijving' => '0']);
$controle('planning: omschrijving "0" blijft bewaard', $tel("SELECT COUNT(*) FROM events WHERE omschrijving = '0'") === 1);
$b->verstuur('/admin/planning', ['action' => 'save', 'titel' => 'Later toegevoegd', 'datum' => '2099-02-05']);

$datum = fn(string $html): ?string => preg_match('~name="datum" value="([^"]*)"~', $html, $m) ? $m[1] : null;
$controle('planning: nieuwe activiteit begint op de dag van de laatst toegevoegde', $datum($b->ga('/admin/planning')) === '2099-02-05');
$controle('planning: een vergeten datum blijft leeg na de foutmelding', $datum($b->verstuur('/admin/planning', ['action' => 'save', 'titel' => 'X', 'datum' => ''])) === '');

// Simuleer dat iemand anders hetzelfde adres net vóór ons opslaat
$db->exec("CREATE TRIGGER net_ervoor BEFORE INSERT ON users FOR EACH ROW SET NEW.email = 'een@example.org'");
$b->verstuur('/admin/gebruikers', ['action' => 'add', 'naam' => 'Dubbel', 'email' => 'nieuw@example.org', 'wachtwoord' => 'lang-genoeg-wachtwoord']);
$controle('beheerders: dubbel e-mailadres op hetzelfde moment geeft een nette melding', $b->status === 302 && str_contains($b->ga('/admin/gebruikers'), 'al een beheerder met dit e-mailadres'));
$db->exec('DROP TRIGGER net_ervoor');

/* ---------- Sessies ---------- */
$inlog = fn(string $wachtwoord): array => ['email' => 'een@example.org', 'wachtwoord' => $wachtwoord];
$ander = $nieuw();
$ander->verstuur('/admin/login', $inlog('wachtwoord-een'));
$ander->ga('/admin/');
$ingelogd = $ander->status === 200;
$b->verstuur('/admin/gebruikers', ['action' => 'password', 'huidig' => 'wachtwoord-een', 'nieuw' => 'nieuw-wachtwoord-een', 'herhaal' => 'nieuw-wachtwoord-een']);
$ander->ga('/admin/');
$controle('sessies: na een nieuw wachtwoord vallen andere apparaten eruit', $ingelogd && $ander->status === 302);
$b->ga('/admin/');
$controle('sessies: wie het wachtwoord wijzigt blijft zelf ingelogd', $b->status === 200);

$db->exec("UPDATE settings SET waarde = '1' WHERE sleutel = 'onderhoud'");
$twee = $nieuw();
$twee->verstuur('/admin/login', ['email' => 'twee@example.org', 'wachtwoord' => 'wachtwoord-twee']);
$twee->ga('/planning');
$zagSite = $twee->status === 200;
$db->exec("DELETE FROM users WHERE email = 'twee@example.org'");
$twee->ga('/planning');
$controle('sessies: een verwijderde beheerder kijkt niet meer langs het onderhoud', $zagSite && $twee->status === 503);
$db->exec("UPDATE settings SET waarde = '0' WHERE sleutel = 'onderhoud'");

/* ---------- Bezoekers tellen ---------- */
$dagtotaal = fn(string $soort, string $sleutel = ''): int => $tel("SELECT COALESCE(SUM(aantal), 0) FROM bezoek_dagen WHERE soort = '$soort' AND sleutel = '$sleutel'");
$tik = function (array $velden, string $agent = 'Mozilla/5.0 (iPhone) Mobile Safari', ?Bezoeker $wie = null, ?string $herkomst = null) use ($nieuw, $poort): int {
    $wie ??= $nieuw();
    $wie->ga('/tel', $velden, "User-Agent: $agent\r\n" . 'Origin: ' . ($herkomst ?? "http://127.0.0.1:$poort") . "\r\n");
    return $wie->status;
};
$tik(['pad' => '/', 'bron' => 'https://www.google.nl/search?q=geheim']);
$tik(['pad' => '/planning', 'bron' => '']);
$tik(['pad' => '/planning', 'bron' => 'https://l.facebook.com/'], 'Mozilla/5.0 (Windows NT 10.0) Firefox');
$controle('bezoekers: twee bezoekers, drie weergaven', $dagtotaal('bezoekers') === 2 && $dagtotaal('weergaven') === 3 && $dagtotaal('pagina', 'planning') === 2);
$controle('bezoekers: bron en apparaat kloppen', $dagtotaal('bron', 'Google') === 1 && $dagtotaal('bron', 'Facebook') === 1 && $dagtotaal('apparaat', 'Telefoon') === 1 && $dagtotaal('apparaat', 'Computer') === 1);
$tik(['pad' => '/'], 'Googlebot/2.1');
$tik(['pad' => '/'], 'Mozilla/5.0 X', $b);
$tik(['pad' => '/'], 'Mozilla/5.0 Y', null, 'https://kwaad.example');
$tik(['pad' => '/verzonnen']);
$tik(['pad' => '/nieuws/999999']);
$tik(['pad' => ['a'], 'bron' => ['b'], 'soort' => ['c']], 'Mozilla/5.0 Z');
$controle('bezoekers: robots, beheerders, andere sites en verzonnen pagina\'s tellen niet', $dagtotaal('weergaven') === 4 && $dagtotaal('bezoekers') === 3);
$alles = json_encode([$db->query('SELECT * FROM bezoek_vandaag')->fetchAll(), $db->query('SELECT * FROM bezoek_dagen')->fetchAll()]);
$controle('bezoekers: geen IP-adres, browser of zoekwoord bewaard', !preg_match('/127\.0\.0\.1|Mozilla|geheim/', $alles));
$b->ga('/admin/bezoekers');
$controle('bezoekers: beheerder ziet de monitor', $b->status === 200 && str_contains($b->html, 'Meest bekeken pagina'));
foreach (['7', '90', '365', 'onzin'] as $p) {
    $b->ga('/admin/bezoekers?periode=' . $p);
    if ($b->status !== 200) $controle("bezoekers: periode $p", false);
}
$x = $nieuw();
$x->ga('/admin/bezoekers');
$controle('bezoekers: zonder inlog geen toegang', $x->status === 302);
$db->exec("UPDATE settings SET waarde = '2020-01-01:oud' WHERE sleutel = 'bezoek_geheim'");
$db->exec("UPDATE bezoek_vandaag SET datum = '2020-01-01'");
$tik(['pad' => '/']);
$controle('bezoekers: een nieuwe dag wist de sporen van de vorige', $tel('SELECT COUNT(*) FROM bezoek_vandaag') === 1 && $tel("SELECT COUNT(*) FROM settings WHERE waarde = '2020-01-01:oud'") === 0);

/* ---------- Aftelklok ---------- */
$klok = function (string $start) use ($db, $nieuw): string {
    $db->prepare("UPDATE settings SET waarde = ? WHERE sleutel = 'carnaval_start'")->execute([$start]);
    return $nieuw()->ga('/');
};
$controle('aftelklok: telt af naar de Nederlandse tijd', str_contains($klok('2027-02-05T11:11'), 'data-start="2027-02-05T11:11:00+01:00"'));
$controle('aftelklok: verdwijnt bij een ongeldige datum', !str_contains($klok('geen datum'), 'class="countdown"'));

/* ---------- Foto's opslaan ---------- */
rmdir("$site/uploads/thumbs");
$proef = <<<'PHP'
define('INSTALLER', true);
require $argv[1] . '/inc/images.php';
if (!function_exists('save_photo_files')) exit(1);
try { save_photo_files(imagecreatetruecolor(50, 50), 'proef.jpg'); } catch (RuntimeException $e) { exit(0); }
exit(1);
PHP;
exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($proef) . ' ' . escapeshellarg($site) . ' 2>&1', $uit, $code);
$controle('foto\'s: mislukt de thumbnail, dan blijft de grote foto niet achter', $code === 0 && !is_file("$site/uploads/proef.jpg"));

$log = (string) file_get_contents("$tijdelijk/server.log");
$controle('geen PHP-fouten in het logboek', !preg_match('/PHP (Fatal|Parse|Warning|Deprecated|Notice)/', $log));
$db->exec('RENAME TABLE albums TO albums_weg');
$x = $nieuw();
$x->ga('/fotos');
$db->exec('RENAME TABLE albums_weg TO albums');
$controle('fouten: een bezoeker ziet geen technische gegevens', $x->status === 500 && !preg_match('/SQLSTATE|Stack trace|\.php/', $x->html));
if ($fouten) {
    preg_match_all('/.*PHP (?:Fatal|Parse|Warning|Deprecated|Notice).*/', $log, $m);
    echo implode("\n", array_slice($m[0], 0, 5)) . "\n";
}
$leeg();
echo $fouten ? "\n$fouten controle(s) mislukt\n" : "\nAlles in orde\n";
exit($fouten ? 1 : 0);
