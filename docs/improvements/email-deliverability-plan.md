# Email deliverability — implementation prompt and plan

Three units of work on `eduleave_prod`, ordered by risk reduced per unit of effort.
Written to be handed to an implementer (human or agent) without further context.

Context established by testing on `test.eduleave.com` (2026-07-29): the IMAP bounce
importer connects, fetches, and correctly skips non-NDRs, but has **never been
exercised against a real delivery-status report**. Units below assume that remains
true; unit 1 in particular should be validated against a live NDR before it ships
to production.

---

## Shared background the implementer needs

SMTP is asynchronous. Laravel hands a verification mail to Hostinger's SMTP, gets
`250 Accepted`, and the queued job completes. Minutes later the recipient's server
may reject it, and the failure returns **as an email** to the sending mailbox —
there is no callback. `App\Console\Commands\ImportMailBounces` reads that mailbox
over IMAP and suppresses addresses that permanently failed.

Suppression sets `users.email_bounced_at`, which makes
`User::sendEmailVerificationNotification()` return early
(`app/Models/User.php:63`), so no further mail is attempted for that address.

Why it matters: the app sends from a shared Hostinger IP. A high hard-bounce rate
gets that IP throttled or blocklisted, which stops mail for every legitimate user.

User population is DepEd staff (teaching and non-teaching) plus some personal
addresses — so `deped.gov.ph` and `gmail.com` dominate, but a hard allowlist would
lock out legitimate users on other domains.

---

## Unit 1 — Narrow suppression to genuine invalid-address codes

**Priority: highest. Ship before the importer runs on production.**

### The defect

`app/Console/Commands/ImportMailBounces.php:91`:

```php
if (! str_starts_with($code, '5')) {
    $soft++;
    ...
    continue;
}
// everything else suppresses
```

Every `5.x.x` is treated as a dead address. Per RFC 3463 they are not equivalent:

| Code | Meaning | Correct action |
|---|---|---|
| `5.1.1`, `5.1.10` | No such mailbox / address does not exist | **Suppress** |
| `5.1.3` | Bad destination address syntax | **Suppress** |
| `5.2.2` | Mailbox full (permanent variant) | Do not suppress — usually recovers |
| `5.7.x` | Policy / spam / DMARC rejection | **Do not suppress** — a reputation problem, not a bad address |
| `5.4.x` | Routing or DNS failure | Do not suppress — infrastructure |
| `5.5.x` | Protocol error | Do not suppress |

`5.7.x` is the dangerous row. If a provider starts refusing mail on reputation
grounds, the current code permanently suppresses every affected user — including
valid ones — and nothing tells them. That is the exact failure the feature exists
to prevent, arriving through the feature itself.

### Requirements

1. Suppress only on an explicit allowlist of invalid-address codes. Start with
   `5.1.1`, `5.1.3`, `5.1.10`. Put the list in config so it can be tuned without a
   deploy — `config/mail.php` alongside `validate_email_dns` is the established
   place in this codebase.
2. Every other `5.x.x` is **recorded but not suppressed**. It still needs to be
   visible, because a rising `5.7.x` count is the early warning that sender
   reputation is degrading. Count it separately and report it in the command's
   summary line.
3. Keep `4.x.x` handling as-is — counted as soft, flagged Seen, never suppressed.
4. Update the summary output to distinguish the three outcomes, e.g.
   `Examined N, suppressed N, policy-rejected N, soft N.`
5. Log policy rejections at `warning` with the code but **not** the address —
   `ImportMailBounces:116` already establishes that PII stays out of logs.

### Acceptance

- A `5.1.1` NDR suppresses the address.
- A `5.7.1` NDR does **not** set `email_bounced_at`, and is counted and logged.
- A `4.2.2` NDR does not suppress and is counted as soft.
- Feature test covers all three using fixture NDR bodies — no live IMAP.

### Note on testability

`handle()` currently mixes IMAP I/O with parsing, which makes it awkward to test.
`parseDeliveryStatus()` is already private and pure; the classification decision
should be extracted next to it as a pure function so the acceptance tests above can
run without a mailbox. Do not refactor the IMAP portion in this unit.

---

## Unit 2 — Bounce notice and change-email recovery

**Priority: high. Closes a silent-failure path.**

### The gap

`User::hasBouncedEmail()` (`app/Models/User.php:70`) exists and is called nowhere.
A user whose address bounced sees the normal "check your email" screen, waits
forever, and has no way to discover or fix the problem. The resend button on
`resources/views/auth/verify-email.blade.php:33` is live but does nothing, because
`sendEmailVerificationNotification()` returns early — it looks broken rather than
explaining itself.

### Requirements

1. On `verify-email.blade.php`, when `auth()->user()->hasBouncedEmail()`, replace
   the normal instruction with a clear explanation: the address was rejected as
   undeliverable, so no further mail will be sent to it, and it must be corrected.
   Plain language — the reader is an HR administrator or a teacher, not an engineer.
   Do not show the SMTP code.
2. Disable the resend form in that state. A control that silently does nothing is
   worse than no control.
3. Add a **change-email** form on the same screen: validate as registration does
   (including `unique:users,email` and the configurable DNS check), update the
   address, clear `email_bounced_at` and `email_bounce_code`, then send a fresh
   verification mail.
4. Rate-limit the change-email endpoint. Reuse the `verification-email` limiter
   pattern in `app/Providers/AppServiceProvider.php:48` rather than inventing one,
   so it respects `auth.relaxed_rate_limits`.
5. The endpoint must be `auth`-gated and may only modify the authenticated user's
   own address. Do not accept a user id from the request.

### Acceptance

- A bounced user sees the notice, and the resend control is disabled.
- Submitting a valid new address clears the bounce, sends verification, and the
  user can complete signup.
- Submitting an address already registered to someone else is rejected.
- A non-bounced user sees the screen exactly as before — no visual regression.
- Feature tests for the bounced and non-bounced branches, and for the ownership
  guard.

### Open question for the product owner

Should an address that bounced remain blocked for *login*, or only for mail? The
current behaviour blocks mail only, which seems right — the account still exists —
but it has not been decided explicitly. Do not change login behaviour in this unit.

---

## Unit 3 — Reduce typos at registration

**Priority: medium. Attacks the root cause rather than the symptom.**

### Requirements

1. **Inline typo suggestion** on the email field in
   `resources/views/auth/register.blade.php:214`. Client-side only. Compare the
   typed domain against a short expected list — `deped.gov.ph`, `gmail.com`,
   `yahoo.com` — and when it is within an edit distance of 1–2, offer
   "Did you mean **name@gmail.com**?" as a clickable correction.
   - Must be a suggestion, never a block. Someone on a legitimate third-party
     domain has to be able to ignore it.
   - No new library. This codebase is Blade + jQuery and deliberately avoids
     adding front-end dependencies; a short Levenshtein function is enough.
2. **Confirm-email field** with `same:email` validation, to catch transpositions a
   suggester cannot. Disable paste on the confirm field so it is a real second
   entry.
3. Keep the existing `email:rfc,dns` rule
   (`app/Http/Controllers/Auth/RegisteredUserController.php:50`) unchanged — it
   already catches non-existent domains, and it is configurable for tests via
   `mail.validate_email_dns`.

### Explicitly rejected

A hard domain allowlist. It is the strongest guarantee but locks out legitimate
users on other domains, and the vault note on this project records a mixed
population. Revisit only if the product owner confirms every user is on a known
domain.

### Acceptance

- Typing `name@gmial.com` offers `name@gmail.com`; clicking it fills the field.
- The suggestion can be dismissed and the original address still submits.
- Mismatched confirm field blocks submission with a clear message.
- Existing registration tests still pass unchanged.

---

## Sequencing and verification

Units are independent and can ship separately. Suggested order: 1, 2, 3.

Before any of it reaches production, unit 1 needs validation against a **real**
NDR. Bounce off a domain you control — register `no-such-user@test.eduleave.com`
on the test site — so Hostinger's own MX generates the report locally rather than
depending on a third party to return one.

Run `/ship` before committing. Current gate baseline is green: pint clean,
66 tests passing, both audits reporting zero advisories.

## Out of scope

- Installing `webklex/laravel-imap` in `composer.json` — still outstanding, and a
  dependency decision for the owner.
- The `parseDeliveryStatus` prose fallback (`ImportMailBounces:177`), which scans
  the whole raw message for a `5.x.x` and could match a quoted original. Recorded
  as a WATCH finding in `.ship/findings.json`; revisit once real NDRs are available
  to test against.
- Anything in the upgrades repo (`origin/main`). These two lines have diverged and
  changes do not flow between them automatically.
