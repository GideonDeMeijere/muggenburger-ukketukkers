<?php
declare(strict_types=1);

/**
 * Tekening van de hoofdwagen: een SRV-wagen omgebouwd tot rijdende kroeg
 * (rood/geel, ledstrips, hanglampen, feestgangers) met de mug voorop het dak.
 * Op het dak staat een bord met het aantal jaren (de editie uit Beheer > Teksten).
 *
 * Met $bouwen = true (onderhoudspagina) krijgt elk onderdeel een bouwstap (data-stap 0-14,
 * de mug is stap 15). Bezoekers timmeren de wagen dan zelf in elkaar (zie main.js).
 * Zonder JavaScript is de wagen gewoon compleet.
 */
function stoet_svg(string $jaren = '', bool $bouwen = false): string
{
    $label = $jaren !== '' ? ', met een bord: ' . e($jaren) . ' jaar' : '';
    $w = '';
    // In bouwmodus hoort elk onderdeel bij een bouwstap; bezoekers timmeren de stappen erbij.
    $b = function (int $stap, string $inhoud) use ($bouwen): string {
        return $bouwen ? '<g class="b" data-stap="' . $stap . '">' . $inhoud . '</g>' : $inhoud;
    };

    // Onderstel en wielen
    $w .= $b(0, '<rect x="125" y="296" width="590" height="22" fill="#3B0A0D"/>');
    foreach ([240, 640] as $i => $cx) {
        $w .= $b(0, '<g class="wiel"><circle cx="' . $cx . '" cy="322" r="30" fill="#3B0A0D"/>'
            . '<circle cx="' . $cx . '" cy="322" r="15" fill="#FFD21F"/>'
            . '<path d="M' . ($cx - 15) . ' 322H' . ($cx + 15) . 'M' . $cx . ' 307V337" stroke="#3B0A0D" stroke-width="3"/>'
            . '<circle cx="' . $cx . '" cy="322" r="4.8" fill="#3B0A0D"/></g>');
    }

    // Binnenkant van het open bovendek (warm kroeglicht)
    $w .= $b(3, '<rect x="140" y="110" width="460" height="90" fill="#5A1418"/><rect x="140" y="170" width="460" height="30" fill="#7A1C20"/>');
    // Achterbar met flessen
    $w .= $b(6, '<rect x="155" y="150" width="88" height="8" fill="#3B0A0D"/>');
    foreach (['#FFD21F', '#2ED47A', '#fff', '#FF8A00', '#3FA9F5', '#FFD21F'] as $i => $kleur) {
        $x = 164 + $i * 14;
        $w .= $b(6, '<rect x="' . ($x - 4) . '" y="132" width="8" height="18" rx="2" fill="' . $kleur . '"/>'
            . '<rect x="' . ($x - 2) . '" y="126" width="4" height="8" fill="' . $kleur . '"/>');
    }
    // Hanglampen met lichtkegel
    foreach ([300, 405, 530] as $i => $x) {
        $w .= $b(7, '<path d="M' . $x . ' 112V128" stroke="#3B0A0D" stroke-width="3"/>'
            . '<path d="M' . ($x - 14) . ' 146L' . ($x - 8) . ' 128H' . ($x + 8) . 'L' . ($x + 14) . ' 146Z" fill="#fff"/>'
            . '<path d="M' . ($x - 14) . ' 146L' . ($x - 34) . ' 198H' . ($x + 34) . 'L' . ($x + 14) . ' 146Z" fill="#FFD21F" opacity=".18"/>'
            . '<circle cx="' . $x . '" cy="148" r="5" fill="#FFF1A8"/>');
    }
    // Feestgangers
    foreach ([[300, ''], [400, ''], [500, ''], [562, '']] as $i => [$x, $muts]) {
        $w .= $b(8, '<circle cx="' . $x . '" cy="172" r="13" fill="#2A0709"/>'
            . '<path d="M' . ($x - 16) . ' 200C' . ($x - 16) . ' 184 ' . ($x + 16) . ' 184 ' . ($x + 16) . ' 200Z" fill="#2A0709"/>'
            );
    }
    // Proostende glazen
    foreach ([416, 578] as $i => $x) {
        $w .= $b(8, '<path d="M' . ($x - 6) . ' 190L' . $x . ' 168" stroke="#2A0709" stroke-width="6" stroke-linecap="round"/>'
            . '<rect x="' . ($x - 5) . '" y="152" width="12" height="17" rx="2" fill="#FFD21F"/>'
            . '<rect x="' . ($x - 5) . '" y="149" width="12" height="5" rx="2" fill="#fff"/>');
    }
    // Staanders
    foreach ([140, 245, 350, 455, 594] as $i => $x) {
        $w .= $b(3, '<rect x="' . $x . '" y="108" width="8" height="92" fill="#3B0A0D"/>');
    }

    // Cabine voorin: voorruit met chauffeur
    $w .= $b(5, '<path d="M600 110H660C684 110 698 128 702 150L708 200H600Z" fill="#9ED3F0"/>');
    $w .= $b(5, '<circle cx="642" cy="164" r="13" fill="#2A0709"/><path d="M626 200C626 184 658 184 658 200Z" fill="#2A0709"/>'
        );
    $w .= $b(5, '<path d="M676 120L690 140" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".8"/>'
        . '<path d="M600 110H660C684 110 698 128 702 150L708 200H600Z" fill="none" stroke="#3B0A0D" stroke-width="6" stroke-linejoin="round"/>');

    // Dak en kader van het bovendek
    $w .= $b(4, '<rect x="132" y="98" width="532" height="14" fill="#3B0A0D"/>');
    $w .= $b(4, '<rect x="140" y="108" width="460" height="92" fill="none" stroke="#3B0A0D" stroke-width="6"/>');

    // Carrosserie: rood boven, geel onder, met schuine neus en rode zwiep
    $w .= $b(2, '<path d="M135 200H708L712 240H135Z" fill="#B8101A"/>');
    $w .= $b(1, '<path d="M135 240H712L722 290Q722 300 712 300H135Z" fill="#FFD21F"/>');
    $w .= $b(1, '<path d="M135 240H330C300 252 260 268 230 300H135Z" fill="#B8101A"/>');
    $w .= $b(2, '<path d="M135 200H708L712 240L722 290Q722 300 712 300H135Z" fill="none" stroke="#3B0A0D" stroke-width="6" stroke-linejoin="round"/>'
        . '<path d="M135 240H712" stroke="#FFF1A8" stroke-width="4"/>');
    // Biertjes op de reling
    foreach ([168, 186, 270, 432] as $i => $x) {
        $w .= $b(9, '<rect x="' . $x . '" y="184" width="11" height="16" rx="2" fill="#FFD21F" stroke="#3B0A0D" stroke-width="2"/>'
            . '<rect x="' . $x . '" y="181" width="11" height="5" rx="2" fill="#fff"/>');
    }
    // Naam op de zijkant
    $w .= $b(10, '<text x="440" y="232" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="25" fill="#FFD21F">MUGGENBURGER</text>');
    $ukke = '<text x="480" y="286" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="25" fill="#D7141A">UKKETUKKERS</text>';
    $w .= $b(14, $ukke);

    // Ledstrips (blauw achter, groen voor) langs dak, reling en onderkant
    $leds = function (int $van, int $tot, int $y): string {
        $s = '';
        for ($x = $van; $x <= $tot; $x += 16) {
            $s .= '<circle class="led" cx="' . $x . '" cy="' . $y . '" r="4" fill="' . ($x > 470 ? '#2ED47A' : '#3FA9F5') . '"/>';
        }
        return '<g>' . $s . '</g>';
    };
    $w .= $b(12, $leds(144, 656, 105));
    $w .= $b(12, $leds(144, 704, 205));
    $w .= $b(12, $leds(144, 704, 294));

    // Bumper, koplamp en knipperlicht
    $w .= $b(11, '<rect x="690" y="298" width="38" height="12" rx="4" fill="#3B0A0D"/>'
        . '<g><circle class="lamp" cx="712" cy="262" r="8" fill="#fff"/><circle class="lamp" cx="708" cy="222" r="5" fill="#FF8A00"/></g>');

    // Bord met het aantal jaren (of een vlag) achter op het dak
    if ($jaren !== '') {
        $bord = '<path d="M200 98V82" stroke="#3B0A0D" stroke-width="6"/>'
            . '<g transform="rotate(-8 200 36)"><circle cx="200" cy="36" r="48" fill="#fff" stroke="#3B0A0D" stroke-width="6"/>'
            . '<text x="200" y="44" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="44" fill="#D7141A">' . e($jaren) . '</text>'
            . '<text x="200" y="67" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="17" fill="#3B0A0D">jaar</text></g>';
    } else {
        $bord = '<path d="M200 98V20" stroke="#3B0A0D" stroke-width="6"/><path d="M200 20l-62 20 62 20z" fill="#FFD21F"/>';
    }
    $w .= $b(13, $bord);

    // De mug met narrenkap: voorop het dak, of in bouwmodus bungelend aan een kabel
    $mug = '<g transform="translate(262 -30) scale(.75)">'
        . '<g stroke="#3B0A0D" stroke-width="8" stroke-linecap="round" stroke-linejoin="round" fill="none"><path d="M335 118l-28 26 6 26M365 124l-12 22 6 24M400 122l14 24-6 24"/></g>'
        . '<path d="M372 84C330 20 262 12 250 34s50 58 118 62z" fill="#fff" opacity=".92"/><path d="M384 82C366 10 312-8 298 8s26 60 78 82z" fill="#fff" opacity=".75"/>'
        . '<ellipse cx="350" cy="104" rx="76" ry="25" transform="rotate(-9 350 104)" fill="#3B0A0D"/>'
        // rood shirt met MU CREW
        . '<g transform="rotate(-9 350 104)"><path d="M300 104C300 84 330 77 365 77C400 77 428 86 428 104C428 122 400 131 365 131C330 131 300 124 300 104Z" fill="#D7141A" stroke="#3B0A0D" stroke-width="5"/>'
        . '<text x="352" y="111" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="20" fill="#FFD21F">MU CREW</text></g>'
        . '<circle cx="440" cy="82" r="35" fill="#3B0A0D"/><path d="M470 92L548 122" stroke="#3B0A0D" stroke-width="8" stroke-linecap="round"/>'
        . '<circle cx="452" cy="78" r="13" fill="#fff"/><circle cx="456" cy="79" r="6" fill="#3B0A0D"/>'
        . '<path d="M440 103q13 9 24-3" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round"/>'
        . '<path d="M420 114l42 34M462 148l22-26" stroke="#3B0A0D" stroke-width="8" stroke-linecap="round" fill="none"/>'
        . '</g>';
    if ($bouwen) {
        // De mug komt als laatste stap aan een kabel uit de lucht en landt op het dak.
        $w .= '<g class="mug-kabel"><g class="mug-zwaai">'
            . $mug
            . '<g class="mug-touw"><path d="M555 -700V-73" stroke="#3B0A0D" stroke-width="4"/>'
            . '<path d="M555 -73v14a10 10 0 1 1-14 -7" stroke="#3B0A0D" stroke-width="5" fill="none" stroke-linecap="round"/>'
            . '<path d="M555 -55L515 45M555 -55L585 19" stroke="#3B0A0D" stroke-width="3"/></g>'
            . '</g></g>';
    } else {
        $w .= $mug;
    }

    $klasse = $bouwen ? 'stoet stoet-bouw' : 'stoet';
    $tekst = $bouwen
        ? 'Tekening van de hoofdwagen die je zelf kunt helpen bouwen: een rijdende kroeg, met de mug voorop het dak' . $label
        : 'Tekening van de hoofdwagen: een rijdende kroeg vol feestgangers en ledlampjes, met de mug voorop het dak' . $label;

    $viewBox = $bouwen ? '110 -115 640 495' : '110 -50 640 430';
    $weg = '<rect x="-1000" y="350" width="3000" height="30" fill="#8E0B10"/>';

    if ($bouwen) {
        return '<svg class="' . $klasse . '" focusable="false" viewBox="' . $viewBox . '" role="img" aria-label="' . $tekst . '">'
            . $weg . '<g class="rijdt">' . $w . '</g></svg>';
    }

    // Hoofdpagina: de wagen rijdt door Muggenburg. Gevels en lantaarns schuiven voorbij
    // (twee keer dezelfde strook van 640 breed, zodat de lus naadloos is).
    $strook = function (string $inhoud): string {
        return $inhoud . '<g transform="translate(640 0)">' . $inhoud . '</g>';
    };
    $gevels = '';
    $huizen = [
        // [x, breedte, hoogte boven de straat, soort]
        [0, 72, 330, 'trap'], [76, 58, 300, 'punt'], [150, 60, 350, 'toren'], [216, 84, 315, 'klok'],
        [306, 62, 290, 'punt'], [372, 76, 340, 'trap'], [452, 58, 305, 'klok'], [516, 52, 280, 'punt'], [574, 64, 325, 'trap'],
    ];
    foreach ($huizen as [$x, $br, $h, $soort]) {
        $x += 110;
        $top = 350 - $h;
        $kleur = $soort === 'toren' ? '#A50E13' : '#B50F17';
        if ($soort === 'toren') {
            // de Slottoren van Schagen: ronde toren met spitse kap
            $gevels .= '<rect x="' . $x . '" y="' . ($top + 40) . '" width="' . $br . '" height="' . ($h - 40) . '" fill="' . $kleur . '"/>'
                . '<path d="M' . ($x - 6) . ' ' . ($top + 42) . 'L' . ($x + $br / 2) . ' ' . ($top - 30) . 'L' . ($x + $br + 6) . ' ' . ($top + 42) . 'Z" fill="#8E0B10"/>'
                . '<path d="M' . ($x - 4) . ' ' . ($top + 42) . 'H' . ($x + $br + 4) . '" stroke="#8E0B10" stroke-width="6"/>'
                . '<circle cx="' . ($x + $br / 2) . '" cy="' . ($top + 72) . '" r="11" fill="#FFF1A8"/>';
            continue;
        }
        if ($soort === 'trap') {
            $s1 = $br / 6;
            $gevels .= '<path d="M' . $x . ' 350V' . ($top + 36) . 'H' . ($x + $s1) . 'V' . ($top + 24) . 'H' . ($x + 2 * $s1) . 'V' . ($top + 12) . 'H' . ($x + 3 * $s1 - 8) . 'V' . $top
                . 'H' . ($x + 3 * $s1 + 8) . 'V' . ($top + 12) . 'H' . ($x + 4 * $s1) . 'V' . ($top + 24) . 'H' . ($x + 5 * $s1) . 'V' . ($top + 36) . 'H' . ($x + $br) . 'V350Z" fill="' . $kleur . '"/>';
        } elseif ($soort === 'klok') {
            $gevels .= '<path d="M' . $x . ' 350V' . ($top + 40) . 'C' . ($x + 6) . ' ' . ($top + 40) . ' ' . ($x + 14) . ' ' . ($top + 30) . ' ' . ($x + 16) . ' ' . ($top + 18)
                . 'C' . ($x + 18) . ' ' . ($top + 4) . ' ' . ($x + $br - 18) . ' ' . ($top + 4) . ' ' . ($x + $br - 16) . ' ' . ($top + 18)
                . 'C' . ($x + $br - 14) . ' ' . ($top + 30) . ' ' . ($x + $br - 6) . ' ' . ($top + 40) . ' ' . ($x + $br) . ' ' . ($top + 40) . 'V350Z" fill="' . $kleur . '"/>';
        } else {
            $gevels .= '<path d="M' . $x . ' 350V' . ($top + 30) . 'L' . ($x + $br / 2) . ' ' . $top . 'L' . ($x + $br) . ' ' . ($top + 30) . 'V350Z" fill="' . $kleur . '"/>';
        }
        // verlichte ramen (twee rijen boven de wagen)
        foreach ([$top + 46, $top + 92] as $j => $ry) {
            foreach ([$x + $br * 0.22, $x + $br * 0.62] as $k => $rx) {
                $aan = ($x + $j + $k) % 3 !== 0;
                $gevels .= '<rect x="' . round($rx) . '" y="' . $ry . '" width="' . round($br * 0.16) . '" height="22" rx="2" fill="' . ($aan ? '#FFD21F' : '#8E0B10') . '"/>';
            }
        }
    }
    $lantaarns = '';
    foreach ([150, 310, 470, 630] as $x) {
        $lantaarns .= '<path d="M' . $x . ' 350V40" stroke="#3B0A0D" stroke-width="5"/>'
            . '<path d="M' . ($x - 12) . ' 40H' . ($x + 12) . 'L' . ($x + 7) . ' 24H' . ($x - 7) . 'Z" fill="#3B0A0D"/>'
            . '<circle cx="' . $x . '" cy="46" r="7" fill="#FFF1A8"/>';
    }
    $strepen = '<path class="wegstreep" d="M-1000 366H3000" stroke="#D7141A" stroke-width="4" stroke-dasharray="34 30"/>';

    return '<svg class="' . $klasse . '" focusable="false" viewBox="' . $viewBox . '" role="img" aria-label="' . $tekst . ', rijdend door Muggenburg">'
        . '<defs><linearGradient id="stoet-rand-kleur"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".12" stop-color="#fff"/><stop offset=".88" stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
        . '<mask id="stoet-rand" maskUnits="userSpaceOnUse" x="110" y="-50" width="640" height="430"><rect x="110" y="-50" width="640" height="430" fill="url(#stoet-rand-kleur)"/></mask>'
        // De wagen rijdt uit dezelfde vervaging als de straat; die schuift opzij als hij er bijna is
        . '<linearGradient id="stoet-inrit-kleur" gradientUnits="userSpaceOnUse" x1="110" y1="0" x2="187" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#fff"/></linearGradient>'
        . '<mask id="stoet-inrit" maskUnits="userSpaceOnUse" x="110" y="-200" width="900" height="700"><rect class="inrit-vlak" x="110" y="-200" width="1100" height="700" fill="url(#stoet-inrit-kleur)"/></mask></defs>'
        . '<g class="decor" mask="url(#stoet-rand)" aria-hidden="true">'
        . '<g class="gevels">' . $strook($gevels) . '</g>'
        . '<g class="lantaarns">' . $strook($lantaarns) . '</g>'
        . $weg . $strepen
        . '</g>'
        . '<g class="inrit"><g class="rijdt"><g class="hobbel">' . $w . '</g></g></g></svg>';
}

/** De hoofdwagen met pech, voor de 404-pagina: uit elkaar op de weg. */
function pech_svg(): string
{
    // De hoofdwagen, maar dan met pech: los van elkaar op de weg
    $wagen = stoet_svg('', true);
    $wagen = str_replace(
        ['class="stoet stoet-bouw"', 'viewBox="110 -115 640 495"', 'aria-label="Tekening van de hoofdwagen die je zelf kunt helpen bouwen: een rijdende kroeg, met de mug voorop het dak"'],
        ['class="stoet stoet-pech"', 'viewBox="-150 -40 1110 420"', 'aria-label="De hoofdwagen met pech: de voorkant ligt op de weg, een wiel is weggerold en de mug krabt zich achter de oren"'],
        $wagen
    );
    $extra = '<g class="pech-extra" aria-hidden="true">'
        // rookwolkjes uit de neus
        . '<g class="pech-rook"><circle cx="750" cy="318" r="16" fill="#fff" opacity=".9"/><circle cx="772" cy="300" r="12" fill="#fff" opacity=".8"/><circle cx="790" cy="280" r="9" fill="#fff" opacity=".7"/></g>'
        // vraagtekens boven de mug
        . '<g class="pech-vraag" font-family="Bagel Fat One, sans-serif" fill="#FFD21F" stroke="#3B0A0D" stroke-width="3" paint-order="stroke">'
        . '<text x="-45" y="215" font-size="84" transform="rotate(-12 -45 215)">?</text><text x="30" y="180" font-size="60" transform="rotate(12 30 180)">?</text></g>'
        // moersleutel op de weg
        . '<g transform="rotate(-18 560 352)"><rect x="520" y="346" width="70" height="11" rx="5" fill="#9AA3AD" stroke="#3B0A0D" stroke-width="3"/>'
        . '<path d="M586 340a14 14 0 1 0 0 23l-4-6h-8v-11h8z" fill="#9AA3AD" stroke="#3B0A0D" stroke-width="3" stroke-linejoin="round"/></g>'
        . '</g>';
    $wagen = str_replace('</svg>', $extra . '</svg>', $wagen);
    return $wagen;
}

/** Voor de 404 tijdens onderhoud: een dichte slagboom, de mug als bewaker en de polonaise die rechtsomkeert maakt. */
function slagboom_svg(): string
{
    $k = '#3B0A0D';
    $s = '<svg class="slagboom" focusable="false" viewBox="0 0 640 380" role="img" aria-label="Een dichte slagboom met een bord Onderhoud. De mug staat erachter op wacht met een stopbord, en de polonaise draait teleurgesteld om.">';
    $s .= '<defs><pattern id="slagboom-streep" width="60" height="20" patternUnits="userSpaceOnUse"><rect width="60" height="20" fill="#fff"/><rect width="30" height="20" fill="#D7141A"/></pattern></defs>';
    // weg
    $s .= '<rect x="0" y="330" width="640" height="50" fill="#8E0B10"/><path d="M0 356H640" stroke="#D7141A" stroke-width="4" stroke-dasharray="34 30"/>';
    // polonaise die afdruipt (kijkt naar links, handen op elkaars schouders)
    $s .= '<g class="slagboom-polonaise">';
    foreach ([[28, 0], [70, 1], [112, 0]] as [$x, $hup]) {
        $y = 270 - $hup * 4;
        $s .= '<circle cx="' . $x . '" cy="' . ($y - 22) . '" r="11" fill="#2A0709"/>'
            . '<path d="M' . ($x - 13) . ' ' . ($y + 30) . 'V' . ($y - 2) . 'Q' . $x . ' ' . ($y - 12) . ' ' . ($x + 13) . ' ' . ($y - 2) . 'V' . ($y + 30) . 'Z" fill="#2A0709"/>'
            . '<path d="M' . ($x - 8) . ' ' . ($y + 30) . 'L' . ($x - 12) . ' 330M' . ($x + 6) . ' ' . ($y + 30) . 'L' . ($x + 10) . ' 330" stroke="#2A0709" stroke-width="7" stroke-linecap="round"/>'
            . '<path d="M' . ($x + 10) . ' ' . ($y + 2) . 'L' . ($x + 34) . ' ' . ($y - 4) . '" stroke="#2A0709" stroke-width="6" stroke-linecap="round"/>';
    }
    $s .= '<text x="58" y="208" font-family="Bagel Fat One, sans-serif" font-size="22" fill="#3B0A0D">ahh...</text></g>';
    // paal met kast en zwaailicht
    $s .= '<rect x="160" y="200" width="26" height="130" fill="' . $k . '"/>'
        . '<rect x="140" y="178" width="66" height="54" rx="8" fill="#FFD21F" stroke="' . $k . '" stroke-width="5"/>'
        . '<circle cx="173" cy="205" r="10" fill="' . $k . '"/>'
        . '<path d="M160 178v-12a13 13 0 0 1 26 0v12z" fill="#FF8A00" stroke="' . $k . '" stroke-width="4" class="slagboom-lamp"/>';
    // de boom zelf, dicht
    $s .= '<rect x="173" y="196" width="400" height="20" rx="10" fill="url(#slagboom-streep)" stroke="' . $k . '" stroke-width="5"/>'
        . '<path d="M556 216V330" stroke="' . $k . '" stroke-width="6"/><path d="M544 330h24" stroke="' . $k . '" stroke-width="6"/>';
    // bord aan de boom
    $s .= '<path d="M290 216v14M410 216v14" stroke="' . $k . '" stroke-width="4"/>'
        . '<g transform="rotate(-3 350 262)"><rect x="262" y="228" width="176" height="68" rx="8" fill="#FFD21F" stroke="' . $k . '" stroke-width="5"/>'
        . '<text x="350" y="263" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="27" fill="#D7141A">ONDERHOUD</text>'
        . '<text x="350" y="285" text-anchor="middle" font-family="Figtree, sans-serif" font-weight="800" font-size="14" fill="' . $k . '">niemand komt erlangs</text></g>';
    // pionnen
    foreach ([238, 470] as $x) {
        $s .= '<path d="M' . ($x - 22) . ' 330L' . ($x - 7) . ' 282H' . ($x + 7) . 'L' . ($x + 22) . ' 330Z" fill="#FF8A00" stroke="' . $k . '" stroke-width="4" stroke-linejoin="round"/>'
            . '<path d="M' . ($x - 13) . ' 302H' . ($x + 13) . '" stroke="#fff" stroke-width="7"/>'
            . '<rect x="' . ($x - 28) . '" y="326" width="56" height="8" rx="3" fill="' . $k . '"/>';
    }
    // de mug op wacht met stopbord, voor de boom
    $mug = mascot_svg('slagboom-mug');
    $mug = preg_replace('/^<svg class="slagboom-mug"/', '<svg class="slagboom-mug" x="448" y="182" width="150" height="150"', $mug);
    $s .= '<g class="slagboom-wacht">'
        . '<path d="M592 330V128" stroke="' . $k . '" stroke-width="7" stroke-linecap="round"/>'
        . '<path d="M566 92l26-11 26 11 11 26-11 26-26 11-26-11-11-26z" fill="#D7141A" stroke="' . $k . '" stroke-width="5" stroke-linejoin="round" transform="translate(0 6)"/>'
        . '<text x="592" y="131" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="20" fill="#fff">STOP</text>'
        . $mug . '</g>';
    return $s . '</svg>';
}
