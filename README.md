# RONCE

**Service Business OS** — an open-source, multi-tenant SaaS for service businesses.

RONCE runs the whole job for a service business in one place: the public booking
page a customer lands on, the quotation they accept, the booking you confirm, the
job your team executes, and the payments you collect. It was built for creative
studios (photography, video, event and production) but the domain is generic
enough for any appointment- or project-based service business.

<p align="left">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="React" src="https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black">
  <img alt="TypeScript" src="https://img.shields.io/badge/TypeScript-5-3178C6?logo=typescript&logoColor=white">
  <img alt="PostgreSQL" src="https://img.shields.io/badge/PostgreSQL-18-4169E1?logo=postgresql&logoColor=white">
  <img alt="License" src="https://img.shields.io/badge/license-MIT-green">
</p>

---

## Table of contents

- [Why this exists](#why-this-exists)
- [Features](#features)
- [Screens](#screens)
- [Tech stack](#tech-stack)
- [Requirements](#requirements)
- [Installation](#installation)
- [Demo accounts](#demo-accounts)
- [Configuration](#configuration)
- [Common commands](#common-commands)
- [Project structure](#project-structure)
- [Domain model](#domain-model)
- [Roles and permissions](#roles-and-permissions)
- [Money and time](#money-and-time)
- [Testing](#testing)
- [Production deployment](#production-deployment)
- [Security notes](#security-notes)
- [Known limitations](#known-limitations)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)
- [Acknowledgements](#acknowledgements)

---

## Why this exists

Most service businesses stitch together a booking form, a spreadsheet, WhatsApp,
and a folder of invoices. The booking form does not know about the quotation, the
quotation does not know about the job, and nobody knows whether the deposit
actually arrived.

RONCE models those as separate, explicit records that reference each other:

- a **booking** is a reservation commitment;
- a **job** is the operational work;
- an **invoice** is the money owed.

They are deliberately _not_ the same status field. A job can be delivered before
the invoice is paid, and paying an invoice does not change the job. That
separation is the core design decision, and it is what makes the reporting
trustworthy.

## Features

### Public booking (no account required)

- Three booking models, chosen per service:
    - **Appointment** — real time slots generated from weekly availability, with
      lead time, booking horizon, buffers and server-side revalidation.
    - **Event / date** — a date range, location, guest count and free-form brief;
      stays pending until the business confirms.
    - **Project / quote** — a brief and budget that becomes a versioned quotation.
- Guest checkout with a secure, expiring access link (no forced registration).
- Idempotent submissions — a double click cannot create two bookings.
- Honeypot field and per-IP + per-workspace rate limiting.
- PostgreSQL exclusion constraint as the final guard against double booking.

### Business console

- **Dashboard** — what needs review, upcoming bookings, active jobs, outstanding
  balance, plan usage, recent activity.
- **Inbox** — every inquiry from every channel in one list.
- **Bookings** — confirm, reject, reschedule (with reason and history), cancel.
- **Calendar** — month view of pending and confirmed bookings.
- **Jobs** — created from a confirmed booking; checklist tasks, status machine,
  team assignment, external delivery links, internal and customer notes.
- **Customers** — workspace-scoped profiles with internal notes.
- **Quotations** — versioned drafts, line items, discount, deposit, validity,
  secure send link, immutable accepted snapshot.
- **Invoices** — draft, payment schedules, issue, void; derived payment state.
- **Payments** — manual recording, verification, rejection, refunds.
- **Services** — catalog with packages, add-ons, custom form fields, weekly
  availability and per-service policy text.
- **Team** — invitations, roles, removal.
- **Reports** — confirmed booking value, issued invoice value, verified payments,
  outstanding balance, jobs by status.

### Customer hub

- Optional free customer account with a separate auth guard from staff.
- Claim a guest booking using the secure access link (email match alone is never
  enough).
- See only your own linked bookings, across multiple businesses.
- Customer-safe payloads: internal notes, costs and private links are never sent
  to the browser.

### Platform

- Multi-tenant by URL (`/w/{workspace-slug}`) with server-side membership
  resolution on every request.
- Capability-based authorization; the UI hides actions but the server decides.
- Activity log on membership, service, inquiry, quotation, booking, job, invoice,
  payment and customer-link actions.
- Transactional outbox for notifications, with retry and backoff.
- Subscription plans with server-enforced service and member limits.

## Screens

Run the app and seed the demo workspace to see everything with realistic data.
The surfaces are:

| Surface                       | Route                        | Who                     |
| ----------------------------- | ---------------------------- | ----------------------- |
| Landing page                  | `/`                          | Public                  |
| Public business page          | `/b/{workspace}`             | Public / guest          |
| Public service + booking form | `/b/{workspace}/s/{service}` | Public / guest          |
| Guest access link             | `/access/{token}`            | Guest (token holder)    |
| Staff auth                    | `/login`, `/register`        | Staff                   |
| Workspace chooser             | `/workspaces`                | Any authenticated staff |
| Business console              | `/w/{workspace}/*`           | Workspace members       |
| Customer auth + hub           | `/customer/*`                | Customer account        |

The console has twelve pages: dashboard, inbox, bookings, calendar, jobs,
customers, quotations, invoices, payments, services, team and reports.

## Tech stack

| Layer           | Choice                                                       |
| --------------- | ------------------------------------------------------------ |
| Language        | PHP 8.3+ (developed on 8.5)                                  |
| Framework       | Laravel 13                                                   |
| Database        | PostgreSQL 18 (required — see [Requirements](#requirements)) |
| Frontend        | Inertia.js 3 + React 19 + TypeScript 5                       |
| Styling         | Tailwind CSS 4, shadcn-style components on Radix primitives  |
| Auth            | Laravel Fortify (staff) + a separate `customer` guard        |
| Build           | Vite (via `vite-plus`)                                       |
| Tests           | Pest 5                                                       |
| Static analysis | Larastan (PHPStan level 7)                                   |
| Formatting      | Pint (PHP), `vp check` (JS/TS)                               |

The application is a **modular monolith**. React is a presentation layer only;
domain rules, authorization, money arithmetic and state transitions live in
Laravel services and policies.

## Requirements

- **PHP 8.3+** with `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `gd` or `imagick`
- **Composer 2**
- **Node 22+** and npm
- **PostgreSQL 18** — the schema relies on `btree_gist` and an `EXCLUDE`
  constraint, so SQLite will not work
- Optional: [Laravel Herd](https://herd.laravel.com) for a zero-config local stack

## Installation

### 1. Clone and install dependencies

```bash
git clone https://github.com/rizkirmdhnnn/ronce.git
cd ronce

composer install
npm install
```

### 2. Create the environment file

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Create the databases

The `btree_gist` extension is **required** — it powers the booking overlap
constraint. Create it in both the app and test databases.

```bash
# Adjust -U/-h to match your PostgreSQL setup.
createdb -h 127.0.0.1 -U postgres ronce
createdb -h 127.0.0.1 -U postgres ronce_test

psql -h 127.0.0.1 -U postgres -d ronce      -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"
psql -h 127.0.0.1 -U postgres -d ronce_test -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"
```

If you use Herd, the default superuser is `root` with no password:

```bash
psql -h 127.0.0.1 -U root -d postgres -c "CREATE DATABASE ronce;"
psql -h 127.0.0.1 -U root -d postgres -c "CREATE DATABASE ronce_test;"
```

### 4. Migrate and seed

```bash
php artisan migrate --seed
```

The seeder creates a demo workspace with three published services, sample
bookings, a quotation and a partially paid invoice — enough to click through
every screen.

### 5. Build the frontend

```bash
npm run build
```

### 6. Run it

```bash
composer run dev
```

This starts the PHP server, Vite, a queue listener and log tailing in one
terminal. If you prefer separate terminals:

```bash
php artisan serve     # http://localhost:8000
npm run dev           # Vite dev server
php artisan queue:listen
```

Open <http://localhost:8000>.

> **Using a custom hostname?** If you serve the app from something other than
> `localhost` (for example `http://ronce.test` via Herd), make sure it is plain
> HTTP or real HTTPS. Browser APIs that require a _secure context_ — such as
> `crypto.randomUUID` and `navigator.clipboard` — are unavailable on a plain-HTTP
> custom hostname. RONCE falls back gracefully, but HTTPS is recommended.

## Demo accounts

All demo accounts use the password **`password`**. They exist **only** in local
and testing environments — the seeder refuses to run when `APP_ENV=production`.

| Role             | Email                   |
| ---------------- | ----------------------- |
| Owner            | `owner@ronce.test`      |
| Admin            | `admin@ronce.test`      |
| Manager          | `manager@ronce.test`    |
| Finance          | `finance@ronce.test`    |
| Staff            | `staff@ronce.test`      |
| Freelancer       | `freelancer@ronce.test` |
| Customer account | `customer@example.test` |

Useful URLs after seeding:

- Public booking page — `/b/ronce-studio`
- Business console — `/w/ronce-studio/dashboard`
- Customer hub — `/customer/login`

## Configuration

Everything lives in `.env`. The values that matter beyond the Laravel defaults:

| Variable                | Notes                                                                                                                                   |
| ----------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| `APP_ENV`               | `local` for development. Must be `production` in production — it also enables the strong password policy and disables the demo seeder.  |
| `APP_DEBUG`             | `true` locally. **Never** `true` in production: it exposes stack traces and env values, and registers an unauthenticated logging route. |
| `APP_URL`               | Full origin, used for links in emails and secure access URLs.                                                                           |
| `DB_*`                  | PostgreSQL connection. `ronce` for the app, `ronce_test` for tests.                                                                     |
| `SESSION_DRIVER`        | `database` by default.                                                                                                                  |
| `CACHE_STORE`           | `database` by default. Rate limiting uses this store.                                                                                   |
| `QUEUE_CONNECTION`      | `database` by default; the outbox worker reads from it.                                                                                 |
| `MAIL_MAILER`           | `log` locally. Configure a real provider before inviting customers.                                                                     |
| `SESSION_SECURE_COOKIE` | Set to `true` when serving over HTTPS.                                                                                                  |

Optional provider adapters (payment gateway, WhatsApp) are listed but commented
out in `.env.example`. No provider is wired in this release; manual payment
recording works without one.

## Common commands

```bash
# Development
composer run dev                  # server + vite + queue + logs
php artisan serve                 # backend only
npm run dev                       # frontend only

# Database
php artisan migrate               # run migrations
php artisan migrate:fresh --seed  # rebuild local data (destructive)
php artisan db:seed               # reseed without dropping tables

# Tests and quality
php artisan test --compact        # full suite
vendor/bin/pest tests/Feature/PublicBookingTest.php
vendor/bin/pint --dirty           # format changed PHP files
vendor/bin/phpstan analyse        # static analysis (level 7)
npm run check                     # lint + format check (JS/TS)
npm run types:check               # TypeScript
composer ci:check                 # everything above, as CI runs it

# Frontend build
npm run build                     # production build
npm run build:ssr                 # with SSR bundle

# Operations
php artisan outbox:process        # flush pending notifications
php artisan schedule:work         # run the scheduler locally
```

## Project structure

```
app/
├── Console/Commands/       # outbox:process
├── Enums/                  # booking, job, invoice, payment, role statuses
├── Http/
│   ├── Controllers/        # thin transport layer (Inertia + small JSON API)
│   └── Middleware/         # ResolveWorkspace, HandleInertiaRequests, security headers
├── Models/                 # Eloquent entities
├── Policies/               # record-level authorization
├── Providers/
└── Services/               # domain logic: availability, booking, quotation,
                            # invoice, payment, job, outbox, sequence, permissions

database/
├── factories/
├── migrations/             # schema, incl. the booking EXCLUDE constraint
└── seeders/                # demo workspace

resources/js/
├── components/             # UI primitives and app chrome (sidebar, panels)
├── hooks/
├── layouts/                # app, auth, public, customer
├── lib/                    # formatters, helpers
├── pages/                  # Inertia pages
│   ├── access/             # guest secure-link view
│   ├── auth/               # staff auth
│   ├── customer/           # customer hub + auth
│   ├── public/             # public booking pages
│   └── workspace/          # business console
└── routes/, actions/       # generated by Laravel Wayfinder (not committed)

routes/
├── web.php                 # public, customer, console, JSON API
├── settings.php
└── console.php             # scheduler

tests/
├── Feature/                # behaviour tests, run against PostgreSQL
└── Unit/
```

## Domain model

### Booking lifecycle

```
PENDING_REVIEW ──▶ CONFIRMED ──▶ COMPLETED
      │                │
      ├──▶ REJECTED    ├──▶ RESCHEDULE_REQUESTED ──▶ CONFIRMED
      └──▶ CANCELLED   └──▶ CANCELLED
```

Only `CONFIRMED` bookings consume appointment capacity.

### Quotation lifecycle

```
DRAFT ──▶ SENT ──▶ VIEWED ──▶ ACCEPTED
  │        │         │
  │        └─────────┴──▶ DECLINED / EXPIRED
  └──▶ SUPERSEDED (when a newer version is sent)
```

Acceptance stores an immutable snapshot of the version that was accepted.

### Job lifecycle

```
NOT_STARTED ──▶ PREPARATION ──▶ IN_PROGRESS ──▶ IN_REVIEW ──▶ DELIVERED ──▶ COMPLETED
                     │              │              │
                     └──────────────┴──────────────┴──▶ ON_HOLD / CANCELLED
```

### Invoice and payment

Invoice **document** status is `DRAFT → ISSUED → VOID`.

Payment **state** is derived, never set by hand:

```
paid_minor = sum(confirmed allocations) − refunds
```

Which yields `DRAFT`, `ISSUED`, `PARTIALLY_PAID`, `PAID`, `OVERDUE`,
`PARTIALLY_REFUNDED` or `REFUNDED`. A recorded payment does not change the
balance until it is verified.

## Roles and permissions

Roles are mapped to capabilities in `config/workspace.php`; `OWNER` receives `*`.
The server is authoritative — the UI only hides what you cannot do.

| Capability area    | Owner |  Admin  | Manager | Finance |  Staff   | Freelancer |
| ------------------ | :---: | :-----: | :-----: | :-----: | :------: | :--------: |
| Workspace settings |   ✓   | partial |    —    |    —    |    —     |     —      |
| Subscription       |   ✓   |    —    |    —    |    —    |    —     |     —      |
| Manage members     |   ✓   |    ✓    |    —    |    —    |    —     |     —      |
| Services           |   ✓   |    ✓    |    ✓    |    —    |    —     |     —      |
| Inquiries          |   ✓   |    ✓    |    ✓    |  read   |    —     |     —      |
| Bookings           |   ✓   |    ✓    |    ✓    |  read   |    —     |     —      |
| Jobs               |   ✓   |    ✓    |    ✓    |  read   | assigned |  assigned  |
| Assign team        |   ✓   |    ✓    |    ✓    |    —    |    —     |     —      |
| Invoices           |   ✓   |    ✓    |  read   |    ✓    |    —     |     —      |
| Verify payments    |   ✓   |    ✓    |    —    |    ✓    |    —     |     —      |
| Reports            |   ✓   |    ✓    |    ✓    |    ✓    |    —     |     —      |

Staff and freelancers only see jobs they are assigned to, and lose access the
moment an assignment is removed.

## Money and time

- Amounts are stored as **integer minor units** (`*_minor` columns) with an
  explicit currency per record. No floats in domain code.
- Formatting uses `id-ID`: `Rp1.250.000`.
- Timestamps are stored in **UTC**. Each workspace has a timezone that drives
  slot generation and display.
- Bookings keep both the UTC instant (`start_at`/`end_at`) and the business-local
  intent (`local_date`, `local_start_time`, `local_end_time`, `timezone`).

## Testing

Tests run against **PostgreSQL**, not SQLite, so row locking and the booking
exclusion constraint are actually exercised.

```bash
# Create the test database and extension once
createdb -h 127.0.0.1 -U postgres ronce_test
psql -h 127.0.0.1 -U postgres -d ronce_test -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"

php artisan test --compact
```

The suite covers, among other things:

- registration, login, workspace creation, multi-workspace switching;
- cross-tenant read, update and delete denial;
- staff/freelancer assignment scoping and immediate revocation;
- published vs unpublished public visibility;
- guest requests for all three booking models;
- slot availability, invalid/past slots, sequential conflicts and the DB-level
  exclusion constraint;
- quotation versioning, supersession and snapshot immutability;
- booking → job creation and the full status machine;
- invoice schedules, partial/full/rejected payments, refunds, derived state;
- customer claim with verified account plus secure token;
- Customer A cannot read Customer B's booking;
- customer payloads never contain internal notes or private links;
- sequence allocation never colliding with seeded references.

## Production deployment

### Environment

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
```

### Release steps

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force          # do NOT pass --seed
php artisan config:cache
php artisan route:cache
php artisan view:cache
npm ci
npm run build
```

### Long-running processes

Two processes must be supervised (systemd, Supervisor, or your platform's
equivalent):

```bash
php artisan queue:work --tries=3 --timeout=120
```

And a cron entry for the scheduler:

```cron
* * * * * cd /path/to/ronce && php artisan schedule:run >> /dev/null 2>&1
```

The scheduler flushes the notification outbox every minute. Without it, emails
never leave the queue.

### Health check

`GET /up` returns `200` when the application boots.

### Backups

Back up PostgreSQL on a schedule and **test a restore** before you rely on it.
The outbox table is part of the database — do not drop it during a restore.

## Security notes

- Every console route resolves the workspace from `/w/{slug}` and validates an
  active membership server-side. The slug is a lookup key, never a grant.
- Nested resources are looked up through workspace-scoped relationships, so a
  cross-tenant id returns **404**, not 403, to avoid disclosing existence.
- Guest access uses 64-character random tokens; only SHA-256 hashes are stored,
  and tokens expire (14 days by default).
- Customer hub queries always start from the authenticated account id. A matching
  email alone never links a booking.
- Payment status is derived; it cannot be set with a boolean.
- Guest and customer routes send `Referrer-Policy: no-referrer` and
  `Cache-Control: no-store, private`.

**Before exposing this to real users, make sure you have set:**

- `APP_ENV=production` and `APP_DEBUG=false`
- `APP_KEY` generated and kept secret
- HTTPS with `SESSION_SECURE_COOKIE=true`
- a real mail provider — `MAIL_MAILER=log` writes verification links to a file
- automated database backups with a tested restore

## Known limitations

These are deliberate scope decisions for this release, not bugs:

- **No payment gateway.** Payments are recorded manually and verified by staff.
  No provider is selected or faked.
- **No SaaS billing.** Subscription plans are changed manually by the owner; there
  is no automatic charging.
- **No email or WhatsApp provider wired.** Mail goes through Laravel's mailer;
  local development uses the `log` driver. WhatsApp is not integrated.
- **No file uploads or media hosting.** Job deliverables are external links.
- **No database row-level security.** Tenant isolation is enforced in the
  application and covered by negative tests.
- **Appointment capacity is workspace-wide.** There is no per-resource scheduler
  yet, so two confirmed appointments in the same workspace cannot overlap.
- **Pending bookings do not reserve a slot.** Only confirmation consumes capacity;
  the first confirm wins and later ones get a clear conflict message.
- **The public JSON API is read-mostly.** `GET` endpoints for availability and
  guest access work. The `POST` request endpoint currently sits in the session
  middleware group, so it expects a browser session and CSRF token rather than a
  bare API client.
- **No customer privacy self-service.** Data export and deletion requests are a
  planned feature.
- **No browser E2E suite committed.** Coverage is feature tests plus manual
  browser validation.

## Roadmap

Roughly in order of value:

1. Payment gateway adapter with webhook verification, reconciliation and refunds.
2. Transactional email provider plus delivery monitoring for the outbox.
3. Customer data export / deletion workflow (privacy compliance).
4. Per-resource scheduling (staff, room, equipment) instead of workspace-wide
   capacity.
5. Browser E2E tests for the three booking models, quotation acceptance and
   payment verification.
6. Public API hardening: stateless write endpoint with its own rate limit.
7. SaaS subscription billing, once a provider and pricing model are settled.

## Contributing

Contributions are welcome — issues, documentation fixes, and pull requests.

1. Fork the repository and create a branch: `git checkout -b feat/your-feature`.
2. Follow the existing conventions. Sibling files are the reference.
3. Add or update tests for behaviour changes. Pure copy and styling changes do
   not need new tests.
4. Run the full gate before pushing:

    ```bash
    composer ci:check
    ```

    This runs Pint, PHPStan, Pest, and the frontend lint and type checks.

5. Open a pull request describing **what** changed and **why**, and note anything
   you deliberately did not do.

### Code conventions

- PHP: PSR-12 via Pint, strict types where the file already uses them, explicit
  return types, constructor property promotion, PHPDoc over inline comments.
- TypeScript: functional components, `useForm` from Inertia for forms, no
  business logic in components — it belongs in a Laravel service.
- Money: never introduce floats. Use `*_minor` integers.
- Authorization: always enforce on the server. Hiding a button is not a guard.

### Reporting bugs

Please include the PHP and PostgreSQL versions, steps to reproduce, what you
expected, and what happened. If it is a UI issue, a screenshot helps. For
security vulnerabilities, do not open a public issue — contact the maintainers
privately first.

## License

Released under the [MIT License](LICENSE). You are free to use, modify and
distribute this software, including commercially, provided the copyright notice
and permission notice are retained.

The RONCE name and logo are **not** covered by the MIT license. If you deploy
this for your own business, replace the branding with your own.

## Acknowledgements

Built on the shoulders of [Laravel](https://laravel.com),
[Inertia.js](https://inertiajs.com), [React](https://react.dev),
[Tailwind CSS](https://tailwindcss.com), [Radix UI](https://www.radix-ui.com),
and [Pest](https://pestphp.com). Thanks to the maintainers of those projects.
