-- Database voor de website van C.V. Muggenburger Ukketukkers
-- Wordt uitgevoerd door install/install.php

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    naam VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(190) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, created_at),
    INDEX (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    datum DATE NOT NULL,
    start_tijd TIME NULL,
    eind_tijd TIME NULL,
    titel VARCHAR(150) NOT NULL,
    locatie VARCHAR(150) NOT NULL DEFAULT '',
    omschrijving TEXT NULL,
    uitgelicht TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (datum, start_tijd)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS albums (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titel VARCHAR(150) NOT NULL,
    jaar SMALLINT UNSIGNED NOT NULL,
    omschrijving TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    album_id INT UNSIGNED NOT NULL,
    bestand VARCHAR(120) NOT NULL,
    thumb VARCHAR(140) NOT NULL,
    breedte SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    hoogte SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    bijschrift VARCHAR(255) NOT NULL DEFAULT '',
    is_cover TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    sleutel VARCHAR(64) PRIMARY KEY,
    waarde TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sponsors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    naam VARCHAR(150) NOT NULL,
    website VARCHAR(255) NOT NULL DEFAULT '',
    logo VARCHAR(140) NOT NULL,
    volgorde SMALLINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bezoekers tellen: alleen aantallen, zie inc/bezoek.php
CREATE TABLE IF NOT EXISTS bezoek_dagen (
    datum DATE NOT NULL,
    soort VARCHAR(12) NOT NULL,
    sleutel VARCHAR(100) NOT NULL DEFAULT '',
    aantal INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (datum, soort, sleutel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bezoek_vandaag (
    datum DATE NOT NULL,
    kenmerk CHAR(64) NOT NULL,
    pad VARCHAR(100) NOT NULL DEFAULT '',
    weergaven SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    laatst DATETIME NOT NULL,
    PRIMARY KEY (datum, kenmerk),
    INDEX (laatst)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Voorbeeldprogramma carnaval 2027 (gebaseerd op het vaste programma; controleer de tijden)
-- Alleen bij een nieuwe installatie: zijn er al instellingen, dan is een lege planning een keuze van de beheerder.
-- Dit blok moet daarom boven de startteksten blijven staan.
INSERT INTO events (datum, start_tijd, eind_tijd, titel, locatie, omschrijving, uitgelicht)
SELECT * FROM (
    SELECT '2027-02-05' AS d, '10:00:00' AS s, NULL AS e, 'Bezoek aan de Aloysiusschool' AS t, 'Aloysiusschool' AS l, 'De koningin en haar gevolg brengen carnaval naar de klas.' AS o, 0 AS u UNION ALL
    SELECT '2027-02-05', '11:11:00', NULL, 'Etalagewedstrijd en sleuteloverdracht', 'Gemeentehuis Schagen', 'We maken de winnaar van de etalagewedstrijd bekend. Daarna krijgt de koningin de sleutel van de stad en is Schagen officieel Muggenburg.', 1 UNION ALL
    SELECT '2027-02-05', '14:00:00', NULL, 'Bezoek aan Magnushof', 'Magnushof', 'Een feestelijke middag met de bewoners van Magnushof.', 0 UNION ALL
    SELECT '2027-02-05', '19:30:00', NULL, 'SASV Narrenbal', 'De Gevel, Markt 3', 'Feestavond voor mensen met een beperking, met live muziek.', 1 UNION ALL
    SELECT '2027-02-06', '14:00:00', '17:00:00', 'Kindermiddag met playbackfinale', 'De Gevel, Markt 3', 'Hossen, playbacken en feesten voor alle jonge narren.', 1 UNION ALL
    SELECT '2027-02-06', '21:00:00', NULL, 'Feestavond op de Bierkade', 'Bierkade', 'Carnavalsavond met een live band.', 0 UNION ALL
    SELECT '2027-02-07', '13:00:00', NULL, 'Optochten in Warmenhuizen en Waarland', 'Warmenhuizen en Waarland', 'We lopen mee met onze buren van de Bessenpappers en de Kluivers.', 0 UNION ALL
    SELECT '2027-02-08', '10:00:00', NULL, 'Bezoek aan basisschool De Rank', 'De Rank', NULL, 0 UNION ALL
    SELECT '2027-02-08', '14:00:00', NULL, 'Bezoek aan De Bron', 'De Bron', 'Ons traditionele bezoek aan De Bron.', 0 UNION ALL
    SELECT '2027-02-09', '19:30:00', NULL, 'Verlichte optocht', 'Start op de Markt', 'Alle carnavalsverenigingen uit de gemeente Schagen trekken in het donker met verlichte wagens door het centrum.', 1 UNION ALL
    SELECT '2027-02-09', '21:00:00', NULL, 'Dikke Dinsdag', 'De Gevel, Markt 3', 'Het slotfeest van carnaval.', 0
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM events)
  AND NOT EXISTS (SELECT 1 FROM settings);

-- Startteksten (allemaal aan te passen via Beheer > Teksten)
INSERT IGNORE INTO settings (sleutel, waarde) VALUES
('editie', '90'),
('carnaval_start', '2027-02-05T11:11'),
('carnaval_eind', '2027-02-09'),
('hero_tekst', 'Elk jaar rond carnaval wordt Schagen even Muggenburg. Dan hossen we met jong en oud, trekken we langs scholen en zorgcentra en sluiten we af met de verlichte optocht door het centrum.'),
('koning_titel', 'Koningin Desi de Eerste'),
('koning_tekst', 'In 2026 kreeg Muggenburg zijn tweede regerende koningin. Ellen was de eerste. Samen met hofdame Kiki leidt Desi de Eerste het feest.'),
('hofhouding', 'Hofdame Kiki'),
('over_intro', 'De Muggenburger Ukketukkers zijn de oudste carnavalsvereniging boven het IJ. Al bijna negentig jaar zorgen wij ervoor dat Schagen tijdens carnaval verandert in Muggenburg.'),
('over_geschiedenis', 'Wat in de jaren dertig begon met een groepje feestvierders, is uitgegroeid tot een vaste traditie in de Noordkop. Elk jaar opent de prins of koningin het feest met de sleuteloverdracht op het gemeentehuis. Vanaf dat moment is Muggenburg vijf dagen lang van de narren.\n\nIn 2026 vierden we de 89e editie, met koningin Desi aan het hoofd. In 2027 staat de 90e editie op het programma: een jubileum dat we niet ongemerkt voorbij laten gaan.'),
('over_voor_wie', 'Bij ons doet iedereen mee. Daarom gaan we op bezoek bij basisscholen, bij de bewoners van Magnushof en bij De Bron. Met het SASV Narrenbal in De Gevel organiseren we een feestavond speciaal voor mensen met een beperking. En op de kindermiddag strijden de jongste narren om de playbackprijs.'),
('over_samen', 'We vieren carnaval samen met de andere verenigingen in de gemeente Schagen: die van Warmenhuizen, Waarland, Sint Maarten en Burgerbrug. Op zondag trekken we naar de optochten van de Bessenpappers in Warmenhuizen en de Kluivers in Waarland. Op dinsdagavond lopen alle verenigingen mee in de verlichte optocht door het centrum van Schagen.'),
('planning_notitie', 'Het programma is onder voorbehoud. Tijden kunnen nog veranderen, dus kijk vlak voor carnaval nog even op deze pagina.'),
('adres', 'De Gevel\nMarkt 3\n1741 BS Schagen'),
('email', 'info@cvmuggenburgerukketukkers.nl'),
('facebook', 'https://www.facebook.com/cvmuggenburgerukketukkers/'),
('instagram', ''),
('onderhoud', '1'),
('schema_versie', '7'),
('sponsors_tekst', 'Zonder sponsors geen carnaval in Muggenburg. Deze bedrijven en ondernemers steunen de Muggenburger Ukketukkers. Klik op een logo om naar hun website te gaan.'),
('onderhoud_tekst', 'De website van de Muggenburger Ukketukkers krijgt een opknapbeurt. We bouwen de wagen nog even af, kom snel terug!');
