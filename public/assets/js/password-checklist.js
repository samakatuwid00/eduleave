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

    /*
     * The bar tracks the REQUIREMENTS, not a strength heuristic.
     *
     * One segment per checklist row, filled when that row is met, so the bar and
     * the rows below it can never disagree — the previous version scored four
     * rules plus a length bonus and excluded the match row, which meant every rule
     * could be ticked while the bar sat at 4/5 and read "Good". A progress bar that
     * is not full when the form is ready to submit is just confusing.
     */
    function paintProgress(panel, met, total) {
        var bar = panel.querySelector('[data-strength]');
        if (!bar) return;

        var level = met === 0 ? 'none'
            : met === total ? 'complete'
                : met >= Math.ceil(total / 2) ? 'partial' : 'low';

        bar.setAttribute('data-level', level);

        bar.querySelectorAll('.pw-strength-track span').forEach(function (seg, i) {
            seg.classList.toggle('on', i < met);
        });

        var label = panel.querySelector('[data-strength-label]');
        if (label) {
            label.textContent = met === total
                ? 'All requirements met'
                : met + ' of ' + total + ' requirements met';
        }
    }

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

        paintProgress(panel, met, total);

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

        // Always fully visible. The panel states what a password must satisfy, so
        // it is most useful BEFORE the user starts typing, not after.
        var refresh = function () {
            evaluate(panel, field.value, confirmField ? confirmField.value : '');
        };

        field.addEventListener('input', refresh);
        if (confirmField) confirmField.addEventListener('input', refresh);

        refresh();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-password-checklist]').forEach(setup);
    });
})();
