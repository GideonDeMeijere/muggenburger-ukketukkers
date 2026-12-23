<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
require_login();

// sleutel => [label, type, uitleg]
$groups = [
    'Carnaval en aftelklok' => [
        'editie' => ['Editie (nummer)', 'number', 'Bijvoorbeeld 90 voor de 90e editie.'],
        'carnaval_start' => ['Start van carnaval', 'datetime-local', 'De aftelklok op de voorpagina telt hiernaar af.'],
        'carnaval_eind' => ['Laatste dag van carnaval', 'date', 'Tot en met deze dag staat er "Het is carnaval!" op de voorpagina.'],
    ],
    'Voorpagina' => [
        'hero_tekst' => ['Welkomsttekst', 'textarea', ''],
        'koning_titel' => ['Naam van de koning of koningin', 'text', 'Bijvoorbeeld "Koningin Desi de Eerste".'],
        'koning_tekst' => ['Tekst over de koning of koningin', 'textarea', ''],
        'hofhouding' => ['Hofhouding', 'text', 'Bijvoorbeeld "Hofdame Kiki". Laat leeg om niets te tonen.'],
    ],
    'Over ons' => [
        'over_intro' => ['Inleiding', 'textarea', ''],
        'over_geschiedenis' => ['Geschiedenis', 'textarea', 'Laat een witregel tussen alinea\'s.'],
        'over_voor_wie' => ['Carnaval voor iedereen', 'textarea', ''],
        'over_samen' => ['Samen met de buren', 'textarea', ''],
        'over_kort_titel' => ['Kop van het blok "In het kort"', 'text', ''],
        'over_kort' => ['Regels in het blok "In het kort"', 'textarea', 'Eén gegeven per regel, als "Thuisbasis: De Gevel". {editie}, {jaar} en {koning} worden automatisch ingevuld. Laat leeg om het blok te verbergen.'],
    ],
    'Planning' => [
        'planning_notitie' => ['Tekst boven het programma', 'textarea', 'Bijvoorbeeld "Onder voorbehoud". Laat leeg om niets te tonen.'],
    ],
    'Onderhoudspagina' => [
        'onderhoud_tekst' => ['Tekst op de onderhoudspagina', 'textarea', 'Aan- en uitzetten doe je op het Overzicht.'],
    ],
    'Contact en social media' => [
        'adres' => ['Adres (onderaan elke pagina)', 'textarea', ''],
        'email' => ['E-mailadres', 'email', 'Laat leeg om geen e-mailadres te tonen.'],
        'facebook' => ['Facebookpagina (link)', 'url', ''],
        'instagram' => ['Instagram (link)', 'url', 'Bijvoorbeeld https://www.instagram.com/jullieaccount/. Verschijnt onderaan elke pagina en op de onderhoudspagina.'],
    ],
];

$errors = [];
if (is_post()) {
    csrf_check();
    $values = [];
    foreach ($groups as $fields) {
        foreach ($fields as $key => [$label, $type]) {
            $value = trim(str_replace("\r\n", "\n", (string) ($_POST[$key] ?? '')));
            if ($type === 'url' && $value !== '' && !preg_match('~^https://~i', $value)) {
                $errors[] = "$label moet een link zijn die begint met https://";
            }
            if ($type === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "$label is geen geldig e-mailadres.";
            }
            $vorm = ['datetime-local' => '/^\d{4}-\d\d-\d\dT\d\d:\d\d/', 'date' => '/^\d{4}-\d\d-\d\d$/'][$type] ?? null;
            if ($vorm && $value !== '' && (!preg_match($vorm, $value) || strtotime($value) === false)) {
                $errors[] = "$label is geen geldige datum.";
            }
            $values[$key] = $value;
        }
    }
    if (!$errors) {
        foreach ($values as $key => $value) {
            save_setting($key, $value);
        }
        flash('De teksten zijn opgeslagen.');
        redirect('teksten.php');
    }
}

admin_header('Teksten', 'teksten');
foreach ($errors as $error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endforeach; ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <?php foreach ($groups as $title => $fields): ?>
        <fieldset class="panel" id="<?= e(strtolower(strtok($title, ' '))) ?>">
            <legend><?= e($title) ?></legend>
            <?php foreach ($fields as $key => [$label, $type, $help]):
                $value = is_post() ? (string) ($_POST[$key] ?? '') : setting($key, $key === 'onderhoud_tekst' ? ONDERHOUD_STANDAARD_TEKST : (STANDAARD_TEKSTEN[$key] ?? '')); ?>
                <label><?= e($label) ?>
                    <?php if ($type === 'textarea'): ?>
                        <textarea name="<?= e($key) ?>" rows="<?= max(3, min(10, substr_count($value, "\n") + 3 + (int) (mb_strlen($value) / 90))) ?>"><?= e($value) ?></textarea>
                    <?php else: ?>
                        <input type="<?= e($type) ?>" name="<?= e($key) ?>" value="<?= e($value) ?>">
                    <?php endif; ?>
                    <?php if ($help): ?><span class="help"><?= e($help) ?></span><?php endif; ?>
                </label>
            <?php endforeach; ?>
        </fieldset>
    <?php endforeach; ?>
    <div class="sticky-save"><button class="btn">Teksten opslaan</button></div>
</form>
<?php admin_footer();
