/*
 * Page-arrival skeleton — see resources/views/components/skeleton.blade.php.
 *
 * When to clear it
 * ----------------
 * The overlay this replaced hid on `load`, which waits for every image, font
 * and iframe on the page. That is the last event that fires, long after the
 * page is usable, so the overlay sat over content that had been ready for a
 * while.
 *
 * `DOMContentLoaded` alone would be too early on the table pages. custom.js
 * turns #userTable and #newTable into DataTables inside $(document).ready(),
 * and until that runs the browser paints the raw <table> unstyled and then
 * reflows it. That flash of unstyled table is the specific thing this skeleton
 * exists to cover, so on pages that have one of those tables the skeleton waits
 * for the table to actually become a DataTable.
 *
 * Readiness is detected here rather than announced by custom.js. There are two
 * copies of that file — admincss/assets/js/custom.js and the divergent
 * usercss/assets/js/custom.js — and both would have to dispatch the event and
 * stay in sync with it. Watching for the state itself needs no cooperation from
 * either and cannot drift.
 *
 * Pages with no such table — the dashboard and the warning page — clear at
 * DOMContentLoaded.
 */

(() => {
  'use strict';

  // Exactly the selectors custom.js and app.js initialise. Anything broader
  // would make the skeleton wait on a table that never becomes a DataTable.
  const DATATABLE_SELECTOR = '#userTable, #newTable, .datatable';

  const FAILSAFE_MS = 5000;
  const FADE_MS = 200;

  let cleared = false;

  function skeletons() {
    return document.querySelectorAll('.skeleton');
  }

  function clearSkeletons() {
    if (cleared) {
      return;
    }

    cleared = true;

    skeletons().forEach((skeleton) => {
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

  function tablesStillInitialising() {
    const tables = document.querySelectorAll(DATATABLE_SELECTOR);

    if (!tables.length) {
      return false;
    }

    const dataTable = window.jQuery && window.jQuery.fn && window.jQuery.fn.DataTable;

    // jQuery or DataTables has not finished loading yet, so nothing can have
    // been initialised.
    if (!dataTable || typeof dataTable.isDataTable !== 'function') {
      return true;
    }

    return Array.prototype.some.call(tables, (table) => !dataTable.isDataTable(table));
  }

  function clearWhenContentReady() {
    if (!tablesStillInitialising()) {
      clearSkeletons();

      return;
    }

    // Re-checked per frame, and bounded by the failsafe below, so a DataTables
    // asset that never arrives costs one wasted rAF loop and no more.
    window.requestAnimationFrame(clearWhenContentReady);
  }

  skeletons().forEach((skeleton) => {
    const contentRegion = skeleton.closest('.page-wrapper');

    if (contentRegion) {
      contentRegion.setAttribute('aria-busy', 'true');
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', clearWhenContentReady);
  } else {
    clearWhenContentReady();
  }

  // Nothing may leave a skeleton up indefinitely — not a script error, not a
  // DataTables build that never initialises, not an asset that never arrives.
  window.setTimeout(clearSkeletons, FAILSAFE_MS);

  /*
   * Restoring from the back/forward cache replays the DOM as it was left, and
   * DOMContentLoaded does not fire again. Without this, a page left mid-load
   * would come back with its skeleton still up.
   */
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
      clearSkeletons();
    }
  });
})();
