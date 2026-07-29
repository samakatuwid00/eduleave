<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600&display=swap');
    *{
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    .center {
        display: flex;
        justify-content: center;
        align-items: center;
    }
    .turnstile-container {
        width: 100%;
        margin-top: 8px;
        overflow-x: auto;
    }
    form .text {
    color: #333;
    width: 100%;
    text-align: center;
    font-size: 12px;
    }
    form .text h3 a{
    color: #4070f4;
    text-decoration: none;
    }
    form .text h3 a:hover{
    text-decoration: underline;
    }
    .container form .button {
        display: relative;
        justify-content: center; /* Horizontally center */
        align-items: center;    /* Vertically center */

        height: 100%;           /* Ensure the container takes the full height */
    }
    .container form button.submit {
        margin: 3px; /* Remove any extra margin */
    }
    body {
        min-height: 100vh;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 20px 0;
        background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), 
            url('{{ asset('usercss/assets/img/deped1.jpg') }}') no-repeat center center/cover;
    }
    .container{
        position: relative;
        max-width: 900px;
        width: 100%;
        border-radius: 6px;
        padding: 22px 24px;
        margin: 0 15px;
        background: rgba(255, 255, 255, 0.8); /* White background with 90% opacity */
        box-shadow: 0 5px 10px rgba(0,0,0,0.1);
        /* The card scrolls internally instead of growing the page. Keeps the
           header and the Submit button reachable without a long page scroll on a
           laptop screen. */
        /* body has padding: 20px 0, so subtract both to sit exactly in the
           viewport rather than overflowing it by 40px. */
        max-height: calc(100vh - 40px);
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    /* Unobtrusive scrollbar — it is a card, not a document. */
    .container::-webkit-scrollbar {
        width: 9px;
    }

    .container::-webkit-scrollbar-track {
        background: transparent;
    }

    .container::-webkit-scrollbar-thumb {
        background: rgba(0, 0, 0, 0.18);
        border-radius: 5px;
    }

    .container::-webkit-scrollbar-thumb:hover {
        background: rgba(0, 0, 0, 0.3);
    }

    .container {
        scrollbar-color: rgba(0, 0, 0, 0.25) transparent;
        scrollbar-width: thin;
    }
    .container header{
        position: relative;
        font-size: 20px;
        font-weight: 600;
        color: #333;
    }
    .container header::before{
        content: "";
        position: absolute;
        left: 0;
        bottom: -2px;
        height: 3px;
        width: 27px;
        border-radius: 8px;
    }
    .container form{
        position: relative;
        margin-top: 10px;
    }
    .container form .form{
        position: relative;
        width: 100%;
        transition: 0.3s ease;
    }
    .container form .form.second{
        opacity: 0;
        pointer-events: none;
        transform: translateX(100%);
    }
    form.secActive .form.second{
        opacity: 1;
        pointer-events: auto;
        transform: translateX(0);
    }
    form.secActive .form.first{
        opacity: 0;
        pointer-events: none;
        transform: translateX(-100%);
    }
    .container form .title{
        display: block;
        margin-bottom: 8px;
        font-size: 16px;
        font-weight: 500;
        margin: 6px 0;
        color: #333;
    }
    /* Grid, not flex. The old rule was `display:flex; align-items:center` with
       one-third widths, which vertically CENTRED each row — so whenever one
       field was taller than its neighbours (Password carries a checklist) the
       shorter ones drifted downward and the labels no longer lined up.
       A grid with `align-items: start` keeps every label on the same baseline
       regardless of what any one cell contains. */
    .container form .fields{
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        align-items: start;
        column-gap: 22px;
        row-gap: 4px;
    }
    form .fields .input-field{
        display: flex;
        width: 100%;
        flex-direction: column;
        margin: 0;
        min-width: 0;
    }

    /* Password sits beside Confirm Password; its checklist would otherwise
       stretch the shared row. Letting it overflow its cell keeps the grid rows
       even. */
    form .fields .input-field.password-field{
        position: relative;
    }

    @media screen and (max-width: 900px) {
        .container form .fields{
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media screen and (max-width: 600px) {
        .container form .fields{
            grid-template-columns: minmax(0, 1fr);
        }
    }
    .input-field {
        position: relative; /* Set relative positioning for the input field container */
    }

    /* Flows in the cell rather than being pinned at top:70px. The absolute
       version was needed when rows were a single flex line and any extra height
       shifted the whole row; under the grid each cell grows on its own, and an
       absolute error would simply overlap the row beneath it. */
    /* Applies to every .error, not just those inside .input-field. The Turnstile
       error sits in a plain .center wrapper and was rendering as unstyled black
       text — the one message on the form that had no red at all. */
    .error {
        color: #B00020;
        display: block;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.35;
        margin-top: 4px;
        text-align: left;
        width: 100%;
    }

    .center .error {
        text-align: center;
    }

    /* A field the server rejected keeps a red edge, so the message and the input
       it belongs to stay visibly connected on a form this wide.
       :has() means no JS and no second list of field names to keep in sync — the
       rendered error span itself is the signal. */
    .input-field:has(.error) input,
    .input-field:has(.error) select {
        border-color: #B00020;
    }

    .input-field:has(.error) label {
        color: #B00020;
    }

    .input-field input,
    .input-field select {
        outline: none;
        font-size: 14px;
        font-weight: 400;
        color: #333;
        border-radius: 5px;
        border: 1px solid #aaa;
        padding: 0 12px;
        height: 38px;
        margin: 4px 0 0;
        box-sizing: border-box; /* Ensures padding and border are included in the height */
    }

    .input-field input:focus,
    .input-field select:focus {
        box-shadow: 0 3px 6px rgba(0, 0, 0, 0.13);
    }

    .input-field label {
        font-size: 12px;
        font-weight: 500;
        color: #2e2e2e;
    }

    /* "Did you mean …?" — one quiet inline sentence.
       `.container form button` (further down) gives EVERY button in the form a
       45px blue block, which turned this suggestion into a full-width banner with
       the sentence broken across three lines. These override that. */
    .email-suggestion {
        color: #444;
        display: block;
        font-size: 12px;
        line-height: 1.4;
        margin-top: 4px;
    }

    .container form button.email-suggestion-apply {
        background: none;
        border: none;
        border-radius: 0;
        color: #0b5ed7;
        cursor: pointer;
        display: inline;
        font-size: 12px;
        font-weight: 600;
        height: auto;
        margin: 0;
        max-width: none;
        padding: 0;
        text-decoration: underline;
        vertical-align: baseline;
        width: auto;
    }

    .container form button.email-suggestion-apply:hover {
        background: none;
        color: #0a4bb0;
    }

    /* Echo-back above the submit button. Deliberately quiet — it is a
       last-glance check, not a warning. */
    .email-echo {
        color: #444;
        font-size: 13px;
        margin: 8px 0 0;
        text-align: center;
    }

    .email-echo strong {
        color: #1a1a1a;
        font-weight: 600;
        word-break: break-all;
    }

    /* Not defined anywhere else in this stylesheet, and the checklist's status
       line depends on it — without this the count renders on screen. */
    .sr-only {
        border: 0;
        clip: rect(0, 0, 0, 0);
        height: 1px;
        margin: -1px;
        overflow: hidden;
        padding: 0;
        position: absolute;
        white-space: nowrap;
        width: 1px;
    }

    /* Live requirement checklist. Replaces the old static hint: it states the
       same rules but tells the user which ones they have already met, so they
       are never guessing whether the password will be accepted.
       Rows mirror Rules\Password in RegisteredUserController — if that policy
       changes, change data-rule to match. */
    /* The panel is ALWAYS in the layout, even before the user focuses the field.
       It used to be `hidden`, so appearing on first keystroke shoved the
       Turnstile widget and Submit button down the page mid-interaction — the
       worst possible moment, since the user may already be reaching for them.
       Reserving the space costs some height on an untouched form and removes the
       shift entirely. */
    .password-checklist {
        background-color: rgba(0, 123, 255, 0.06);
        border-left: 3px solid #007BFF;
        border-radius: 3px;
        margin-top: 4px;
        opacity: 0.55;
        padding: 6px 9px;
        transition: opacity 0.15s ease;
    }

    .password-checklist.is-active {
        opacity: 1;
    }

    /* Segmented strength bar. Five segments: one per server rule, plus a fifth
       earned at 12+ characters so "all rules met" and "comfortably strong" are
       visibly different states. */
    .pw-strength {
        margin-bottom: 5px;
    }

    .pw-strength-track {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 4px;
    }

    .pw-strength-track span {
        background: #e2e2e2;
        border-radius: 3px;
        height: 5px;
        transition: background-color 0.2s ease;
    }

    .pw-strength[data-level="weak"]   .pw-strength-track span.on { background: #e5484d; }
    .pw-strength[data-level="fair"]   .pw-strength-track span.on { background: #f5a524; }
    .pw-strength[data-level="good"]   .pw-strength-track span.on { background: #7cc00c; }
    .pw-strength[data-level="strong"] .pw-strength-track span.on { background: #1a7f37; }

    .pw-strength-label {
        color: #6b6b6b;
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.2px;
        margin-top: 5px;
    }

    .pw-strength[data-level="weak"]   .pw-strength-label { color: #e5484d; }
    .pw-strength[data-level="fair"]   .pw-strength-label { color: #b3760a; }
    .pw-strength[data-level="good"]   .pw-strength-label { color: #5a8c08; }
    .pw-strength[data-level="strong"] .pw-strength-label { color: #1a7f37; }

    /* Spans the whole form row — see the note in register.blade.php. */
    .container form .fields > .password-checklist {
        grid-column: 1 / -1;
    }

    /* Three across instead of five stacked: the panel is now full width, so the
       rules fit on two short lines rather than a tall column. */
    .password-checklist ul {
        column-gap: 18px;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        list-style: none;
        margin: 0;
        padding: 0;
    }

    @media screen and (max-width: 900px) {
        .password-checklist ul {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media screen and (max-width: 600px) {
        .password-checklist ul {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    .password-checklist li {
        align-items: center;
        color: #6b6b6b;
        display: flex;
        font-size: 11.5px;
        gap: 5px;
        line-height: 1.45;
        transition: color 0.15s ease;
    }

    .password-checklist li.is-met {
        color: #1a7f37;
    }

    /* Shape carries the state as well as colour, so it still reads for anyone
       who cannot distinguish the green from the grey. */
    .password-checklist .mark::before {
        content: "\2022";
        display: inline-block;
        font-size: 13px;
        text-align: center;
        width: 11px;
    }

    .password-checklist li.is-met .mark::before {
        content: "\2713";
        font-weight: 700;
    }

    .password-fields-row {
        align-items: start;
        column-gap: 22px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        width: 100%;
    }

    .password-fields-row .input-field {
        width: 100%;
    }

    .password-input-wrap {
        position: relative;
    }

    .password-input-wrap input {
        padding-right: 38px;
        width: 100%;
    }

    .password-toggle {
        align-items: center;
        background: transparent;
        border: 0;
        color: #6c757d;
        cursor: pointer;
        display: flex;
        height: 38px;
        justify-content: center;
        margin: 8px 0;
        padding: 0;
        position: absolute;
        right: 2px;
        top: 0;
        width: 36px;
    }

    .password-field .error {
        position: static;
        margin-top: 4px;
        text-align: left;
    }

    .input-field select,
    .input-field input[type="date"] {
        color: #707070;
    }

    .input-field input[type="date"]:valid {
        color: #333;
    }

    .container form button, .backBtn{
        display: flex;
        align-items: center;
        justify-content: center;
        height: 45px;
        max-width: 200px;
        width: 100%;
        border: none;
        outline: none;
        color: #fff;
        border-radius: 5px;
        margin: 10px 0 0;
        background-color: #4070f4;
        transition: all 0.3s linear;
        cursor: pointer;
    }
    .container form .btnText{
        font-size: 14px;
        font-weight: 400;
    }
    form button:hover{
        background-color: #265df2;
    }
    .container form button.password-toggle,
    .container form button.password-toggle:hover {
        background: transparent;
        border: 0;
        color: #6c757d;
        height: 38px;
        margin: 8px 0;
        max-width: 36px;
        padding: 0;
        position: absolute;
        right: 2px;
        top: 0;
        width: 36px;
    }
    form button i,
    form .backBtn i{
        margin: 0 6px;
    }
    form .backBtn i{
        transform: rotate(180deg);
    }
    form .buttons{
        display: flex;
        align-items: center;
    }
    form .buttons button , .backBtn{
        margin-right: 14px;
    }

    @media (max-width: 750px) {
        form .fields .input-field{
            width: calc(100% / 2 - 15px);
        }
    }

    @media (max-width: 550px) {
        .container {
            padding: 20px 15px;
        }
        form .fields .input-field{
            width: 100%;
        }
        .password-fields-row {
            grid-template-columns: 1fr;
        }
    }
</style>


