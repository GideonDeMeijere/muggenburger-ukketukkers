# Website C.V. Muggenburger Ukketukkers

De website van de oudste carnavalsvereniging boven het IJ: voorpagina met aftelklok, Over ons, Planning en Foto's, met een beheeromgeving om de planning, foto's en teksten aan te passen.

Gemaakt in gewone **PHP 8 + MySQL**, zonder framework en zonder build-stap. Werkt op vrijwel elke webhosting (Apache), zoals TransIP, Hostinger, Vimexx of Strato.

## Installeren op de hosting

1. **Koppel de git-repository** aan de hosting, zodat de bestanden in de webmap (`public_html`, `www` of `httpdocs`) komen te staan.
2. **Maak een MySQL-database aan** in het controlepaneel van de hosting. Noteer de databasenaam, de gebruiker en het wachtwoord.
3. **Ga naar je website** (bijvoorbeeld `https://www.ukketukkers.nl`). Je wordt vanzelf naar de installatie gestuurd:
   - vul de installatiecode in. Die staat op de server in `installatiecode.php`, naast `index.php`. Zo kan alleen iemand met toegang tot de bestanden de site installeren. Het bestand verdwijnt vanzelf als de installatie klaar is.
   - vul de databasegegevens in. Daarmee wordt `config.local.php` aangemaakt. Lukt dat niet, dan laat de installatie zien wat je zelf in dat bestand moet zetten.
   - maak het eerste beheerdersaccount aan.
4. **Verwijder daarna de map `install`** van de server. Hij doet na de installatie niets meer, maar weg is veiliger.
5. Zorg dat de map `uploads` (en `uploads/thumbs`) **schrijfbaar** is voor de webserver. Bij de meeste hostingpartijen is dat al zo.
6. Zet **HTTPS** aan bij je hostingpartij (meestal gratis via Let's Encrypt).

`config.local.php` en de geüploade foto's staan bewust **niet** in git. Maak er dus zelf back-ups van, samen met de database.

## Beheer

Ga naar `/admin/` of klik op "Beheer" onderaan de site.

| Onderdeel | Wat kun je doen |
|---|---|
| **Planning** | Activiteiten toevoegen, bewerken, kopiëren en verwijderen. Met "Uitlichten" wordt een activiteit een gele hoogtepunt-kaart. Voorbije activiteiten verdwijnen automatisch naar het archief. |
| **Foto's** | Albums per jaar aanmaken, meerdere foto's tegelijk uploaden (slepen mag ook), bijschriften en de albumfoto kiezen. Foto's worden automatisch verkleind tot maximaal 1920 px. |
| **Teksten** | De teksten van de voorpagina en Over ons, de naam van de prins of koningin, de startdatum voor de aftelklok, het adres en de links naar social media. |
| **Bezoekers** | Hoeveel mensen de website bekijken: nu, vandaag en over langere tijd, met de populairste pagina's en waar ze vandaan komen. Zonder cookies en zonder IP-adressen te bewaren. |
| **Beheerders** | Accounts voor andere leden toevoegen of verwijderen, en je eigen wachtwoord wijzigen. |

> Het programma van carnaval 2027 (5 t/m 9 februari) is ingevuld op basis van het vaste programma van eerdere jaren. **Controleer de tijden en locaties** voordat je de site deelt.

## Lokaal testen

```bash
php -S localhost:8080 inc/router.php
```

Je hebt daarvoor een lokale MySQL- of MariaDB-database nodig. Open daarna http://localhost:8080 en volg de installatie.

De automatische controles draaien in een kopie van de site en een aparte, lege database (de naam moet eindigen op `_test`, alles erin wordt gewist):

```bash
TEST_DB=ukk_test TEST_DB_USER=ukk TEST_DB_PASS=geheim php tests/controles.php
```

## Structuur

```
index.php, over-ons.php, planning.php, fotos.php   publieke pagina's
admin/                beheeromgeving (inloggen verplicht)
inc/                  gedeelde code (database, login, opmaak, foto-verwerking)
assets/               CSS, JavaScript, lettertypes en afbeeldingen
uploads/              geüploade foto's (niet in git)
install/              installatie en databaseschema
```

## Beveiliging

- Wachtwoorden worden gehasht opgeslagen (`password_hash`).
- Alle formulieren hebben CSRF-bescherming en alle databasequery's gebruiken prepared statements.
- Automatische controles van deze regels staan in `tests/` (zie "Lokaal testen").
- Na een wachtwoordwijziging worden andere apparaten uitgelogd. Technische foutmeldingen komen alleen in het logboek van de server.
- Na 6 mislukte inlogpogingen binnen 15 minuten wordt inloggen vanaf dat IP-adres tijdelijk geblokkeerd.
- Uploads worden gecontroleerd op echte JPG/PNG/WebP-inhoud en opnieuw opgeslagen als JPG met een willekeurige naam. In `uploads/` kunnen geen scripts draaien.

## Lettertypes

Bagel Fat One en Figtree staan op de eigen server (geen Google Fonts, dus geen gegevens naar Google). Beide vallen onder de SIL Open Font License.

## Nog aan te vullen

- Logo van de vereniging. De mascotte (een mug met narrenkap) is een tijdelijk ontwerp in `inc/layout.php`.
- Een e-mailadres en eventueel Instagram (via Beheer > Teksten).
- Het juiste oprichtingsjaar en de geschiedenis (via Beheer > Teksten).
