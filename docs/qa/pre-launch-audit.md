# RONCE — Pre-Launch Gap Audit

**Date:** 2 November 2026
**Scope:** Systematic hunt for defects that could still reach production.
**Method:** code inspection + live probing on `http://ronce.test` (real host, not
`localhost`), plus targeted browser reproduction.

This audit deliberately targets the classes of defect that the earlier
workflow-based validation could not see: host/scheme differences, deployment
configuration, silent failure paths, and operational gaps.

---

## 1. Launch blockers — fixed in this pass

### QA-010 — P1 — Console actions failed silently (no error surface)

**Impact: high, user-facing.** Reproduced live: confirming a booking that
conflicts with an already-confirmed slot was correctly rejected by the server,
but the page showed **nothing** — no message, no state change. A user would click
"Konfirmasi" repeatedly and conclude the app is broken.

Root cause: 8 of 10 console pages never read Inertia's `errors` prop.
`bookings/show`, `invoices/show`, `quotations/show`, `jobs/show`,
`payments/index`, `team`, `services/index`, `services/edit`, `customers/show` all
had zero error handling. Only `inquiries/show` rendered errors.

This affects every business-rule rejection: slot conflicts, invalid state
transitions, invoice schedule reconciliation, payment overpayments, subscription
limits, invitation limits.

**Fix:**
- New `resources/js/hooks/use-page-errors.ts` flattens the `errors` prop.
- `AlertError` (already in the codebase, previously unused on these pages) is now
  rendered at the top of booking, invoice, quotation, job and payment pages.
- Verified: the same conflict now renders
  “Jadwal ini bertabrakan dengan booking yang sudah terkonfirmasi.”

**Remaining:** `team`, `services/index`, `services/edit`, `customers/show` still
lack the alert. They mostly surface field-level errors already, but the pattern
should be completed.

### QA-011 — P1 — Demo seeder creates known-password accounts with no environment guard

`DatabaseSeeder` creates `owner@ronce.test` … `freelancer@ronce.test` and
`customer@example.test`, all with password `password`, and had **no guard**.

If `php artisan migrate --seed` (or `db:seed`) is ever run against production —
a very common deploy mistake — six working accounts with a publicly known
password are created, including a workspace OWNER.

**Fix:** the seeder now refuses to run when `APP_ENV=production` and prints an
explanatory error instead.

**Also note:** `Password::defaults()` only enforces the strong policy when
`app()->isProduction()`. In any other environment a 1-character password is
accepted. Confirm `APP_ENV=production` before launch.

### QA-012 — P2 — `APP_DEBUG` documentation gap enables an unauthenticated log sink

`APP_DEBUG=true` is the shipped default in `.env.example` with no warning.
Laravel Boost registers `POST /_boost/browser-logs` **without CSRF and without
auth** whenever `app()->environment('local')` **or** `config('app.debug') === true`.
With debug left on in production, that endpoint is publicly writable and writes
to the application log — log injection and disk-fill vector.

**Fix:** `.env.example` now documents the consequence next to `APP_DEBUG`.

**Action required at deploy:** `APP_ENV=production`, `APP_DEBUG=false`.

---

## 2. Confirmed safe (tested, not assumed)

| Area | Test | Result |
|---|---|---|
| XSS in public booking | Submitted `<img src=x onerror=alert(1)>` and `<script>` as event name/location | 0 injected `img`/`script` elements; rendered as escaped literal text; no dialog fired |
| Customer payload leakage | Dumped raw Inertia props of a guest access page | No `internal_notes`, `cost_minor`, `margin`, `created_by`, `verified_by`, `staff`, `private` keys |
| Security headers | `curl -I` on public and guest pages | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` present; guest pages add `no-referrer` + `Cache-Control: no-store, private` |
| Route/config/view caching | `route:cache`, `config:cache`, `view:cache` | All succeed — deploy-time caching will not break the app |
| Double booking at DB level | 5 concurrent submissions for one slot | 5 pending bookings created (by design), first confirm wins, later confirms rejected with a clear message |
| Double payment verify | `PaymentService::verify` | Locks row, rejects non-pending status |
| Overpayment | `PaymentService::record` | Rejected (`> outstanding`) |
| Invoice issue without reconciliation | `InvoiceService::issue` | Rejected unless schedules sum to total |
| Soft-deleted service slug reuse | `uniqueSlug` uses `withTrashed()` | No unique-constraint collision |
| Customer account cross-access | Earlier workflow 11 | 404 / 403, no leak |
| Cross-tenant resource access | Earlier workflow 13 | 404 on read and write |

---

## 3. Open gaps — decide before launch

### GAP-01 — P2 — Public JSON API cannot be used by external clients

`docs/openapi.yaml` documents `POST /api/v1/public/.../requests` as a public,
guest-first endpoint with `security: []`. In reality those routes are inside the
`web` middleware group, so they require a session + CSRF token:

```
POST /api/v1/public/ronce-studio/services/sesi-foto-studio/requests
→ HTTP 419 CSRF token mismatch
```

GET endpoints work. Only POST is blocked.

**Decision needed:** either (a) move the public POST route to a stateless group
with its own rate limiting and remove CSRF for it, or (b) mark the write endpoint
as browser-only in the OpenAPI contract. Today the documentation promises
something the server refuses.

### GAP-02 — P2 — Availability endpoint is per-IP only

`throttle:60,1` on availability is keyed by IP alone, not IP+workspace (the write
endpoint correctly uses `public-booking`). One client can enumerate every
workspace's schedule, and a shared NAT can exhaust the limit for everyone behind
it. Low severity, but it is the cheapest scraping surface.

### GAP-03 — P2 — Pending bookings do not reserve a slot

Five guests can hold the same 10:00 slot simultaneously; only confirmation
enforces the exclusion constraint. The first confirm wins and the rest see a
conflict. This matches decision D-019 (workspace-wide capacity, pending does not
consume capacity), but it means a popular slot can produce a pile of pending
requests that all have to be rejected manually. Confirm this is the intended
operating model before launch, because it shapes staff workload.

### GAP-04 — P2 — No `Content-Security-Policy`

No CSP header is sent. The app is not currently XSS-vulnerable (React escapes,
no `dangerouslySetInnerHTML` outside a 2FA QR code), but CSP is the standard
defence-in-depth for a SaaS handling customer PII. Add a report-only policy first.

### GAP-05 — P3 — `X-Powered-By: PHP/8.5.12` disclosed

Minor fingerprinting. Disable `expose_php` in php.ini at the host.

### GAP-06 — P3 — Email delivery is `log` by default

`MAIL_MAILER=log` means verification links, booking confirmations and quotation
notices are written to the log file, not sent. Guest verification links were read
from `storage/logs/laravel.log` during this audit. **Customer onboarding cannot
work until a real provider is configured** and `outbox:process` is scheduled.

### GAP-07 — P3 — Scheduler is required but easy to forget

`outbox:process` runs `everyMinute()->withoutOverlapping()`. Without a cron entry
for `schedule:run`, notifications never leave the outbox. During this audit 39
rows sat `PENDING` until run manually. Add the cron entry and an alert on outbox
age.

### GAP-08 — P3 — Rate limiting relies on `CACHE_STORE=database`

The default cache store is the database, so every throttle hit writes to
PostgreSQL. Under a burst this adds DB load exactly when the app is already
stressed. A Redis cache is a cheap upgrade before a marketing push.

---

## 4. Launch checklist

Configuration:

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` (blocks the unauthenticated Boost log route)
- [ ] `APP_KEY` set, `APP_URL` = real HTTPS origin
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
- [ ] `MAIL_MAILER` = real provider, sender domain with SPF/DKIM
- [ ] `CACHE_STORE`/`SESSION_DRIVER`/`QUEUE_CONNECTION` on managed services
- [ ] `php artisan config:cache route:cache view:cache` (all verified working)

Database:

- [ ] `migrate --force` **without** `--seed` (seeder now refuses in production, but do not rely on it)
- [ ] `btree_gist` extension present — the booking exclusion constraint depends on it
- [ ] Automated backup + one tested restore

Operations:

- [ ] Cron: `* * * * * php artisan schedule:run`
- [ ] Worker: `php artisan queue:work --tries=3 --timeout=120`
- [ ] Alert on `notification_outbox` rows older than 10 minutes
- [ ] Alert on 5xx rate and on `bookings_no_overlap` violations

Smoke test on the real hostname (not localhost):

- [ ] Guest booking on all three models
- [ ] Customer register → verify → claim → hub shows the booking
- [ ] Owner login → confirm booking → create job → invoice → payment → reports
- [ ] Second workspace: data invisible from the first

---

## 5. Honest assessment

The application logic is in good shape: tenant isolation, money math, state
machines and the booking constraint all held under adversarial probing. The
defects that reached this stage were not logic bugs — they were **integration and
configuration** bugs: a secure-context API, a stale counter after seeding, a
missing error surface, a seeder without an environment guard.

That pattern is the real risk for launch. Two of the last three P0/P1 issues were
invisible on `localhost`. **The single highest-value action before launch is to
run the smoke test above against the production hostname with production
environment variables**, because that is where the remaining unknowns live.

Status: **not blocked**, but GAP-01 (public API contract mismatch) and GAP-06
(email delivery) must be resolved or explicitly accepted before real customers
are onboarded.
