<?php
declare(strict_types=1);

/**
 * Tekening van de verlichte praalwagen met de mug, getrokken door een trekker.
 * Op de wagen staat een bord met het aantal jaren (de editie uit Beheer > Teksten).
 */
function stoet_svg(string $jaren = ''): string
{
    $label = $jaren !== '' ? ', met een bord: ' . e($jaren) . ' jaar' : '';
    $bord = $jaren === '' ? '<path d="M585 170V60" stroke="#fff" stroke-width="6"/><path d="M585 60l-62 20 62 20z" fill="#FFD21F"/>' : '<path d="M585 170V96" stroke="#fff" stroke-width="6"/>'
        . '<g transform="rotate(8 585 56)"><circle cx="585" cy="56" r="50" fill="#fff" stroke="#3B0A0D" stroke-width="6"/>'
        . '<text x="585" y="64" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="46" fill="#D7141A">' . e($jaren) . '</text>'
        . '<text x="585" y="88" text-anchor="middle" font-family="Bagel Fat One, sans-serif" font-size="18" fill="#3B0A0D">jaar</text></g>';

    $svg = <<<'SVG'
<svg class="stoet" focusable="false" viewBox="110 -5 860 385" role="img" aria-label="Tekening van een verlichte praalwagen met een feestende mug, getrokken door een tractor"><rect x="-1000" y="350" width="3000" height="30" fill="#8E0B10"/><g class="rijdt"><path d="M150 170H610V310H130Z" fill="#FFD21F"/><path d="M160 240l36-48 36 48-36 48z" fill="#D7141A"/><path d="M233 240l36-48 36 48-36 48z" fill="#D7141A"/><path d="M306 240l36-48 36 48-36 48z" fill="#D7141A"/><path d="M379 240l36-48 36 48-36 48z" fill="#D7141A"/><path d="M452 240l36-48 36 48-36 48z" fill="#D7141A"/><path d="M525 240l36-48 36 48-36 48z" fill="#D7141A"/><rect x="125" y="296" width="500" height="22" fill="#3B0A0D"/><rect x="620" y="300" width="90" height="10" fill="#3B0A0D"/><g><circle class="lamp" cx="165" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="196" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="227" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="258" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="288" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="319" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="350" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="381" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="412" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="443" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="474" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="504" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="535" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="566" cy="172" r="7" fill="#fff"/><circle class="lamp" cx="597" cy="172" r="7" fill="#fff"/></g><circle cx="220" cy="322" r="30" fill="#3B0A0D"/><circle cx="220" cy="322" r="15.0" fill="#FFD21F"/><circle cx="220" cy="322" r="4.8" fill="#3B0A0D"/><circle cx="292" cy="322" r="30" fill="#3B0A0D"/><circle cx="292" cy="322" r="15.0" fill="#FFD21F"/><circle cx="292" cy="322" r="4.8" fill="#3B0A0D"/><circle cx="540" cy="322" r="30" fill="#3B0A0D"/><circle cx="540" cy="322" r="15.0" fill="#FFD21F"/><circle cx="540" cy="322" r="4.8" fill="#3B0A0D"/><path d="M180 170V60" stroke="#fff" stroke-width="6"/><path d="M180 60l-62 20 62 20z" fill="#FFD21F"/><path d="M585 170V60" stroke="#fff" stroke-width="6"/><path d="M585 60l-62 20 62 20z" fill="#FFD21F"/><g stroke="#3B0A0D" stroke-width="8" stroke-linecap="round" stroke-linejoin="round" fill="none">
<path d="M335 118l-28 26 6 26M365 124l-12 22 6 24M400 122l14 24-6 24"/></g>
<path d="M372 84C330 20 262 12 250 34s50 58 118 62z" fill="#fff" opacity=".92"/><path d="M384 82C366 10 312-8 298 8s26 60 78 82z" fill="#fff" opacity=".75"/>
<ellipse cx="350" cy="104" rx="76" ry="25" transform="rotate(-9 350 104)" fill="#3B0A0D"/>
<path d="M306 90l8 42M332 84l8 46M360 80l7 44" stroke="#FFD21F" stroke-width="9"/>
<circle cx="440" cy="82" r="35" fill="#3B0A0D"/><path d="M470 92L548 122" stroke="#3B0A0D" stroke-width="8" stroke-linecap="round"/>
<circle cx="452" cy="78" r="13" fill="#fff"/><circle cx="456" cy="79" r="6" fill="#3B0A0D"/>
<path d="M440 103q13 9 24-3" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round"/>
<path d="M388 60C402 16 436 2 450 6s36 20 46 50C462 44 424 46 388 60z" fill="#FFD21F"/><path d="M388 60C424 46 462 44 496 56" stroke="#fff" stroke-width="8" fill="none" stroke-linecap="round"/><circle cx="444" cy="28" r="8" fill="#D7141A"/>
<path d="M420 114l42 34M462 148l22-26" stroke="#3B0A0D" stroke-width="8" stroke-linecap="round" fill="none"/><path d="M716 296V236H764V160H862V236H944V302H716Z" fill="#fff"/><path d="M780 176H846V236H780Z" fill="#8E0B10"/><rect x="750" y="148" width="126" height="14" fill="#FFD21F"/><rect x="910" y="180" width="12" height="58" fill="#3B0A0D"/><circle cx="944" cy="258" r="12" fill="#FFD21F"/><g><circle class="lamp" cx="764" cy="146" r="7" fill="#fff"/><circle class="lamp" cx="797" cy="146" r="7" fill="#fff"/><circle class="lamp" cx="829" cy="146" r="7" fill="#fff"/><circle class="lamp" cx="862" cy="146" r="7" fill="#fff"/></g><circle cx="768" cy="298" r="54" fill="#3B0A0D"/><circle cx="768" cy="298" r="27.0" fill="#FFD21F"/><circle cx="768" cy="298" r="8.64" fill="#3B0A0D"/><circle cx="908" cy="322" r="30" fill="#3B0A0D"/><circle cx="908" cy="322" r="15.0" fill="#FFD21F"/><circle cx="908" cy="322" r="4.8" fill="#3B0A0D"/></g></svg>
SVG;

    return str_replace(
        ['<path d="M585 170V60" stroke="#fff" stroke-width="6"/><path d="M585 60l-62 20 62 20z" fill="#FFD21F"/>', 'getrokken door een tractor"'],
        [$bord, 'getrokken door een tractor' . $label . '"'],
        $svg
    );
}
