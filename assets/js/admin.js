(function () {
    'use strict';

    // Bevestiging vragen voor verwijderen
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.dataset.confirm)) ev.preventDefault();
        });
    });

    // Uploadvak: gekozen bestanden tonen, slepen ondersteunen
    document.querySelectorAll('form[data-upload]').forEach(function (form) {
        var input = form.querySelector('input[type=file]');
        var zone = form.querySelector('.dropzone');
        var list = form.querySelector('.dropzone-files');
        var button = form.querySelector('button');
        var max = parseInt(input.dataset.maxFiles || '0', 10);

        var update = function () {
            var n = input.files.length;
            list.textContent = n === 0 ? '' : (n === 1 ? '1 foto gekozen: ' + input.files[0].name : n + " foto's gekozen");
            if (max && n > max) {
                list.textContent += '. Dat zijn er meer dan ' + max + ', kies er minder.';
            }
        };
        input.addEventListener('change', update);
        ['dragenter', 'dragover'].forEach(function (t) {
            zone.addEventListener(t, function (ev) { ev.preventDefault(); zone.classList.add('is-over'); });
        });
        ['dragleave', 'drop'].forEach(function (t) {
            zone.addEventListener(t, function () { zone.classList.remove('is-over'); });
        });
        zone.addEventListener('drop', function (ev) {
            ev.preventDefault();
            if (ev.dataTransfer && ev.dataTransfer.files.length) {
                input.files = ev.dataTransfer.files;
                update();
            }
        });
        form.addEventListener('submit', function () {
            button.disabled = true;
            button.textContent = 'Bezig met uploaden...';
        });
    });
})();
