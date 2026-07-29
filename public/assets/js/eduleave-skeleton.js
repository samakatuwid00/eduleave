/*
 * Page-arrival skeleton — see resources/views/components/skeleton.blade.php.
 *
 * Timing here is still the overlay's original `load`, which waits for every
 * image, font and iframe on the page. Retiming it to DOMContentLoaded plus a
 * DataTables-ready signal is the next change; this one is about what is drawn.
 *
 * The failsafe below is not deferred with it. A skeleton that fails to clear
 * leaves the user staring at grey blocks over content that is actually ready,
 * which is worse than the spinner ever was, so the timeout ships with the
 * skeleton rather than after it.
 */

(() => {
  'use strict';

  const FAILSAFE_MS = 5000;
  const FADE_MS = 200;

  let cleared = false;

  function clearSkeletons() {
    if (cleared) {
      return;
    }

    cleared = true;

    document.querySelectorAll('.skeleton').forEach((skeleton) => {
      skeleton.classList.add('is-leaving');

      const contentRegion = skeleton.closest('.page-wrapper');

      if (contentRegion) {
        contentRegion.removeAttribute('aria-busy');
      }

      window.setTimeout(() => {
        skeleton.hidden = true;
      }, FADE_MS);
    });
  }

  document.querySelectorAll('.skeleton').forEach((skeleton) => {
    const contentRegion = skeleton.closest('.page-wrapper');

    if (contentRegion) {
      contentRegion.setAttribute('aria-busy', 'true');
    }
  });

  if (document.readyState === 'complete') {
    clearSkeletons();
  } else {
    window.addEventListener('load', clearSkeletons);
  }

  // Nothing may leave a skeleton up indefinitely — not a script error, not a
  // request that never settles, not an asset that never arrives.
  window.setTimeout(clearSkeletons, FAILSAFE_MS);

  /*
   * Restoring from the back/forward cache replays the DOM as it was left. That
   * is already cleared, so this only guards the case where a user navigates
   * away mid-load and comes back to a page whose `load` will never fire again.
   */
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      clearSkeletons();
    }
  });
})();
