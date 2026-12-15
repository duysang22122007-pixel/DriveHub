(function () {
    'use strict';

    function toDigits(value) {
        var raw = String(value || '').trim();
        var legacyDecimal = raw.match(/^(\d+)[,.](\d{1,2})$/);
        if (legacyDecimal) {
            if (/[1-9]/.test(legacyDecimal[2])) {
                return '';
            }
            raw = legacyDecimal[1];
        }

        return raw.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
    }

    function formatDigits(value) {
        var digits = toDigits(value);
        return digits === '' ? '' : digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    document.querySelectorAll('[data-vnd-input]').forEach(function (input) {
        input.value = formatDigits(input.value);
    });

    document.addEventListener('input', function (event) {
        var input = event.target.closest('[data-vnd-input]');
        if (input) {
            input.value = formatDigits(input.value);
        }
    });

    document.addEventListener('blur', function (event) {
        var input = event.target.closest('[data-vnd-input]');
        if (input) {
            input.value = formatDigits(input.value);
        }
    }, true);

    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.querySelectorAll('[data-vnd-input]').forEach(function (input) {
                input.value = toDigits(input.value);
            });
        });
    });
})();
