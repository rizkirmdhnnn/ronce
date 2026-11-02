# RONCE — Service Business OS

RONCE is a multi-tenant SaaS for service businesses, starting with creative
service teams (photography, video, event and production studios). It connects
public booking requests, quotations, confirmations, job execution, team
assignment, manual payments and an optional customer hub in one workspace.

This repository contains the implemented MVP described in `docs/00`–`16`, with
the canonical implementation contract and decisions recorded in
[`docs/17_IMPLEMENTATION_CONTRACT.md`](docs/17_IMPLEMENTATION_CONTRACT.md) and
[`docs/adr/ADR-001-application-stack.md`](docs/adr/ADR-001-application-stack.md).

## Stack

- Laravel 13.39 / PHP 8.5
- PostgreSQL 18 (tests run against PostgreSQL, not SQLite)
- Inertia.js 3 + React 19 + TypeScript
- Tailwind CSS 4 and the existing shadcn-style component set
- Laravel Fortify (staff auth) plus a separate customer session guard
- Pest 5, Laravel Pint, Larastan, Vite+

The application is one modular monolith. React is a presentation layer; domain
rules, authorization, money calculations and state transitions live in Laravel
services and policies.

## Quick start

Prerequisites: PHP 8.5, Composer, Node 22+, PostgreSQL 18 (the repository was
developed with Laravel Herd).

```bash
composer install
cp .env.example .env
php artisan key:generate

# Create local databases (Herd PostgreSQL defaults shown).
psql -h 127.0.0.1 -U root -d postgres -c "CREATE DATABASE ronce;"
psql -h 127.0.0.1 -U root -d ronce -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"
psql -h 127.0.0.1 -U root -d postgres -c "CREATE DATABASE ronce_test;"
psql -h 127.0.0.1 -U root -d ronce_test -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"

php artisan migrate --seed
npm install
npm run build

composer run dev
```

`composer run dev` starts the Laravel development server, Vite and the
supporting processes. If you prefer separate terminals:

```bash
php artisan serve
npm run dev
```

The public demo business is available at:

```
http://localhost:8000/b/ronce-studio
```

## Demo data

`php artisan migrate:fresh --seed` creates a complete demo workspace. These
credentials are **local demo data only**, not production configuration:

| Role             | Email                 | Password |
| ---------------- | --------------------- | -------- |
| Owner            | owner@ronce.test      | password |
| Admin            | admin@ronce.test      | password |
| Manager          | manager@ronce.test    | password |
| Finance          | finance@ronce.test    | password |
| Staff            | staff@ronce.test      | password |
| Freelancer       | freelancer@ronce.test | password |
| Customer account | customer@example.test | password |

The customer account is already verified and linked to one demo booking. The
public page includes three published services, one per booking model. A project
quotation is sent and can be accepted through a secure guest access link.

## Commands

```bash
# Tests (103 feature/unit-style tests, 564 assertions at the time of delivery)
php artisan test --compact

# Narrower test run
vendor/bin/pest tests/Feature/PublicBookingTest.php
php artisan test --compact --filter="two confirmed appointments"

# PHP style and static analysis
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse --no-progress

# Frontend lint/format, types, production build
npm run check
npm run types:check
npm run build

# Full project gate (lint, static analysis, tests, frontend checks)
composer ci:check

# Transactional outbox worker (also scheduled every minute)
php artisan outbox:process
php artisan schedule:work
```

## Implemented user journeys

1. Staff register, verify, create a workspace and become owner.
2. A user can own or join multiple workspaces; the switcher only shows active
   memberships and every console route resolves membership server-side.
3. Staff configure services with one of three booking models, packages, add-ons,
   custom questions and weekly availability.
4. Guests submit appointment, event-date and project requests without an account.
   Appointment slots are revalidated server-side and confirmed bookings cannot
   overlap (PostgreSQL exclusion constraint plus domain checks).
5. Staff review inquiries, create versioned quotations, send a secure customer
   link and record immutable acceptance.
6. Staff confirm/reject/reschedule/cancel bookings and create jobs from
   confirmed bookings.
7. Managers assign members, staff/freelancers see only assigned jobs, update
   tasks/status and share external delivery links.
8. Finance creates invoices, reconciles deposit/installment/final schedules,
   records manual payments, verifies or rejects them, and records refunds.
   Payment state is derived from confirmed allocations minus refunds.
9. Customers optionally create a free global account, verify email, claim a
   booking with a secure token, and see only their own bookings in the Customer
   Hub. Internal notes and costs are never included in customer payloads.
10. Owners see workspace-scoped operational and financial summaries.
11. Subscription plans enforce service/member limits server-side.

## Repository map

- `app/Models` — Eloquent entities and relationship boundaries.
- `app/Enums` — canonical statuses, booking models, roles, payment methods.
- `app/Services` — tenant-aware domain services (availability, requests,
  quotations, bookings, jobs, invoices, payments, outbox, permissions).
- `app/Policies` — server-side capability and assignment checks.
- `app/Http/Middleware/ResolveWorkspace.php` — trusted tenant resolution.
- `app/Http/Controllers` — thin Inertia/JSON transport controllers.
- `resources/js/pages` — business console, public booking and Customer Hub UI.
- `database/migrations` — PostgreSQL schema including the booking exclusion
  constraint and append-oriented financial records.
- `database/seeders/DatabaseSeeder.php` — RONCE demo workspace.
- `docs/` — product specification pack, implementation contract, ADR and
  operations/security notes.
- `docs/openapi.yaml` — public JSON API contract.

## Scope boundaries

MVP deliberately excludes a marketplace, native mobile apps, full accounting,
large-scale media hosting, AI features, payment gateway integration, WhatsApp
Business API, and calendar sync. Manual payment recording remains fully usable
without provider credentials. Delivery assets are external links.

## Security and tenancy

- Every workspace route resolves active membership from
  `/w/{workspaceSlug}` and never trusts a client workspace id.
- Nested resources are looked up through workspace-scoped relationships.
  Cross-tenant ids return 404.
- Staff/freelancer job access is assignment-aware and revoked immediately.
- Guest access uses 64-character random tokens; only SHA-256 hashes are stored.
- Customer Hub access starts from the authenticated customer account id; email
  matching alone never auto-links a booking.
- Manual payment status is derived; it cannot be set with a boolean.
- Sensitive internal notes are excluded from customer payloads and from
  staff-facing queries that do not need them.

See [`docs/19_SECURITY_AND_OPERATIONS.md`](docs/19_SECURITY_AND_OPERATIONS.md)
for the deployment, backup and known-gap checklist.

## Known limitations

- No payment gateway, billing provider, WhatsApp API, email provider, or
  calendar sync is configured. Mail uses Laravel's mailer; local uses `log`.
- Customer privacy self-service (data export/deletion request workflow) is P1.
- Appointment capacity is workspace-wide in MVP because there is no general
  resource scheduler yet. This is recorded as decision D-019.
- Subscription changes are manual; no automatic charging or invoice generation
  for the SaaS subscription itself.
- No database row-level security. Tenant isolation is enforced in application
  services/policies and verified by negative tests; the booking overlap
  constraint is defense-in-depth.
- File uploads, malware scanning and internal media delivery are out of scope.
- Test coverage is feature-focused; there is no browser E2E suite or load test
  yet. UI smoke pages are covered through Inertia assertions.
- The business console uses Inertia web routes. Only the public availability,
  request and guest-access endpoints are exposed as versioned JSON API.

## Documentation index

| Document                                | Purpose                             |
| --------------------------------------- | ----------------------------------- |
| `docs/00_START_HERE.md`                 | Specification pack entry point      |
| `docs/02_PRD.md`                        | Product requirements                |
| `docs/03_DOMAIN_MODEL.md`               | Entities and state machines         |
| `docs/04_WORKSPACE_IDENTITY_RBAC.md`    | Roles, capabilities, tenancy        |
| `docs/17_IMPLEMENTATION_CONTRACT.md`    | Canonical MVP contract used by code |
| `docs/adr/ADR-001-application-stack.md` | Stack and module decision           |
| `docs/18_IMPLEMENTATION_STATUS.md`      | Delivered scope, gaps, next steps   |
| `docs/19_SECURITY_AND_OPERATIONS.md`    | Release, backup, security checklist |
| `docs/openapi.yaml`                     | Public JSON API                     |
