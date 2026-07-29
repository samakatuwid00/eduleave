/*
 * Show/hide toggle for password fields.
 *
 * The icon reflects STATE, not action:
 *   fa-eye-slash  password is hidden  (the default)
 *   fa-eye        password is visible
 *
 * The old inline version had it the other way round — a plain open eye while the
 * value was masked — which reads as "this is visible" when it is not.
 *
 * Opt in with data-password-toggle="<input id>" on a button. One implementation
 * for every field on every auth page; the previous code was duplicated per page
 * and hard-coded to a single input id.
 */
(function () {
    'use strict';

    function apply(button, input, visible) {
        input.setAttribute('type', visible ? 'text' : 'password');

        var icon = button.querySelector('i');
        if (icon) {
            icon.classList.toggle('fa-eye', visible);
            icon.classList.toggle('fa-eye-slash', !visible);
        }

        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
        button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            var input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;

            // Start from the input's own type rather than assuming, so a field
            // rendered as text stays consistent with its icon.
            apply(button, input, input.getAttribute('type') === 'text');

            button.addEventListener('click', function () {
                apply(button, input, input.getAttribute('type') === 'password');
            });
        });
    });
})();
