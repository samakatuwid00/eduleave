/*
 * Capitalises name-style fields as the user leaves them.
 *
 * Only touches a word that is ENTIRELY lowercase. That is the whole design: it
 * fixes "juan dela cruz" without destroying "Teacher III", "JR", "MacArthur" or
 * "DepEd" — a naive title-case would lowercase all of those and quietly corrupt
 * what someone deliberately typed.
 *
 * Applies on blur, never mid-typing, so the caret never jumps.
 *
 * Opt in with data-titlecase on the input. Email is deliberately excluded:
 * addresses are conventionally lowercase and capitalising one looks wrong.
 */
(function () {
    'use strict';

    function isAllLowercase(word) {
        return word === word.toLowerCase() && word !== word.toUpperCase();
    }

    function capitalise(word) {
        // Skip leading punctuation so "(sped)" becomes "(Sped)", not "(sped)".
        var i = word.search(/[a-z]/i);
        if (i === -1) return word;

        return word.slice(0, i) + word.charAt(i).toUpperCase() + word.slice(i + 1);
    }

    function titleCase(value) {
        // Split on spaces only. Hyphens and apostrophes stay inside the word, so
        // "dela cruz-santos" becomes "Dela Cruz-santos" rather than guessing at
        // the second half of a compound surname.
        return value.split(' ').map(function (word) {
            return isAllLowercase(word) ? capitalise(word) : word;
        }).join(' ');
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-titlecase]').forEach(function (field) {
            field.addEventListener('blur', function () {
                var next = titleCase(field.value.replace(/\s+/g, ' ').trim());
                if (next !== field.value) field.value = next;
            });
        });
    });
})();
