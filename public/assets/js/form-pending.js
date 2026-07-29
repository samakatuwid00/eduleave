/*
 * Submit-button pending state.
 *
 * Opt in by putting `data-pending` on a form, and set the wording with
 * `data-pending-label` on the form or on its submit control:
 *
 *   <form method="POST" data-pending data-pending-label="Signing in…">
 *
 * This replaces the fullscreen overlay the auth forms used to raise on submit.
 * An overlay was the wrong shape for this: the user is looking at a form they
 * just filled in, and covering it tells them nothing about which action is in
 * flight. The feedback belongs on the control that was pressed.
 */

(() => {
  'use strict';

  const PENDING_CLASS = 'is-pending';
  const DEFAULT_LABEL = 'Working…';

  /*
   * <input type="submit"> cannot host a pseudo-element, so its spinner is drawn
   * on the surrounding .input-box.button instead. A real <button> hosts it
   * directly.
   */
  function spinnerHost(control) {
    if (control.tagName !== 'INPUT') {
      return control;
    }

    return control.closest('.input-box.button') || control.parentElement || control;
  }

  function labelTarget(control) {
    return control.tagName === 'INPUT' ? null : control.querySelector('.btnText') || control;
  }

  function readLabel(control) {
    const target = labelTarget(control);

    return target ? target.textContent : control.value;
  }

  function writeLabel(control, text) {
    const target = labelTarget(control);

    if (target) {
      target.textContent = text;
    } else {
      control.value = text;
    }
  }

  function pendingLabel(form, control) {
    return control.dataset.pendingLabel || form.dataset.pendingLabel || DEFAULT_LABEL;
  }

  /*
   * Disabling the control the user just pressed moves focus to <body>, which
   * loses a screen reader user's place. A live region inside the form carries
   * the announcement instead, so the state is still spoken once the control
   * itself goes inert.
   */
  function statusRegion(form) {
    let region = form.querySelector('.form-pending-status');

    if (!region) {
      region = document.createElement('span');
      region.className = 'form-pending-status';
      region.setAttribute('role', 'status');
      region.setAttribute('aria-live', 'polite');
      form.appendChild(region);
    }

    return region;
  }

  function enterPending(form, control) {
    const label = pendingLabel(form, control);

    control.dataset.idleLabel = readLabel(control);
    writeLabel(control, label);
    spinnerHost(control).classList.add(PENDING_CLASS);
    statusRegion(form).textContent = label;

    // Covers the gap before the control is really disabled below.
    control.setAttribute('aria-disabled', 'true');
    form.setAttribute('aria-busy', 'true');

    /*
     * Disabled on the next tick rather than synchronously. Disabling a submit
     * control from inside its own submit handler cancels the submission in some
     * browsers; by the time this runs the browser has already serialised the
     * form and started the request.
     *
     * This is belt and braces over the `submitting` guard: that guard blocks a
     * second submit event, while this stops the click reaching the form at all
     * and makes the button visibly inert. Both matter here because every POST
     * counts against the throttle, including ones that fail validation, and the
     * budgets are small — registration allows 2 per hour per email address, and
     * a resent verification email 1 per minute.
     */
    window.setTimeout(() => {
      control.disabled = true;
    }, 0);
  }

  function leavePending(form, control) {
    if (control.dataset.idleLabel !== undefined) {
      writeLabel(control, control.dataset.idleLabel);
      delete control.dataset.idleLabel;
    }

    spinnerHost(control).classList.remove(PENDING_CLASS);
    control.disabled = false;
    control.removeAttribute('aria-disabled');
    form.removeAttribute('aria-busy');
    statusRegion(form).textContent = '';
    delete form.dataset.submitting;
  }

  function submitControl(form) {
    return form.querySelector('[type="submit"]');
  }

  document.querySelectorAll('form[data-pending]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      // Second activation while the first request is still in flight.
      if (form.dataset.submitting === 'true') {
        event.preventDefault();

        return;
      }

      const control = submitControl(form);

      if (!control) {
        return;
      }

      form.dataset.submitting = 'true';
      enterPending(form, control);

      /*
       * The submit is deliberately not prevented. The browser keeps painting
       * this document until the response arrives, so the pending state is
       * visible immediately. The handlers this replaces called preventDefault()
       * and then re-submitted inside a 300ms setTimeout purely to give the old
       * overlay time to appear, which added 300ms to every login.
       */
    });
  });

  /*
   * Restoring from the back/forward cache replays the DOM exactly as it was
   * left, so a form abandoned mid-submit would come back showing a spinner and
   * refusing to submit again. Reset it.
   */
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
      return;
    }

    document.querySelectorAll('form[data-pending]').forEach((form) => {
      const control = submitControl(form);

      if (control) {
        leavePending(form, control);
      }
    });
  });
})();
