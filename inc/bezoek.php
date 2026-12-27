<?php
declare(strict_types=1);

/*
 * Bezoekers tellen zonder cookies en zonder IP-adressen te bewaren.
 *
 * - bezoek_dagen: alleen aantallen per dag, zonder iets over personen.
 * - bezoek_vandaag: een onherkenbaar kenmerk per bezoeker, om iemand niet dubbel te tellen.
 *   Het kenmerk hangt af van een geheim dat elke dag wisselt; daarna wordt alles gewist.
 */
require_once __DIR__ . '/bootstrap.php';

const BEZOEK_MAX_PER_DAG = 300; // meer weergaven van één bezoeker tellen niet mee
const BEZOEK_NU_MINUTEN = 5;

function bezoek_tabellen(): array
{
    return [
        'CREATE TABLE IF NOT EXISTS bezoek_dagen (
            datum DATE NOT NULL,
            soort VARCHAR(12) NOT NULL,
            sleutel VARCHAR(100) NOT NULL DEFAULT \'\',
            aantal INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (datum, soort, sleutel)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS bezoek_vandaag (
            datum DATE NOT NULL,
            kenmerk CHAR(64) NOT NULL,
            pad VARCHAR(100) NOT NULL DEFAULT \'\',
            weergaven SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            laatst DATETIME NOT NULL,
            PRIMARY KEY (datum, kenmerk),
            INDEX (laatst)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    ];
}

function bezoek_is_robot(string $agent): bool
{
    return $agent === '' || preg_match('~bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|headless|lighthouse|monitor|curl|wget|python|java/|http-?client~i', $agent) === 1;
}

function bezoek_apparaat(string $agent): string
{
    if (preg_match('~ipad|tablet|android(?!.*mobile)~i', $agent)) {
        return 'Tablet';
    }
    return preg_match('~mobi|iphone|android~i', $agent) ? 'Telefoon' : 'Computer';
}

/** Waar kwam de bezoeker vandaan? Alleen de naam van de site, nooit het volledige adres. */
function bezoek_bron(string $verwijzer): string
{
    $host = strtolower((string) parse_url($verwijzer, PHP_URL_HOST));
    $host = (string) preg_replace('~^www\.~', '', $host);
    $eigen = preg_replace('~^www\.|:\d+$~', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($host === '' || $host === $eigen || strlen($host) > 80 || !preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+$~', $host)) {
        return 'Rechtstreeks';
    }
    foreach (['google' => 'Google', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'bing' => 'Bing', 'duckduckgo' => 'DuckDuckGo'] as $deel => $naam) {
        if (preg_match('~(^|\.)' . $deel . '\.[a-z]{2,3}(\.[a-z]{2})?$~', $host)) {
            return $naam;
        }
    }
    return $host;
}

/** Zet het bezochte adres om naar een bekende pagina, of null als het niet meetelt. */
function bezoek_pad(string $pad, string $soort): ?string
{
    if ($soort === 'onderhoud' || $soort === '404') {
        return $soort;
    }
    $basis = rtrim((string) config('base_url', ''), '/');
    if ($basis !== '' && str_starts_with($pad, $basis . '/')) {
        $pad = substr($pad, strlen($basis));
    }
    $pad = mooi_pad(trim($pad, '/'));
    if (in_array($pad, ['', 'planning', 'planning/archief', 'fotos', 'nieuws', 'sponsors', 'over-ons'], true)) {
        return $pad;
    }
    if (preg_match('~^(nieuws|fotos)/(\d{1,9})$~', $pad, $m)) {
        $stmt = db()->prepare($m[1] === 'nieuws' ? 'SELECT 1 FROM news WHERE id = ? AND gepubliceerd = 1' : 'SELECT 1 FROM albums WHERE id = ?');
        $stmt->execute([(int) $m[2]]);
        return $stmt->fetchColumn() ? $m[1] . '/' . (int) $m[2] : null;
    }
    return null;
}

/** Het geheim van vandaag. Bij een nieuwe dag verdwijnt het oude, en daarmee elk spoor van gisteren. */
function bezoek_geheim(string $vandaag): string
{
    $nieuw = $vandaag . ':' . bin2hex(random_bytes(32));
    db()->prepare("INSERT IGNORE INTO settings (sleutel, waarde) VALUES ('bezoek_geheim', ?)")->execute([$nieuw]);
    $wissel = db()->prepare("UPDATE settings SET waarde = ? WHERE sleutel = 'bezoek_geheim' AND waarde NOT LIKE ?");
    $wissel->execute([$nieuw, $vandaag . ':%']);
    if ($wissel->rowCount() > 0) {
        db()->prepare('DELETE FROM bezoek_vandaag WHERE datum <> ?')->execute([$vandaag]);
    }
    return (string) db()->query("SELECT waarde FROM settings WHERE sleutel = 'bezoek_geheim'")->fetchColumn();
}

function tel_bezoek(string $pad, string $verwijzer): void
{
    $agent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
    $nu = new DateTimeImmutable();
    $vandaag = $nu->format('Y-m-d');
    $kenmerk = hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $agent, bezoek_geheim($vandaag));

    // MySQL telt 1 rij bij een nieuwe bezoeker en 2 bij een bekende
    $stmt = db()->prepare('INSERT INTO bezoek_vandaag (datum, kenmerk, pad, laatst) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE weergaven = LEAST(weergaven + 1, 60000), pad = VALUES(pad), laatst = VALUES(laatst)');
    $stmt->execute([$vandaag, $kenmerk, $pad, $nu->format('Y-m-d H:i:s')]);
    $isNieuw = $stmt->rowCount() === 1;
    if (!$isNieuw) {
        $stmt = db()->prepare('SELECT weergaven FROM bezoek_vandaag WHERE datum = ? AND kenmerk = ?');
        $stmt->execute([$vandaag, $kenmerk]);
        if ((int) $stmt->fetchColumn() > BEZOEK_MAX_PER_DAG) {
            return;
        }
    }

    $tellen = [['weergaven', ''], ['pagina', $pad], ['uur', $nu->format('H')]];
    if ($isNieuw) {
        array_push($tellen, ['bezoekers', ''], ['bron', bezoek_bron($verwijzer)], ['apparaat', bezoek_apparaat($agent)]);
    }
    $plus = db()->prepare('INSERT INTO bezoek_dagen (datum, soort, sleutel, aantal) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE aantal = aantal + 1');
    foreach ($tellen as [$soort, $sleutel]) {
        $plus->execute([$vandaag, $soort, $sleutel]);
    }
}

/* ---------- Aflezen in het beheer ---------- */

function bezoek_totaal(string $soort, string $van, string $tot): int
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(aantal), 0) FROM bezoek_dagen WHERE soort = ? AND datum BETWEEN ? AND ?');
    $stmt->execute([$soort, $van, $tot]);
    return (int) $stmt->fetchColumn();
}

/** @return array<string|int, int> sleutel => aantal, meeste eerst */
function bezoek_lijst(string $soort, string $van, string $tot): array
{
    $stmt = db()->prepare('SELECT sleutel, SUM(aantal) AS n FROM bezoek_dagen WHERE soort = ? AND datum BETWEEN ? AND ? GROUP BY sleutel ORDER BY n DESC, sleutel');
    $stmt->execute([$soort, $van, $tot]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
}

/** @return array<string|int, int> pad => bezoekers in de afgelopen minuten */
function bezoek_nu(): array
{
    $stmt = db()->prepare('SELECT pad, COUNT(*) AS n FROM bezoek_vandaag WHERE laatst >= ? GROUP BY pad ORDER BY n DESC, pad');
    $stmt->execute([date('Y-m-d H:i:s', time() - BEZOEK_NU_MINUTEN * 60)]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
}

function bezoek_paginanaam(string $pad): string
{
    static $namen = null;
    if ($namen === null) {
        $namen = ['' => 'Voorpagina', 'planning' => 'Planning', 'planning/archief' => 'Eerdere activiteiten', 'fotos' => "Foto's",
            'nieuws' => 'Nieuws', 'sponsors' => 'Sponsors', 'over-ons' => 'Over ons', 'onderhoud' => 'Onderhoudspagina', '404' => 'Niet-bestaande pagina'];
        foreach (db()->query('SELECT id, titel FROM news') as $r) $namen['nieuws/' . $r['id']] = 'Nieuws: ' . $r['titel'];
        foreach (db()->query('SELECT id, titel FROM albums') as $r) $namen['fotos/' . $r['id']] = 'Album: ' . $r['titel'];
    }
    return $namen[$pad] ?? (str_starts_with($pad, 'nieuws/') ? 'Verwijderd nieuwsbericht' : (str_starts_with($pad, 'fotos/') ? 'Verwijderd album' : $pad));
}
