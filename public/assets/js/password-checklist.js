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

    var LEVELS = [
        // segments earned -> [level, label]
        [0, 'weak', 'Too weak'],
        [1, 'weak', 'Weak'],
        [2, 'weak', 'Weak'],
        [3, 'fair', 'Fair'],
        [4, 'good', 'Good'],
        [5, 'strong', 'Strong'],
    ];

    /*
     * Segments earned = the four server rules met, plus one bonus at 12+ chars.
     *
     * The bonus is what keeps the bar honest. Without it a password that just
     * scrapes every rule ("Aa1!aaaa") would fill the bar completely and read as
     * "strong", which it is not. The checklist remains the authority on what is
     * *required*; the bar only conveys how much margin there is beyond that.
     */
    function strengthOf(password, rulesMet) {
        if (password === '') return 0;

        return rulesMet + (password.length >= 12 ? 1 : 0);
    }

    function paintStrength(panel, password, met) {
        var bar = panel.querySelector('[data-strength]');
        if (!bar) return;

        var earned = strengthOf(password, met);
        var level = LEVELS[Math.min(earned, 5)];

        bar.setAttribute('data-level', level[1]);

        bar.querySelectorAll('.pw-strength-track span').forEach(function (seg, i) {
            seg.classList.toggle('on', i < earned);
        });

        var label = panel.querySelector('[data-strength-label]');
        if (label) label.textContent = 'Password strength: ' + level[2];
    }

    function evaluate(panel, password, confirmation) {
        var met = 0;
        var total = 0;
        var ruleHits = 0;

        panel.querySelectorAll('[data-rule]').forEach(function (row) {
            var name = row.dataset.rule;
            var pass = name === 'match'
                ? password !== '' && password === confirmation
                : RULES[name](password);

            row.classList.toggle('is-met', pass);
            total += 1;
            if (pass) met += 1;
            // The match row says nothing about strength — exclude it from the bar.
            if (pass && name !== 'match') ruleHits += 1;
        });

        paintStrength(panel, password, ruleHits);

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

            // Dim rather than hide. Hiding removed the panel from the layout, so
            // it appeared on the first keystroke and pushed Turnstile and Submit
            // down the page while the user was mid-form.
            var untouched = field.value === '' && (!confirmField || confirmField.value === '');
            panel.classList.toggle('is-active', !untouched);
        };

        field.addEventListener('input', refresh);
        field.addEventListener('focus', function () { panel.classList.add('is-active'); });
        if (confirmField) confirmField.addEventListener('input', refresh);

        refresh();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-password-checklist]').forEach(setup);
    });
})();
