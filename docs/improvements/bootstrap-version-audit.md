# Bootstrap version audit — why modals broke

Written 2026-07-29 after modal close buttons and the add-entry modal stopped working.

## Root cause

**Two major versions of Bootstrap load on every admin and user page**, and they fight over the same global.

| Source | Version |
|---|---|
| `public/admincss/assets/js/bootstrap.bundle.min.js` | **4.6.0** |
| `public/usercss/assets/js/bootstrap.bundle.min.js` | **4.6.0** |
| `cdn.jsdelivr.net/npm/bootstrap@5.1.3` (admin footer) | **5.1.3** |
| `cdn.jsdelivr.net/npm/bootstrap@5.3.0` (user side) | **5.3.0** |

**Both versions assign `window.bootstrap`**, so whichever `<script>` runs last owns it. Historically Bootstrap 5 loaded last, which is why the modals worked — every modal in this codebase is written in Bootstrap 5 syntax.

### The regression

A cleanup pass on 2026-07-29 removed both CDN tags as "duplicate Bootstrap bundles". They were not duplicates — they were a **different major version**, and the only one the modals actually run on. Removing them left Bootstrap 4.6.0 alone, which does not understand:

- `data-bs-dismiss` / `data-bs-toggle` — 4.x reads `data-dismiss` / `data-toggle`
- `new bootstrap.Modal(el)` — 4.x has no such constructor; it exposes `$(el).modal()` via jQuery

That is exactly the reported symptom set: **close buttons dead, add-entry modal not opening.**

Restored, with the load order made explicit and commented at both call sites. On the user side the tag had to go in `user/footer.blade.php` rather than `user/more_info.blade.php`, because `more_info` renders inside `user/body` (dashboard line 17) while the footer renders after (line 19) — a Bootstrap 5 tag in `more_info` would be overwritten by the 4.6.0 bundle loading later.

## Syntax census

`BS5` = `data-bs-*` or `new bootstrap.*`. `BS4` = `data-dismiss` / `data-toggle`.

| View | BS5 | BS4 |
|---|---|---|
| `admin/sidebar/add-modal.blade.php` | 1 | 0 |
| `admin/sidebar/individual_lc.blade.php` | 2 | 0 |
| `admin/sidebar/more_info.blade.php` | 2 | 0 |
| `admin/sidebar/remarks-modal.blade.php` | 2 | 0 |
| `admin/sidebar/view-leave_card-modal.blade.php` | 1 | 0 |
| `user/more_info.blade.php` | 2 | 0 |
| `user/footer.blade.php` | 3 | 0 |
| `admin/header.blade.php` | 0 | 3 |
| `user/header.blade.php` | 0 | 3 |
| `user/remarks-modal.blade.php` | 0 | 2 |
| `admin/body.blade.php` | 0 | 1 |
| `user/body.blade.php` | 0 | 1 |
| `user/contactus.blade.php` | 0 | 1 |
| `user/warning.blade.php` | 0 | 1 |
| `home/contactus.blade.php` | 0 | 1 |

No single file mixes both, but **the codebase does** — split roughly along modals (5.x) versus navigation and collapse toggles (4.x).

## What this means is still broken, independently of the regression

Bootstrap 5 loads last and owns `window.bootstrap`. What that does to the 4.x-syntax controls above depends on whether Bootstrap 5's jQuery interface is registered when jQuery is present, which was **not verified** — no browser was available. Two possibilities:

1. **If BS5 does not register the jQuery plugins**, every `data-dismiss` / `data-toggle` control in the eight 4.x files has been dead for as long as this dual load has existed — including navigation toggles in `admin/header` and `user/header`, and the close button in `user/remarks-modal`.
2. **If it does**, they work by accident and the mixed syntax is only a maintenance hazard.

This needs a browser to settle. It is the more important question of the two, because it is not a regression — it predates any of this work.

## Recommendation

Standardise on **one** Bootstrap version. Loading two majors and relying on script order is fragile: it broke the moment someone reasonably read the second tag as a duplicate.

Going to 5.x only is the smaller change — 7 files already use 5.x syntax, 8 use 4.x, but the 4.x usages are simple attribute renames (`data-dismiss` → `data-bs-dismiss`, `data-toggle` → `data-bs-toggle`). Removing the local 4.6.0 bundles then eliminates the ordering dependency entirely.

Not attempted here: it touches navigation on every authenticated page, and there was no way to verify the result visually.
