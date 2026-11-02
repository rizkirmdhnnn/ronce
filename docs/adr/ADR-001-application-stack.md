# ADR-001 — Application Stack and Module Boundaries

- **Status:** Accepted
- **Date:** 2 November 2026
- **Deciders:** Product engineering coordinator
- **Supersedes:** Open ADR-001 in `09_ARCHITECTURE_ADR.md`

## Context

The repository was inspected before any product code was written. It is a fresh
Laravel application, not a greenfield empty directory:

- Laravel Framework 13.39, PHP 8.5, PostgreSQL 18.
- Inertia.js 3 with React 19, Vite 8 (vite-plus), Tailwind CSS 4.
- Laravel Fortify 1.37 (session auth, 2FA, passkeys), Wayfinder route generation.
- Pest 5 test runner; 40 passing baseline tests.
- shadcn-style component library under `resources/js/components/ui`.
- RONCE brand assets and palette under `docs/RONCE_Brand_Assets`.
- Existing session-based auth, settings pages, and responsive app shell.

The specification pack (`docs/00`–`16`) requires a multi-tenant service-business
SaaS with workspace RBAC, three booking models, quotation, job, finance and an
optional customer account. The reference architecture explicitly says to preserve
an existing usable stack and forbids maintaining duplicate backends.

## Decision

1. **Preserve the Laravel + Inertia + React stack.** Build the product as one
   deployable modular monolith. Business logic lives in Laravel services,
   policies and Eloquent models. React is a presentation layer only.
2. **Use Inertia web routes as the primary application contract.** The business
   console, public booking pages and Customer Hub are server-driven Inertia
   pages. A small public JSON API is provided for availability and public request
   submission so external channels can integrate without duplicating domain rules.
3. **PostgreSQL is the production database.** Tests run against PostgreSQL as
   well, so row locking and the booking exclusion constraint are exercised.
4. **Shared database / shared schema multi-tenancy.** Every tenant-owned table
   stores `workspace_id`. A `ResolveWorkspace` middleware validates active
   membership before controllers or policies run. Nested route model binding is
   scoped to the workspace relationship. Application-level scoping is mandatory;
   a PostgreSQL exclusion constraint adds defense-in-depth for confirmed
   appointment overlap.
5. **Separate customer authentication guard.** `CustomerAccount` is a global,
   free, optional identity with its own session guard. It is never mixed with
   `User` (platform/staff identity) and never grants workspace-console access.
6. **Modules are code-level boundaries**, not separate deployables:
   Workspace/Access, Catalog, Booking, CRM, Quotation, Job, Finance, Customer Hub,
   Subscription, Notifications. Shared contracts live in `app/Enums`,
   `app/Services` and `App\Support`.
7. **Money** is stored as integer minor units plus an explicit currency on every
   monetary record. MVP enables IDR only, but no domain rule assumes IDR.
8. **Time** is stored in UTC. Workspace timezone (`Asia/Jakarta` default) is used
   for display and slot generation. Date-only business intent is also persisted
   as `local_date` so timezone conversion cannot drift event dates.
9. **No provider credentials are invented.** Payment gateway, WhatsApp, email
   provider and billing provider remain adapters/configuration. Manual payment
   and log/array mail are fully usable in MVP.
10. **No duplicate business rules in React.** The backend computes availability,
    totals, state transitions and permissions. React renders decisions and
    collects input only.

## Consequences

- One deployment, one database, one background worker; low operational cost.
- Authorization must be disciplined: every workspace route runs the tenant
  middleware; every policy reads the resolved workspace context; tests cover
  cross-tenant denial.
- Inertia pages are not a public API. `docs/API_CONTRACT.md` documents the web
  route contract and the public JSON endpoints; `docs/openapi.yaml` describes the
  JSON surface.
- The public booking JSON API and Inertia forms share the same
  `PublicRequestService`, so idempotency, availability and snapshots cannot drift.

## Rejected alternatives

- **Next.js frontend + separate Laravel API:** duplicates deployment, auth
  plumbing and request contracts for no MVP benefit. The repository already
  provides a working full-stack React application.
- **Microservices:** unnecessary operational cost for a pilot SaaS; module
  boundaries are sufficient.
- **Reusing `User` for customers:** violates the required separation between
  platform/staff identity and global customer identity.
- **Database-per-tenant:** makes cross-workspace membership and platform customer
  accounts materially harder at this stage.
- **Client-side permission checks only:** explicitly forbidden by the
  specification and unsafe.

## Related decisions

- ADR-002 (in `09_ARCHITECTURE_ADR.md`): shared schema tenancy — adopted.
- ADR-003: modular monolith — adopted.
- ADR-004: booking/job separation — adopted.
- ADR-005: payment adapter, manual first — adopted; no gateway selected.
- ADR-006: optional customer account with verified/secure claim — adopted.
- ADR-007: external delivery links — adopted.
