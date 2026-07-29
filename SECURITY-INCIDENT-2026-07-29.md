# Credential exposure — 2026-07-29

`.env_prod` containing live production credentials was committed and pushed to the
**public** repository `github.com/samakatuwid00/eduleave`.

This file is a working checklist. Delete it once the rotation is done — do not
commit it to a public repo with the checklist still incomplete.

## Timeline

| Time (+08:00) | Event |
|---|---|
| 16:42 | `fb1247e` committed, adding `.env_prod` |
| 16:59 | `f099350` committed; both branches pushed to public `origin` |
| 17:53 | GitGuardian alert reviewed; exposure confirmed |
| 18:0x | Both contaminated branches deleted from `origin` |
| 18:0x | Sanitised branches pushed; blob confirmed **still publicly fetchable by SHA** |

Public exposure window before branch deletion: roughly **80 minutes**.

## What was exposed

Commit `fb1247e172e03f226add6eaf3a60300076bc7571`, file `.env_prod` (1781 bytes).

Live values, in rotation priority order:

- [ ] **`APP_KEY`** — signs sessions and signed URLs. The `verification.verify`
      route uses `signed` middleware, so this key forges valid email-verification
      links and session cookies.
- [ ] **`IMAP_PASSWORD`** (+ `IMAP_USERNAME`, `IMAP_HOST`) — read access to the
      application mailbox. Password-reset links arrive there.
- [ ] **`MAIL_PASSWORD`** (+ `MAIL_USERNAME`, `MAIL_HOST`) — send-as. Enables
      phishing from the real address.
- [ ] **`DB_PASSWORD`** (+ `DB_USERNAME`, `DB_DATABASE`) — `DB_HOST` appears to be
      `127.0.0.1`, so *probably* not reachable off-host. This is inferred from the
      value's length, not verified. Rotate regardless.
- [ ] **`TURNSTILE_SECRET_KEY`** — Cloudflare Turnstile server key; allows captcha
      bypass on registration.
- [ ] A **Gmail app password** present in a commented-out `MAIL_PASSWORD` line.
      Being commented out does not make it private.

`AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY` were empty. `REDIS_PASSWORD` was null.

### Credential reuse — treat as its own finding

`DB_PASSWORD` and `MAIL_PASSWORD` were **the same string**. Anywhere else that
string is used — personal accounts included — must be rotated too. One leak,
every account sharing it.

## Why deletion did not fix this

After both branches were deleted from `origin`, an **anonymous, unauthenticated**
request still returned the file:

    api.github.com/repos/samakatuwid00/eduleave/commits/fb1247e…            200
    api.github.com/repos/samakatuwid00/eduleave/contents/.env_prod?ref=…    200
    raw.githubusercontent.com/samakatuwid00/eduleave/fb1247e…/.env_prod     200

GitHub keeps unreferenced commits reachable by SHA. Branch deletion removed the
file from *browsing*, not from *retrieval*. The SHA was published through
GitHub's public events feed and GH Archive when the branch was pushed, so it is
not secret.

Deleting the whole repository would not have fixed it either. The exposure has
already happened; GitGuardian detecting it proves at least one automated scanner
pulled it. **Rotation is the fix. Everything else is cleanup.**

## Done already

- [x] Both contaminated branches deleted from public `origin`
- [x] Work preserved on sanitised branches with `.env_prod` stripped:
      `clean/get-remarks-scoping-and-xss` (`dfefe9a`),
      `clean/store-card-info-table` (`0a8de59`)
- [x] Local backup tags of the originals: `backup/leaked-get-remarks`,
      `backup/leaked-store-card` (never pushed — delete once rotation is done)
- [x] `.gitignore` already covers `.env_*` (added in `26af4f1`), so the file
      cannot be re-added by `git add -A`

## Still to do

- [ ] **Rotate every credential above.** Nothing else matters until this is done.
- [ ] Request a GitHub Support purge (text below)
- [ ] Delete the local backup tags:
      `git tag -d backup/leaked-get-remarks backup/leaked-store-card`
- [ ] Delete this file once complete
- [ ] Review for unauthorised access during the window: mailbox sent-items and
      login history, DB access logs, any unexpected password-reset or
      verification traffic

### Rotating APP_KEY

Safe here: no `Crypt::`, `encryptString`, or `encrypted` casts exist anywhere in
`app/` or `database/`, so no stored data becomes undecryptable. The only effect
is that every active session is invalidated — all users are logged out.

    php artisan key:generate --show

Take the printed value and set it in the production environment. Do not commit it.

## GitHub Support request

Open at https://support.github.com/request — choose the repository, and send:

> Subject: Request to purge cached views of unreachable commits containing leaked credentials
>
> Repository: samakatuwid00/eduleave (public)
>
> A file containing production credentials (`.env_prod`) was accidentally
> committed and pushed. I have deleted the two branches that referenced these
> commits, but the commits and the file remain publicly retrievable by SHA via
> the API and raw.githubusercontent.com.
>
> Please permanently purge the cached views and any references to these commits:
>
>   fb1247e172e03f226add6eaf3a60300076bc7571
>   f0993500aac7029a275ca839d60878a9a20c4752
>
> The affected file is `.env_prod`. The repository has no forks. All exposed
> credentials are being rotated.
>
> Thank you.

The repository has **0 forks**, which is why this is a simple purge — no fork
network inherited the objects.
