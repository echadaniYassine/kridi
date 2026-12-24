# Kridi security audit

Last audit: 23 December 2026, branch `feat/v3-real`. Everything below was checked by hand and,
where possible, is locked in by an automated test (`php artisan test`).

## Production settings (alwaysdata `.env`)

| Setting | Value | Why |
|---|---|---|
| `APP_ENV` | `production` | turns on the production guards below |
| `APP_DEBUG` | `false` | no stack traces to visitors. If it is left `true`, the app forces it off and logs a warning |
| `APP_URL` | `https://kridi.alwaysdata.net` | links and redirects always use HTTPS |
| `SESSION_SECURE_COOKIE` | `true` | the session cookie is never sent over plain HTTP |
| `SESSION_DRIVER` | `database` | sessions can be closed per user (used by the team password reset) |
| `LOG_LEVEL` | `warning` | logs stay small on the free plan |

Secrets (`APP_KEY`, database password, mail password) live only in `.env` on the server.
`.env` is in `.gitignore` and has never been committed.

## What was checked

| Area | Status | How |
|---|---|---|
| Secrets in code and git history | ✅ none | `gitleaks git .` on all commits: no leaks. The only hits were fake passwords in `tests/`, allow-listed in `.gitleaks.toml` |
| Data of one shop seen by another | ✅ blocked | `BelongsToShop` global scope on every shop table + policies; tests open another shop's client, statement, receipt, member and reminder and get 404 |
| Authorization (who may do what) | ✅ | Policies and `Permission` checks on each action; owner-only: team, unlock, password reset; permissions per member; one platform admin (`ADMIN_EMAIL`), no command or page can create another. Tested per role |
| Authentication | ✅ | Fortify, login limited to 5 tries/min per email+IP, disabled cashiers can't log in. There is no two-step login (removed at the owner's request): use a long, unique admin password |
| Unused auth routes | ✅ removed | Fortify profile/password routes and passkeys were on but unused: turned off (`SecurityTest`) |
| Form input | ✅ | Every form goes through a Form Request or `validate()`: types, lengths, enums, phone digits, money as decimal. Names/addresses are trimmed and spaces normalized |
| XSS | ✅ | Blade `{{ }}` escapes everything. A strict **Content-Security-Policy** with a per-request nonce means injected `<script>` never runs; inline `onclick`/`onsubmit` were removed |
| CSRF | ✅ | Laravel CSRF on every POST/PUT/PATCH/DELETE |
| Rate limiting | ✅ | Login 5/min · sign-up 5/hour · reset link 5/15 min · reset 10/15 min · reminders 30/min · public statement link 30/min |
| CORS | ✅ closed | No cross-site API today. The sync API (step 5) uses tokens and only our own origin |
| Security headers | ✅ | CSP, `X-Frame-Options: DENY`, `frame-ancestors 'none'`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, HSTS in production |
| Debug mode | ✅ | Forced off in production (`SecurityTest`) |
| Passwords | ✅ | Hashed (bcrypt), at least 8 characters with letters and numbers; changing a cashier's password closes their sessions |
| Public links | ✅ | Statement link: 40 random characters, expires after 7 days, can be revoked, `noindex`, `no-referrer` |
| Files | ✅ | No public uploads. Receipts and statements are generated on request after an authorization check; backups are in `storage/app/private` (mode 600) |
| Dependencies | ✅ | `composer audit`: 44 advisories in 12 packages → **0** after updating. `npm audit`: 0. Removed `laravel-lang/common` (only used once to publish the language files) |
| Database backup | ✅ | `php artisan kridi:backup`: gzipped `mysqldump` (password through the environment, not the command line), keeps 14 copies. Tested on MariaDB |
| Money | ✅ | `decimal(12,2)` in the database, integer cents in calculations, never floats |
| Deletes | ✅ | Clients, operations and receipts are soft-deleted; every change is in the activity log with who did it |

## Code structure (SOLID)

- **Single responsibility:** the credit rules live in one class (`App\Support\CreditCycle`), the status shown on screen in `CreditStatus`, the receipts in `MonthlyReceipts`, PDFs in `Pdf`. Controllers only check access, validate and call them.
- **Open/closed:** new shop types, statuses or PDF languages are added in an enum or a constant, not by editing the controllers.
- **Dependency direction:** views and controllers depend on these small services; the services don't know about HTTP.
- Each rule has its own tests (`CreditRulesTest`, `ReceiptTest`, `SecurityTest`, …).

## Routine

- Before each deploy: `composer audit`, `npm audit`, `php artisan test`, `gitleaks git .`
- Daily: `php artisan kridi:backup` (alwaysdata scheduled task). Once a month, download one copy and test a restore.
- If a secret ever leaks: rotate it at once (new `APP_KEY` logs everyone out; change the DB password in alwaysdata).

## Reporting a problem

Write to the shop owner who runs this instance. Please don't open a public issue for a security problem.

## Offline use (PWA)

- The service worker (`public/sw.js`) caches only the CSS/JS/fonts and the `/offline` page, which is shown at any address when there is no network.
- The shop's clients, balances and history are kept in the browser (localStorage) under the logged-in user's id, not encrypted. Deleted on logout and when another user logs in on the same browser.
- Offline items are sent to `POST /sync` with the session cookie and CSRF token. Each has a uuid, and the server checks every rule again.
- Unpaid shops: the server blocks every page; offline, the phone locks itself from the stored "paid until" date and detects a clock moved back. Someone technical can edit the browser's storage, but nothing they type after the end date is accepted by the server.

## Connection log

- For each user the admin sees IP address, browser and first/last connection, kept 90 days. This is personal data (Moroccan law 09-08): tell the shops.
