# 19 — Security, Deployment and Operations

This is the project-specific operations checklist. The specification baseline is
`docs/10_SECURITY_PRIVACY.md` and `docs/13_DEVOPS_RELEASE_RUNBOOK.md`.

## 1. Runtime shape

- One Laravel application (Inertia web + small public JSON API).
- One PostgreSQL database; `btree_gist` is required for the booking exclusion
  constraint.
- One queue worker for outbox/background work.
- One scheduler for `outbox:process` (and future scheduled tasks).
- External links are used for deliverables; no object storage is required for the
  MVP.

## 2. Environment variables

Copy `.env.example`; never commit `.env` or real credentials. Required for a
working deployment:

| Variable | Notes |
|---|---|
| `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | Standard Laravel settings |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | PostgreSQL |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` is the default baseline; use managed services if available |
| `MAIL_*` | `log` locally; configure a real provider before inviting customers |
| `APP_LOCALE=id`, `APP_FAKER_LOCALE=id_ID` | Indonesian UI defaults |
| `VITE_APP_NAME` | Frontend title |

No payment, WhatsApp, billing or calendar credentials are required in MVP. Do not
invent them. Add provider keys only when an adapter is selected and reviewed.

## 3. Local/production commands

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
npm ci
npm run build

php artisan queue:work --tries=3 --timeout=120
php artisan schedule:work   # or run schedule:run every minute via cron
```

Health check: `GET /up`.

## 4. Migrations

- Migrations are versioned and reviewed. The booking exclusion constraint is
  created only on PostgreSQL.
- Avoid editing applied migrations in shared environments. Add a new migration.
- Before a risky migration: take a backup, test on a recent staging snapshot, and
  prepare a forward fix/rollback note.
- `migrate:fresh` is for local/test/demo only; never run it against production.

## 5. Backup and restore

1. Enable automated PostgreSQL backups with encryption and restricted access.
2. Record retention and recovery-point objectives for the chosen host; do not
   promise an SLA until a restore test has been performed.
3. Test restore quarterly and before a paid launch:

```bash
# Example; replace host, user and filenames.
pg_dump -Fc -h "$DB_HOST" -U "$DB_USERNAME" "$DB_DATABASE" > ronce.dump
pg_restore --clean --if-exists -h "$DB_HOST" -U "$DB_USERNAME" -d "$DB_DATABASE" ronce.dump
```

4. After restore, run smoke checks: login, workspace switch, public request,
quotation acceptance, booking confirmation, invoice/payment, customer hub.
5. Outbox rows are part of the database; do not drop them during restore.

## 6. Observability

Minimum signals:

- Laravel log error rate and unhandled exceptions.
- HTTP latency by route (especially public request and console list pages).
- PostgreSQL slow queries/connections.
- Queue depth and failed jobs.
- Outbox `PENDING` count and failure/attempt count.
- Booking conflict responses (slot unavailable).
- 401/403 rate; cross-tenant 404s are intentional but a spike is worth review.
- Subscription limit denials.

Use a request/correlation id in logs. Never log passwords, OTPs, raw access
tokens, provider secrets, full payment credentials, or unnecessary personal data.
The guest access token is stored only as a SHA-256 hash in the database.

## 7. Security checklist before real customer data

- [ ] Cross-tenant negative tests pass (see `TenantIsolationTest`).
- [ ] Staff/freelancer assignment and revocation tests pass.
- [ ] Customer A/B booking isolation and internal-note leak tests pass.
- [ ] Public rate limiting verified in the target environment.
- [ ] Backup restore tested successfully.
- [ ] HTTPS, secure cookies, trusted proxies, session lifetime configured.
- [ ] Error monitoring and a support contact configured.
- [ ] Terms/privacy notice reviewed for the actual controller/processor model.
- [ ] Data retention and customer access/deletion workflow agreed (P1).
- [ ] Subprocessors (hosting, email, messaging, payments) reviewed.
- [ ] Secret manager/rotation and least-privilege database/queue credentials.
- [ ] No real credentials in `.env.example`, git history, logs or screenshots.

## 8. Logging and privacy cautions

- Public request payloads can contain personal data. Avoid dumping request bodies
  in production logs.
- The outbox stores minimal payloads and a recipient email. Treat it as personal
  data with retention rules.
- Activity logs include actor names and safe metadata; do not add free-form
  private notes or secrets to metadata.
- Customer Hub payload construction is centralized in `CustomerViewService`; add
  new fields there only after a visibility review.

## 9. Incident / rollback

- SEV-1: suspected cross-tenant exposure, financial integrity issue, widespread
  outage. Contain, preserve evidence, notify per legal guidance, rotate secrets if
  needed.
- Prefer code rollback or forward fix; do not blindly roll back destructive data
  migrations. Keep backups and verify domain consistency after recovery.
- Disable an integration through configuration rather than deleting domain data.
- Preserve append-oriented financial records; corrections use refunds/adjustments.

## 10. Subscription and entitlement notes

- Plans and limits live in `config/workspace.php`.
- Entitlements are checked in services/controllers, not only hidden in React.
- Downgrade never deletes historical records.
- Manual plan changes are owner-only and auditable; no provider is faked.
