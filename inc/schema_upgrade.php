<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/bezoek.php';

/**
 * Brengt een bestaande database bij met nieuwe tabellen, zodat de site na een
 * update niet opnieuw geïnstalleerd hoeft te worden. Draait één keer per versie.
 */
const SCHEMA_VERSIE = 6;

function upgrade_schema(): void
{
    static $klaar = false;
    if ($klaar) {
        return;
    }
    $klaar = true;
    if ((int) setting('schema_versie', '1') >= SCHEMA_VERSIE) {
        return;
    }

    db()->exec("CREATE TABLE IF NOT EXISTS news (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        titel VARCHAR(150) NOT NULL,
        datum DATE NOT NULL,
        inleiding VARCHAR(300) NOT NULL DEFAULT '',
        tekst TEXT NULL,
        foto VARCHAR(120) NULL,
        thumb VARCHAR(140) NULL,
        video_url VARCHAR(500) NOT NULL DEFAULT '',
        gepubliceerd TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX (gepubliceerd, datum)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    db()->exec("CREATE TABLE IF NOT EXISTS sponsors (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        naam VARCHAR(150) NOT NULL,
        website VARCHAR(255) NOT NULL DEFAULT '',
        logo VARCHAR(140) NOT NULL,
        volgorde SMALLINT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Versie 3: video bij een nieuwsbericht (ook voor databases die versie 2 al hadden)
    if (!db()->query("SHOW COLUMNS FROM news LIKE 'video_url'")->fetch()) {
        db()->exec("ALTER TABLE news ADD COLUMN video_url VARCHAR(500) NOT NULL DEFAULT '' AFTER thumb");
    }

    db()->prepare("INSERT IGNORE INTO settings (sleutel, waarde) VALUES ('sponsors_tekst', ?)")
        ->execute(['Zonder sponsors geen carnaval in Muggenburg. Deze bedrijven en ondernemers steunen de Muggenburger Ukketukkers. Klik op een logo om naar hun website te gaan.']);
    // Versie 4: het algemene e-mailadres van de vereniging (alleen als er nog niets staat)
    if (trim((string) setting('email', '')) === '') {
        save_setting('email', 'info@cvmuggenburgerukketukkers.nl');
    }
    // Versie 5: inlogpogingen ook per account tellen (rem tegen raden vanaf veel IP-adressen)
    if (!db()->query("SHOW COLUMNS FROM login_attempts LIKE 'email'")->fetch()) {
        db()->exec("ALTER TABLE login_attempts ADD COLUMN email VARCHAR(190) NULL AFTER ip");
        db()->exec("ALTER TABLE login_attempts ADD INDEX (email, created_at)");
    }
    // Versie 6: bezoekers tellen
    foreach (bezoek_tabellen() as $sql) {
        db()->exec($sql);
    }
    save_setting('schema_versie', (string) SCHEMA_VERSIE);
}
