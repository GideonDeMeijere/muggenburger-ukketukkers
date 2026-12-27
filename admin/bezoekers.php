<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';
require_once __DIR__ . '/../inc/bezoek.php';
require_login();

$periodes = ['7' => '7 dagen', '30' => '30 dagen', '90' => '13 weken', '365' => '12 maanden'];
$keuze = is_string($_GET['periode'] ?? null) && isset($periodes[$_GET['periode']]) ? $_GET['periode'] : '30';

$vandaag = new DateTimeImmutable('today');
$getal = fn(int $n): string => number_format($n, 0, ',', '.');
$dag = fn(DateTimeImmutable $d): string => nl_date($d->format('Y-m-d'), 'short');

// Blokken voor de grafiek: [van, tot, kort label, volledig label]
$blokken = [];
if ($keuze === '365') {
    for ($i = 11; $i >= 0; $i--) {
        $van = $vandaag->modify('first day of this month')->modify("-$i months");
        $blokken[] = [$van, min($van->modify('last day of this month'), $vandaag), nl_month_short($van->format('Y-m-d')),
            explode(' ', $dag($van))[1] . ' ' . $van->format('Y')];
    }
} elseif ($keuze === '90') {
    for ($i = 12; $i >= 0; $i--) {
        $tot = $vandaag->modify('-' . ($i * 7) . ' days');
        $van = $tot->modify('-6 days');
        $blokken[] = [$van, $tot, $van->format('j') . ' ' . nl_month_short($van->format('Y-m-d')), $dag($van) . ' t/m ' . $dag($tot)];
    }
} else {
    for ($i = (int) $keuze - 1; $i >= 0; $i--) {
        $d = $vandaag->modify("-$i days");
        $blokken[] = [$d, $d, $d->format('j') . ' ' . nl_month_short($d->format('Y-m-d')), nl_date($d->format('Y-m-d'), 'day') . ' ' . $dag($d)];
    }
}
$van = $blokken[0][0]->format('Y-m-d');
$tot = $vandaag->format('Y-m-d');

$perDag = ['bezoekers' => [], 'weergaven' => []];
$stmt = db()->prepare("SELECT datum, soort, aantal FROM bezoek_dagen WHERE soort IN ('bezoekers', 'weergaven') AND datum BETWEEN ? AND ?");
$stmt->execute([$van, $tot]);
foreach ($stmt as $r) {
    $perDag[$r['soort']][$r['datum']] = (int) $r['aantal'];
}
$staven = [];
foreach ($blokken as [$bVan, $bTot, $kort, $lang]) {
    $staaf = ['kort' => $kort, 'lang' => $lang, 'bezoekers' => 0, 'weergaven' => 0];
    for ($d = $bVan; $d <= $bTot; $d = $d->modify('+1 day')) {
        foreach (['bezoekers', 'weergaven'] as $s) {
            $staaf[$s] += $perDag[$s][$d->format('Y-m-d')] ?? 0;
        }
    }
    $staven[] = $staaf;
}
$bezoekers = array_sum(array_column($staven, 'bezoekers'));
$weergaven = array_sum(array_column($staven, 'weergaven'));

/** Een ronde bovenkant voor de schaal: 4, 10, 20, 40, 60, 80, 100, 200, 400, ... */
$rondeSchaal = function (int $hoogste): int {
    if ($hoogste <= 4) return 4;
    for ($tien = 10; ; $tien *= 10) {
        foreach ([1, 2, 4, 6, 8] as $f) {
            if ($f * $tien >= $hoogste) return $f * $tien;
        }
    }
};
$schaal = $rondeSchaal(max(array_column($staven, 'bezoekers')));

// Vergelijken kan pas als de hele vorige periode is gemeten
$eerste = (string) db()->query('SELECT MIN(datum) FROM bezoek_dagen')->fetchColumn();
$aantalDagen = (int) $blokken[0][0]->diff($vandaag)->days + 1;
$vorigVan = $blokken[0][0]->modify("-$aantalDagen days")->format('Y-m-d');
$vorigTot = $blokken[0][0]->modify('-1 day')->format('Y-m-d');
$vergelijk = function (int $nu, string $soort) use ($eerste, $vorigVan, $vorigTot): string {
    $toen = $eerste !== '' && $eerste <= $vorigVan ? bezoek_totaal($soort, $vorigVan, $vorigTot) : 0;
    if ($toen === 0) return '';
    $verschil = (int) round(($nu - $toen) / $toen * 100);
    return $verschil === 0 ? 'Evenveel als de periode ervoor' : abs($verschil) . '% ' . ($verschil > 0 ? 'meer' : 'minder') . ' dan de periode ervoor';
};

$nu = bezoek_nu();
$paginas = bezoek_lijst('pagina', $van, $tot);
$bronnen = bezoek_lijst('bron', $van, $tot);
$apparaten = bezoek_lijst('apparaat', $van, $tot);
$uren = bezoek_lijst('uur', $van, $tot);

/** Een ranglijst met liggende balkjes. */
$ranglijst = function (array $lijst, int $max, ?callable $naam = null, bool $procent = false) use ($getal): void {
    if (!$lijst) {
        echo '<p class="muted">Nog niets gemeten in deze periode.</p>';
        return;
    }
    $totaal = array_sum($lijst);
    $top = max($lijst);
    echo '<ol class="rang">';
    foreach (array_slice($lijst, 0, $max, true) as $sleutel => $n) {
        $label = $naam ? $naam((string) $sleutel) : (string) $sleutel;
        echo '<li><span class="rang-naam">' . e($label) . '</span><span class="rang-aantal">' . $getal($n)
            . ($procent ? ' <span class="muted">(' . round($n / $totaal * 100) . '%)</span>' : '') . '</span>'
            . '<span class="rang-balk" aria-hidden="true"><span style="width:' . round($n / $top * 100, 1) . '%"></span></span></li>';
    }
    echo '</ol>';
    if (count($lijst) > $max) {
        echo '<p class="muted">En nog ' . $getal(array_sum(array_slice($lijst, $max))) . ' bij de overige.</p>';
    }
};

/** Een staafgrafiek; bij aanwijzen of met Tab verschijnt het precieze aantal. */
$grafiek = function (array $punten, int $schaal, int $labelStap, string $omschrijving, bool $vanLinks = false) use ($getal): void {
    echo '<div class="grafiek' . ($labelStap > 4 ? ' is-druk' : '') . '" role="group" aria-label="' . e($omschrijving) . '">'
        . '<div class="grafiek-as" aria-hidden="true"><span>' . $getal($schaal) . '</span><span>' . $getal(intdiv($schaal, 2)) . '</span><span>0</span></div>'
        . '<ol class="grafiek-staven">';
    $aantal = count($punten);
    foreach ($punten as $i => $p) {
        $kant = $i < $aantal / 4 ? ' tip-links' : ($i >= $aantal * 3 / 4 ? ' tip-rechts' : '');
        echo '<li class="staaf' . $kant . '" tabindex="0" aria-label="' . e($p['lang'] . ': ' . $p['uitleg']) . '">'
            . '<span class="staaf-vul" style="height:' . round($p['n'] / $schaal * 100, 2) . '%"></span>'
            . '<span class="staaf-tip" aria-hidden="true"><strong>' . e($p['uitleg']) . '</strong>' . e($p['lang']) . '</span>'
            . (($vanLinks ? $i : $aantal - 1 - $i) % $labelStap === 0 ? '<span class="staaf-label" aria-hidden="true">' . e($p['kort']) . '</span>' : '') . '</li>';
    }
    echo '</ol></div>';
};
$meervoud = fn(int $n, string $een, string $meer): string => $getal($n) . ' ' . ($n === 1 ? $een : $meer);

admin_header('Bezoekers', 'bezoekers');
?>
<section class="panel nu-paneel" data-ververs="nu">
    <p class="nu-getal"><?= array_sum($nu) ?></p>
    <div>
        <h2><?= array_sum($nu) === 1 ? 'bezoeker nu op de website' : 'bezoekers nu op de website' ?></h2>
        <p class="muted"><?= $nu ? e(implode(', ', array_map(fn($pad, $n) => bezoek_paginanaam((string) $pad) . ' (' . $n . ')', array_keys($nu), $nu))) : 'In de afgelopen ' . BEZOEK_NU_MINUTEN . ' minuten heeft niemand een pagina geopend.' ?></p>
    </div>
    <dl class="nu-vandaag">
        <div><dt>Bezoekers vandaag</dt><dd><?= $getal(bezoek_totaal('bezoekers', $tot, $tot)) ?></dd></div>
        <div><dt>Bekeken pagina's vandaag</dt><dd><?= $getal(bezoek_totaal('weergaven', $tot, $tot)) ?></dd></div>
    </dl>
</section>

<nav class="periodes" aria-label="Periode">
    <?php foreach ($periodes as $k => $label): ?>
        <a href="<?= e(url('admin/bezoekers.php?periode=' . $k)) ?>"<?= (string) $k === $keuze ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<section class="panel">
    <div class="panel-head">
        <h2>Bezoekers per <?= ['7' => 'dag', '30' => 'dag', '90' => 'week', '365' => 'maand'][$keuze] ?></h2>
        <?php if ($eerste !== '' && $eerste > $van): ?><span class="muted">Gemeten sinds <?= e(nl_date($eerste, 'short')) ?></span><?php endif; ?>
    </div>
    <dl class="kerncijfers">
        <div><dt>Bezoekers</dt><dd><?= $getal($bezoekers) ?></dd><dd class="muted"><?= e($vergelijk($bezoekers, 'bezoekers')) ?></dd></div>
        <div><dt>Bekeken pagina's</dt><dd><?= $getal($weergaven) ?></dd><dd class="muted"><?= e($vergelijk($weergaven, 'weergaven')) ?></dd></div>
        <div><dt>Pagina's per bezoeker</dt><dd><?= $bezoekers ? number_format($weergaven / $bezoekers, 1, ',', '.') : '–' ?></dd></div>
    </dl>
    <?php $grafiek(array_map(fn($s) => ['n' => $s['bezoekers'], 'kort' => $s['kort'], 'lang' => $s['lang'],
        'uitleg' => $meervoud($s['bezoekers'], 'bezoeker', 'bezoekers')], $staven), $schaal, ['7' => 1, '30' => 7, '90' => 4, '365' => 1][$keuze], 'Bezoekers in de tijd'); ?>
    <details class="cijfers">
        <summary>Bekijk als tabel</summary>
        <table>
            <thead><tr><th scope="col">Periode</th><th scope="col">Bezoekers</th><th scope="col">Pagina's</th></tr></thead>
            <tbody>
                <?php foreach (array_reverse($staven) as $s): ?>
                    <tr><th scope="row"><?= e(ucfirst($s['lang'])) ?></th><td><?= $getal($s['bezoekers']) ?></td><td><?= $getal($s['weergaven']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </details>
</section>

<div class="split split-gelijk">
    <section class="panel">
        <h2>Meest bekeken pagina's</h2>
        <?php $ranglijst($paginas, 10, 'bezoek_paginanaam'); ?>
    </section>
    <div>
        <section class="panel">
            <h2>Hoe vinden ze ons?</h2>
            <?php $ranglijst($bronnen, 8); ?>
        </section>
        <section class="panel">
            <h2>Waarop kijken ze?</h2>
            <?php $ranglijst($apparaten, 3, null, true); ?>
        </section>
    </div>
</div>

<?php if ($uren): ?>
<section class="panel">
    <h2>Hoe laat kijken ze?</h2>
    <?php
    $urenSchaal = $rondeSchaal(max($uren));
    $punten = [];
    for ($u = 0; $u < 24; $u++) {
        $n = $uren[sprintf('%02d', $u)] ?? 0;
        $punten[] = ['n' => $n, 'kort' => $u . ' uur', 'lang' => "tussen $u en " . ($u + 1) . ' uur', 'uitleg' => $meervoud($n, 'bekeken pagina', "bekeken pagina's")];
    }
    $grafiek($punten, $urenSchaal, 6, "Bekeken pagina's per uur van de dag", true);
    ?>
</section>
<?php endif; ?>

<section class="panel">
    <h2>Zo tellen we</h2>
    <ul class="help-list">
        <li>Een bezoeker telt één keer per dag. Wie op drie dagen komt, telt over die dagen drie keer.</li>
        <li>Ingelogde beheerders en bekende zoekmachinerobots tellen niet mee.</li>
        <li>We gebruiken geen cookies en bewaren geen IP-adressen. Wat overblijft zijn alleen aantallen.</li>
        <li>Wie een strenge adblocker gebruikt, telt soms niet mee. Zie de cijfers dus als een goede schatting.</li>
    </ul>
</section>
<?php admin_footer();
