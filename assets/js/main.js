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
    var stoet = document.querySelector('.stoet');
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
                    dateLine.textContent = 'Kijk in het programma waar we nu zijn.';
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

    /* ---------- Confetti, één keer per bezoek op de voorpagina ---------- */
    if (document.body.classList.contains('page-home') && !reduceMotion) {
        var seen = false;
        try { seen = sessionStorage.getItem('confetti') === '1'; sessionStorage.setItem('confetti', '1'); } catch (e) {}
        if (!seen) {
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
