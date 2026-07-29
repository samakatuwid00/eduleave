/*
 * Registration email helpers: domain typo suggestion + confirm-field match.
 *
 * Both are advisory on the client. The server still validates with
 * `email:rfc,dns` and `same:email` — nothing here is a security control, and the
 * suggestion in particular must never block submission, because a legitimate
 * address on an unlisted domain has to get through.
 *
 * Plain JS on purpose: this page is Blade + jQuery and deliberately carries no
 * front-end build step, so a short Levenshtein beats pulling in a library.
 */
(function () {
    'use strict';

    // The domains this system's users actually type. DepEd staff plus personal
    // accounts; see docs/improvements/email-deliverability-plan.md for why this
    // is a suggestion list and not an allowlist.
    var KNOWN_DOMAINS = [
        'deped.gov.ph',
        'gmail.com',
        'yahoo.com',
        'outlook.com',
        'hotmail.com',
    ];

    // 1 catches a single slip (gmial, gmai). 2 catches two, but only on domains
    // long enough that two edits are still clearly the same word — at length 9
    // ("gmail.com") a distance of 2 already risks matching a real other domain.
    function maxDistanceFor(domain) {
        return domain.length >= 12 ? 2 : 1;
    }

    /*
     * Damerau-Levenshtein (optimal string alignment), NOT plain Levenshtein.
     *
     * The difference decides the single most common Gmail typo. "gmial" -> "gmail"
     * is one slipped keystroke, but plain Levenshtein scores a transposition as 2
     * (two substitutions) and it falls outside the threshold. Counting an adjacent
     * swap as one edit is what makes that case work.
     */
    function distance(a, b) {
        if (a === b) return 0;
        if (!a.length) return b.length;
        if (!b.length) return a.length;

        var d = [];
        var i, j;

        for (i = 0; i <= a.length; i++) d[i] = [i];
        for (j = 0; j <= b.length; j++) d[0][j] = j;

        for (i = 1; i <= a.length; i++) {
            for (j = 1; j <= b.length; j++) {
                var cost = a.charAt(i - 1) === b.charAt(j - 1) ? 0 : 1;

                d[i][j] = Math.min(
                    d[i - 1][j] + 1,      // deletion
                    d[i][j - 1] + 1,      // insertion
                    d[i - 1][j - 1] + cost // substitution
                );

                if (
                    i > 1 && j > 1 &&
                    a.charAt(i - 1) === b.charAt(j - 2) &&
                    a.charAt(i - 2) === b.charAt(j - 1)
                ) {
                    d[i][j] = Math.min(d[i][j], d[i - 2][j - 2] + 1); // transposition
                }
            }
        }

        return d[a.length][b.length];
    }

    function suggestFor(value) {
        var at = value.lastIndexOf('@');
        if (at < 1 || at === value.length - 1) return null;

        var local = value.slice(0, at);
        var domain = value.slice(at + 1).toLowerCase();

        // Already valid — say nothing.
        if (KNOWN_DOMAINS.indexOf(domain) !== -1) return null;

        var best = null;
        var bestDistance = Infinity;

        KNOWN_DOMAINS.forEach(function (candidate) {
            var edits = distance(domain, candidate);
            if (edits <= maxDistanceFor(candidate) && edits < bestDistance) {
                best = candidate;
                bestDistance = edits;
            }
        });

        return best ? local + '@' + best : null;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var email = document.getElementById('email');
        var confirmField = document.getElementById('email_confirmation');
        var hint = document.getElementById('email-suggestion');
        var applyButton = hint ? hint.querySelector('.email-suggestion-apply') : null;
        var matchNote = document.getElementById('email-match');

        if (email && hint && applyButton) {
            email.addEventListener('blur', function () {
                var suggestion = suggestFor(email.value.trim());

                if (!suggestion) {
                    hint.hidden = true;
                    return;
                }

                applyButton.textContent = suggestion;
                hint.hidden = false;
            });

            applyButton.addEventListener('click', function () {
                email.value = applyButton.textContent;
                hint.hidden = true;
                email.dispatchEvent(new Event('input'));
                if (confirmField) confirmField.focus();
            });

            // Retyping dismisses a stale suggestion.
            email.addEventListener('input', function () {
                hint.hidden = true;
            });
        }

        if (email && confirmField && matchNote) {
            var checkMatch = function () {
                if (!confirmField.value) {
                    matchNote.hidden = true;
                    confirmField.setCustomValidity('');
                    return;
                }

                var matches = email.value.trim().toLowerCase() === confirmField.value.trim().toLowerCase();

                matchNote.hidden = false;
                matchNote.textContent = matches ? 'Addresses match.' : 'Addresses do not match.';
                matchNote.style.color = matches ? '#228B22' : '#B00020';

                // Server-side `same:email` is the real check; this only stops the
                // round trip when the mismatch is already visible.
                confirmField.setCustomValidity(matches ? '' : 'Email addresses do not match.');
            };

            confirmField.addEventListener('input', checkMatch);
            email.addEventListener('input', checkMatch);
        }
    });
})();
