/*
 * Live password requirement checklist.
 *
 * Each rule ticks as the typed value satisfies it, so the user is never guessing
 * whether a password will be accepted — the previous static hint stated the rules
 * but gave no feedback until the server rejected the whole form.
 *
 * RULES mirrors Rules\Password::min(8)->mixedCase()->numbers()->symbols() in
 * RegisteredUserController. If that policy changes, change these to match — a
 * checklist that promises a different bar than the server enforces is worse than
 * no checklist, because the user meets the stated rules and is still rejected.
 *
 * Plain JS, no build step: this page is Blade + jQuery by design.
 */
(function () {
    'use strict';

    var RULES = {
        length: function (v) { return v.length >= 8; },
        mixedCase: function (v) { return /[a-z]/.test(v) && /[A-Z]/.test(v); },
        number: function (v) { return /\d/.test(v); },
        symbol: function (v) { return /[^A-Za-z0-9]/.test(v); },
    };

    function evaluate(panel, password, confirmation) {
        var met = 0;
        var total = 0;

        panel.querySelectorAll('[data-rule]').forEach(function (row) {
            var name = row.dataset.rule;
            var pass = name === 'match'
                ? password !== '' && password === confirmation
                : RULES[name](password);

            row.classList.toggle('is-met', pass);
            total += 1;
            if (pass) met += 1;
        });

        var status = panel.querySelector('[data-password-checklist-status]');
        if (status) {
            status.textContent = met === total
                ? 'Password meets all requirements.'
                : 'Password meets ' + met + ' of ' + total + ' requirements.';
        }

        return met === total;
    }

    function setup(panel) {
        var field = document.getElementById(panel.dataset.for);
        if (!field) return;

        var confirmField = panel.dataset.confirm
            ? document.getElementById(panel.dataset.confirm)
            : null;

        var refresh = function () {
            evaluate(panel, field.value, confirmField ? confirmField.value : '');

            // Hide again once both fields are empty, so an untouched form is not
            // covered in unmet rows the user has had no chance to satisfy.
            panel.hidden = field.value === '' && (!confirmField || confirmField.value === '');
        };

        field.addEventListener('input', refresh);
        field.addEventListener('focus', function () { panel.hidden = false; });
        if (confirmField) confirmField.addEventListener('input', refresh);

        refresh();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-password-checklist]').forEach(setup);
    });
})();
