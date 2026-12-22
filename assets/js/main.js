(function () {
    'use strict';

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Mobiel menu ---------- */
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('hoofdmenu');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.textContent = open ? 'Sluiten' : 'Menu';
        });
    }

    /* ---------- Praalwagen rijdt binnen zodra hij in beeld komt ---------- */
    var stoet = document.querySelector('.stoet:not(.stoet-bouw):not(.stoet-pech)');
    if (stoet && !reduceMotion && 'IntersectionObserver' in window) {
        stoet.classList.add('is-wachtend');
        var observer = new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting) {
                stoet.classList.remove('is-wachtend');
                stoet.classList.add('is-rijdend');
                observer.disconnect();
            }
        }, { threshold: 0.3 });
        observer.observe(stoet);
    }

    /* De rijdende wagen staat stil zolang hij buiten beeld is (scheelt batterij) */
    var rijdend = document.querySelector('.stoet:not(.stoet-bouw)');
    if (rijdend && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            rijdend.classList.toggle('is-gepauzeerd', !entries[0].isIntersecting);
        }).observe(rijdend);
    }

    /* ---------- Programma als tijdlijn: waar zijn we nu? ---------- */
    var activiteiten = Array.prototype.slice.call(document.querySelectorAll('.timeline .event[data-start]'));
    if (activiteiten.length) {
        // ?nu=2027-02-05T14:30 laat zien hoe de tijdlijn er op dat moment uitziet (handig om te testen)
        var nuParam = new URLSearchParams(location.search).get('nu');
        var nepNu = nuParam ? new Date(nuParam) : null;
        var items = activiteiten.map(function (li, i) {
            var start = new Date(li.dataset.start);
            var eind = li.dataset.eind ? new Date(li.dataset.eind) : null;
            if (!eind) {
                var volgende = activiteiten[i + 1];
                // Zonder eindtijd: twee uur, of tot de volgende activiteit als die eerder begint
                eind = new Date(start.getTime() + 2 * 3600 * 1000);
                if (volgende && volgende.dataset.dag === li.dataset.dag && new Date(volgende.dataset.start) < eind) {
                    eind = new Date(volgende.dataset.start);
                }
            }
            return { li: li, start: start, eind: eind };
        });
        var marker = document.createElement('span');
        marker.className = 'tijdlijn-marker';
        marker.setAttribute('aria-hidden', 'true');
        var gescrold = false;
        var toonVorige = false;
        var eersteDag = activiteiten[0].closest('.day');
        var vorigeKnop = document.createElement('button');
        vorigeKnop.type = 'button';
        vorigeKnop.className = 'btn btn-ghost vorige-knop';
        vorigeKnop.hidden = true;
        if (eersteDag) eersteDag.parentNode.insertBefore(vorigeKnop, eersteDag);
        vorigeKnop.addEventListener('click', function () { toonVorige = !toonVorige; werkBij(); });

        var minuten = function (ms) {
            var m = Math.round(ms / 60000);
            if (m < 60) return m + ' min';
            var u = Math.floor(m / 60), r = m % 60;
            if (u >= 24) return Math.round(u / 24) === 1 ? '1 dag' : Math.round(u / 24) + ' dagen';
            return u + ' uur' + (r ? ' en ' + r + ' min' : '');
        };
        // "over 25 min", "om 19:30" of "morgen om 10:00"; verder weg: niets (daar is de aftelklok voor)
        var wanneerTekst = function (start, nu) {
            var verschil = start - nu;
            if (verschil < 60 * 60000) return 'over ' + minuten(verschil);
            var tijd = ('0' + start.getHours()).slice(-2) + ':' + ('0' + start.getMinutes()).slice(-2);
            var dag = function (d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime(); };
            var dagen = Math.round((dag(start) - dag(nu)) / 86400000);
            if (dagen === 0) return 'om ' + tijd;
            if (dagen === 1) return 'morgen om ' + tijd;
            return null;
        };
        var label = function (li, tekst, soort) {
            var el = li.querySelector('.event-status');
            if (!tekst) { if (el) el.remove(); return; }
            if (!el) {
                el = document.createElement('span');
                li.querySelector('.event-body').prepend(el);
            }
            el.className = 'event-status event-status-' + soort;
            el.textContent = tekst;
        };

        var werkBij = function () {
            var nu = nepNu || new Date();
            var huidig = null, volgende = null;
            items.forEach(function (it) {
                var li = it.li;
                li.classList.remove('is-voorbij', 'is-nu', 'is-volgende');
                li.removeAttribute('id');
                li.style.removeProperty('--voortgang');
                label(li, '');
                if (nu >= it.eind) {
                    li.classList.add('is-voorbij');
                } else if (nu >= it.start) {
                    li.classList.add('is-nu');
                    if (!huidig) huidig = it;
                } else if (!volgende) {
                    volgende = it;
                }
            });
            if (huidig) label(huidig.li, 'Nu bezig', 'nu');
            if (volgende && volgende !== huidig) {
                volgende.li.classList.add('is-volgende');
                var wanneer = wanneerTekst(volgende.start, nu);
                if (wanneer) label(volgende.li, (huidig ? 'Hierna, ' : 'Straks, ') + wanneer, 'volgende');
            }

            // Het meelopende bolletje: binnen de huidige activiteit, of onderweg naar de volgende
            var plek = null, fractie = 0;
            if (huidig) {
                plek = huidig.li;
                fractie = (nu - huidig.start) / (huidig.eind - huidig.start);
            } else if (volgende) {
                // Onderweg: het bolletje zakt naar de volgende activiteit toe
                var vorige = items[items.indexOf(volgende) - 1];
                if (vorige && nu - vorige.eind < 12 * 3600 * 1000) {
                    plek = volgende.li;
                    fractie = (nu - vorige.eind) / (volgende.start - vorige.eind);
                    plek.classList.add('is-aankomend');
                }
            }
            fractie = Math.max(0, Math.min(1, fractie));
            items.forEach(function (it) { if (it.li !== plek) it.li.classList.remove('is-aankomend'); });
            if (plek) {
                plek.style.setProperty('--voortgang', fractie.toFixed(3));
                plek.querySelector('.event-punt').appendChild(marker);
            } else if (marker.parentNode) {
                marker.remove();
            }

            // Wat al geweest is, gaat achter de knop "Eerdere activiteiten"
            var aantalVoorbij = 0;
            items.forEach(function (it) {
                var weg = it.li.classList.contains('is-voorbij');
                if (weg) aantalVoorbij++;
                it.li.classList.toggle('is-verborgen', weg && !toonVorige);
            });
            vorigeKnop.hidden = aantalVoorbij === 0;
            vorigeKnop.textContent = toonVorige ? 'Eerdere activiteiten verbergen' : 'Eerdere activiteiten tonen (' + aantalVoorbij + ')';
            vorigeKnop.setAttribute('aria-expanded', toonVorige ? 'true' : 'false');
            document.querySelectorAll('.timeline').forEach(function (ol) {
                var zichtbaar = Array.prototype.filter.call(ol.children, function (li) { return !li.classList.contains('is-verborgen'); });
                Array.prototype.forEach.call(ol.children, function (li) { li.classList.remove('is-eerste', 'is-laatste'); });
                if (zichtbaar.length) {
                    zichtbaar[0].classList.add('is-eerste');
                    zichtbaar[zichtbaar.length - 1].classList.add('is-laatste');
                }
                var dag = ol.closest('.day');
                if (dag) dag.classList.toggle('is-verborgen', zichtbaar.length === 0);
            });

            var doel = (huidig || volgende || {}).li;
            if (doel) doel.id = 'nu';
            if (!gescrold && doel && location.hash === '#nu') {
                gescrold = true;
                // Pas scrollen als lettertypes en afbeeldingen er zijn, anders verspringt de pagina nog
                var scrol = function () { doel.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' }); };
                var klaar = function () { (document.fonts ? document.fonts.ready : Promise.resolve()).then(function () { setTimeout(scrol, 50); }); };
                if (document.readyState === 'complete') klaar(); else window.addEventListener('load', klaar);
            }
        };
        werkBij();
        if (!nepNu) setInterval(werkBij, 30000);
    }

    /* ---------- Aftelklok ---------- */
    var countdown = document.querySelector('.countdown');
    if (countdown) {
        var start = new Date(countdown.dataset.start);
        var endDate = countdown.dataset.end ? new Date(countdown.dataset.end + 'T23:59:59') : null;
        var clock = countdown.querySelector('.countdown-clock');
        var heading = countdown.querySelector('.countdown-heading');
        var dateLine = countdown.querySelector('.countdown-date');
        var units = {};
        countdown.querySelectorAll('[data-unit]').forEach(function (el) { units[el.dataset.unit] = el; });

        var tick = function () {
            var now = new Date();
            var diff = start - now;
            if (isNaN(diff)) return;
            if (diff <= 0) {
                clock.hidden = true;
                if (!endDate || now <= endDate) {
                    countdown.classList.add('is-live');
                    heading.textContent = 'Het is carnaval in Muggenburg. Alaaf!';
                    var programma = countdown.dataset.programma || 'planning.php#nu';
                    dateLine.textContent = 'Kijk in ';
                    var link = document.createElement('a');
                    link.href = programma;
                    link.textContent = 'het programma';
                    dateLine.append(link, ' waar we nu zijn.');
                    if (!countdown.querySelector('.countdown-knop')) {
                        var knop = document.createElement('p');
                        knop.className = 'countdown-knop';
                        knop.innerHTML = '<a class="btn btn-red"></a>';
                        knop.firstChild.href = programma;
                        knop.firstChild.textContent = 'Naar het programma';
                        dateLine.after(knop);
                    }
                } else {
                    heading.textContent = 'Tot het volgende carnaval!';
                    dateLine.textContent = 'De nieuwe datum volgt snel.';
                }
                return true;
            }
            clock.hidden = false;
            var s = Math.floor(diff / 1000);
            units.d.textContent = Math.floor(s / 86400);
            units.h.textContent = Math.floor((s % 86400) / 3600);
            units.m.textContent = Math.floor((s % 3600) / 60);
            units.s.textContent = s % 60;
        };
        if (!tick()) {
            var timer = setInterval(function () { if (tick()) clearInterval(timer); }, 1000);
        }
    }

    /* ---------- Confetti ---------- */
    function strooiConfetti() {
        if (reduceMotion) return;
        var layer = document.createElement('div');
        layer.className = 'confetti';
        layer.setAttribute('aria-hidden', 'true');
        var colors = ['#FFD21F', '#D7141A', '#FFFFFF'];
        for (var i = 0; i < 70; i++) {
            var bit = document.createElement('i');
            bit.style.left = (Math.random() * 100) + 'vw';
            bit.style.background = colors[i % colors.length];
            bit.style.borderRadius = i % 4 === 0 ? '50%' : '2px';
            bit.style.setProperty('--dx', (Math.random() * 160 - 80) + 'px');
            bit.style.setProperty('--rot', (Math.random() * 900 - 450) + 'deg');
            bit.style.setProperty('--dur', (2 + Math.random() * 1.8) + 's');
            bit.style.animationDelay = (Math.random() * 0.6) + 's';
            layer.appendChild(bit);
        }
        document.body.appendChild(layer);
        setTimeout(function () { layer.remove(); }, 5000);
    }

    /* Eén keer per bezoek op de voorpagina */
    if (document.body.classList.contains('page-home')) {
        var seen = false;
        try { seen = sessionStorage.getItem('confetti') === '1'; sessionStorage.setItem('confetti', '1'); } catch (e) {}
        if (!seen) strooiConfetti();
    }

    /* ---------- Onderhoudspagina: bezoekers timmeren de wagen in elkaar ---------- */
    var bouwStoet = document.querySelector('.stoet-bouw');
    var bouwPaneel = document.querySelector('[data-bouw]');
    if (bouwStoet && bouwPaneel) {
        var SVG = 'http://www.w3.org/2000/svg';
        var knop = bouwPaneel.querySelector('.bouw-knop');
        var status = bouwPaneel.querySelector('.bouw-status');
        var mugKabel = bouwStoet.querySelector('.mug-kabel');
        var meldingen = [
            '',
            'De carrosserie zit erop!',
            'Rood en geel, zoals het hoort.',
            'De staanders staan.',
            'Het dak gaat erop.',
            'De chauffeur kan instappen.',
            'De bar wordt gevuld.',
            'Licht aan!',
            'De eerste feestgangers zijn binnen.',
            'Biertjes op de reling.',
            'MUGGENBURGER staat erop.',
            'De koplampen doen het.',
            'Ledstrips aan!',
            'Het jubileumbord hangt.',
            'UKKETUKKERS is geschilderd.',
            'Daar komt de mug…'
        ];
        var laatste = meldingen.length - 1;
        var stap = 0;
        var bezig = false;
        var startTekst = status.textContent;

        var onderdelen = function (n) {
            return bouwStoet.querySelectorAll('.b[data-stap="' + n + '"]');
        };

        var maak = function (naam, attrs, ouder) {
            var el = document.createElementNS(SVG, naam);
            Object.keys(attrs).forEach(function (k) { el.setAttribute(k, attrs[k]); });
            if (ouder) ouder.appendChild(el);
            return el;
        };

        // Een houten "tok"-geluidje bij elke hamerslag, zelf opgewekt in de browser (geen bestand nodig)
        var audioCtx = null, ruis = null;
        var tokGeluid = function () {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            try {
                if (!audioCtx) {
                    audioCtx = new Ctx();
                    // Een korte ruisbuffer voor de "klap" van hout op hout
                    ruis = audioCtx.createBuffer(1, audioCtx.sampleRate * 0.2, audioCtx.sampleRate);
                    var d = ruis.getChannelData(0);
                    for (var i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
                }
                if (audioCtx.state === 'suspended') audioCtx.resume();
                var nu = audioCtx.currentTime;
                var uit = audioCtx.createGain();
                uit.gain.value = 0.35;
                uit.connect(audioCtx.destination);

                // Lage "bonk": toon die snel in toonhoogte zakt
                var toon = audioCtx.createOscillator();
                toon.type = 'triangle';
                var basis = 150 + Math.random() * 40; // kleine variatie per slag
                toon.frequency.setValueAtTime(basis, nu);
                toon.frequency.exponentialRampToValueAtTime(55, nu + 0.09);
                var g1 = audioCtx.createGain();
                g1.gain.setValueAtTime(1, nu);
                g1.gain.exponentialRampToValueAtTime(0.001, nu + 0.12);
                toon.connect(g1).connect(uit);
                toon.start(nu);
                toon.stop(nu + 0.13);

                // Korte "tik": gefilterde ruis als aanslag
                var bron = audioCtx.createBufferSource();
                bron.buffer = ruis;
                var filter = audioCtx.createBiquadFilter();
                filter.type = 'bandpass';
                filter.frequency.value = 1800;
                var g2 = audioCtx.createGain();
                g2.gain.setValueAtTime(0.7, nu);
                g2.gain.exponentialRampToValueAtTime(0.001, nu + 0.05);
                bron.connect(filter).connect(g2).connect(uit);
                bron.start(nu);
                bron.stop(nu + 0.06);
            } catch (e) { /* geluid is mooi meegenomen, maar nooit een blokkade */ }
        };

        // Hamer, "TOK!" en spaanders op de bovenkant van het nieuwe onderdeel
        var timmer = function (els) {
            if (reduceMotion || !els.length) return;
            var x1 = Infinity, x2 = -Infinity, y1 = Infinity;
            els.forEach(function (el) {
                var bb = el.getBBox();
                x1 = Math.min(x1, bb.x); x2 = Math.max(x2, bb.x + bb.width); y1 = Math.min(y1, bb.y);
            });
            var x = (x1 + x2) / 2, y = y1;
            var g = maak('g', { transform: 'translate(' + x + ' ' + y + ') scale(1.5)', 'aria-hidden': 'true' }, bouwStoet.querySelector('.rijdt'));
            var arm = maak('g', { 'class': 'hamer-arm' }, g);
            maak('path', { d: 'M-4 -10L40 -52', stroke: '#8A5A2B', 'stroke-width': '8', 'stroke-linecap': 'round' }, arm);
            maak('rect', { x: '-20', y: '-18', width: '34', height: '16', rx: '3', fill: '#3B0A0D', transform: 'rotate(-43 -3 -10)' }, arm);
            for (var i = 0; i < 5; i++) {
                var sp = maak('rect', { 'class': 'spaan', x: '-3', y: '-3', width: '7', height: '3', fill: i % 2 ? '#FFD21F' : '#fff' }, g);
                sp.style.setProperty('--dx', (Math.random() * 90 - 45) + 'px');
                sp.style.setProperty('--dy', (-20 - Math.random() * 40) + 'px');
                sp.style.setProperty('--r', (Math.random() * 360) + 'deg');
            }
            // links op de wagen is geen ruimte: dan komt TOK! rechts van de hamer
            var tokX = x < 330 ? '58' : '-58';
            var tok = maak('text', { 'class': 'tok', x: tokX, y: '-30', 'text-anchor': 'middle', 'font-family': 'Bagel Fat One, sans-serif', 'font-size': '26', fill: '#FFD21F', stroke: '#3B0A0D', 'stroke-width': '5', 'paint-order': 'stroke' }, g);
            tok.textContent = 'TOK!';
            setTimeout(function () { g.remove(); }, 1000);
        };

        var toon = function (n, metHamer) {
            var els = Array.prototype.slice.call(onderdelen(n));
            els.forEach(function (el) { el.classList.add('is-gebouwd'); });
            if (metHamer) { tokGeluid(); timmer(els); }
        };

        var opnieuw = function () {
            bouwStoet.querySelectorAll('.b.is-gebouwd').forEach(function (el) {
                if (el.getAttribute('data-stap') !== '0') el.classList.remove('is-gebouwd');
            });
            if (mugKabel) mugKabel.classList.remove('is-geland');
            stap = 0;
            knop.textContent = 'Timmer erop los!';
            status.textContent = startTekst;
        };

        knop.addEventListener('click', function () {
            if (bezig) return;
            if (stap >= laatste) { opnieuw(); return; }
            stap++;
            bezig = true;
            setTimeout(function () { bezig = false; }, reduceMotion ? 0 : 350);

            if (stap < laatste) {
                toon(stap, true);
                status.textContent = 'Stap ' + stap + ' van ' + laatste + ': ' + meldingen[stap];
                if (stap === laatste - 1) knop.textContent = 'Zet de mug erop!';
                return;
            }

            // Laatste stap: de mug zakt aan de kabel op het dak
            status.textContent = meldingen[laatste];
            if (mugKabel) mugKabel.classList.add('is-geland');
            setTimeout(function () {
                status.textContent = 'Klaar! Dank je wel voor het bouwen. De website zelf is nog even in aanbouw.';
                knop.textContent = 'Nog een keer bouwen';
                strooiConfetti();
            }, reduceMotion ? 0 : 2700);
        });

        bouwStoet.classList.add('is-bouwbaar');
        toon(0, false);
        bouwPaneel.hidden = false;
    }

    /* ---------- Lightbox ---------- */
    var gallery = document.querySelector('[data-lightbox]');
    if (gallery) {
        var items = Array.prototype.slice.call(gallery.querySelectorAll('a'));
        var box = document.createElement('div');
        box.className = 'lightbox';
        box.hidden = true;
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-modal', 'true');
        box.setAttribute('aria-label', 'Foto bekijken');
        box.innerHTML =
            '<button class="lightbox-prev" aria-label="Vorige foto">&lsaquo;</button>' +
            '<figure><img alt=""><figcaption></figcaption></figure>' +
            '<button class="lightbox-next" aria-label="Volgende foto">&rsaquo;</button>' +
            '<button class="lightbox-close">Sluiten</button>';
        document.body.appendChild(box);
        var img = box.querySelector('img');
        var caption = box.querySelector('figcaption');
        var current = 0;
        var lastFocus = null;

        var show = function (index) {
            current = (index + items.length) % items.length;
            var a = items[current];
            img.src = a.href;
            img.alt = a.querySelector('img').alt;
            caption.textContent = a.dataset.caption || '';
        };
        var open = function (index) {
            lastFocus = document.activeElement;
            show(index);
            box.hidden = false;
            document.body.style.overflow = 'hidden';
            box.querySelector('.lightbox-close').focus();
        };
        var close = function () {
            box.hidden = true;
            img.src = '';
            document.body.style.overflow = '';
            if (lastFocus) lastFocus.focus();
        };

        items.forEach(function (a, i) {
            a.addEventListener('click', function (ev) { ev.preventDefault(); open(i); });
        });
        box.querySelector('.lightbox-prev').addEventListener('click', function () { show(current - 1); });
        box.querySelector('.lightbox-next').addEventListener('click', function () { show(current + 1); });
        box.querySelector('.lightbox-close').addEventListener('click', close);
        box.addEventListener('click', function (ev) { if (ev.target === box) close(); });
        document.addEventListener('keydown', function (ev) {
            if (box.hidden) return;
            if (ev.key === 'Escape') close();
            if (ev.key === 'ArrowLeft') show(current - 1);
            if (ev.key === 'ArrowRight') show(current + 1);
        });
    }
})();
