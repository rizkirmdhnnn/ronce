# 18 — Implementation Status

**Date:** 2 November 2026  
**Scope:** MVP implementation of the RONCE Service Business OS specification pack.

This document records what is actually implemented, what was verified, and what
remains. The repository is the source of truth; this is the delivery summary.

## 1. Foundation and architecture

- Stack preserved from the repository: Laravel 13.39, PHP 8.5, PostgreSQL 18,
  Inertia 3, React 19, TypeScript, Tailwind 4, Fortify, Pest 5.
- ADR-001 recorded in `docs/adr/ADR-001-application-stack.md`.
- Tests now run against PostgreSQL so row locking and the `bookings_no_overlap`
  exclusion constraint are exercised. CI includes a PostgreSQL 18 service.
- Modular monolith: domain services in `app/Services`, enums in `app/Enums`,
  policies in `app/Policies`, transport in thin controllers.
- Workspace context resolved by `ResolveWorkspace`; active membership is required
  on every `/w/{workspaceSlug}` route. The route parameter is removed after
  resolution so it cannot be injected into resource controller arguments.
- Shared Inertia props include the current workspace, active memberships,
  customer identity (separate guard) and capability list.


## 1a. Existing-code conflicts resolved

- The starter repository's queue table is named `jobs`. The product's Job domain
  entity therefore maps to `service_jobs`; foreign keys and UI terminology remain
  “Job/Pekerjaan”. This avoids colliding with Laravel's queue.
- The starter test harness used in-memory SQLite. Tests now run against
  PostgreSQL so the booking exclusion constraint and row-level transaction
  behavior are actually exercised. CI starts a PostgreSQL 18 service.
- The starter app contained only auth/settings scaffolding and no product
  behavior to preserve. The RONCE brand assets were reused for the visual system.
- The starter `dashboard` route/test expected a 200 page. `/dashboard` now
  redirects to the first active workspace, or renders the workspace chooser when
  the user has none, preserving the baseline test contract.

## 2. Delivered modules

| Module | Delivered |
|---|---|
| Identity | Staff register/login/logout, verification, 2FA/passkeys retained; separate customer account guard and email verification |
| Workspace | Create workspace, owner membership, trial subscription, settings, timezone/currency/branding, stable slug |
| Membership | Invitations with hashed single-use-style tokens, matching-email acceptance, role changes, removal, capability map |
| Catalog | Service CRUD, publish/unpublish/archive, packages, add-ons, custom form fields, weekly availability, public pages |
| Booking | Appointment slots, server-side revalidation, event-date requests, project inquiries, idempotent public submission, PostgreSQL exclusion constraint |
| CRM | Workspace customer profiles, conservative matching, internal notes gated by capability |
| Quotation | Versioned drafts, line items, totals, validity, send, secure accept/decline, immutable accepted snapshot |
| Booking lifecycle | Confirm, reject, reschedule with reason/history, cancel, inquiry conversion |
| Jobs | Create from confirmed booking, assignment, tasks/checklist, status machine, internal/customer notes, external delivery links |
| Finance | Invoice draft/issue/void, deposit/installment/final schedule reconciliation, manual payments, verification/rejection, derived payment state, refunds |
| Customer Hub | Optional free account, verified email, secure-token claim, own-booking list/detail, safe payload filtering |
| Subscription | Trial/Active plan baseline, service/member limits enforced server-side, manual plan change |
| Reporting | Workspace dashboard metrics, finance summary, job counts, recent activity |
| Notifications | Transactional outbox, artisan processor, scheduled every minute, log/array mail in local/test |
| Audit | Activity log on membership, service, inquiry, quotation, booking, job, invoice, payment, customer-link actions |

## 3. Verification

At delivery:

```
103 tests passed, 564 assertions
PHPStan (level 7): no errors
Pint: clean
npm run check: clean
npm run types:check: clean
npm run build: successful
```

Coverage maps to the required test list in the task:

- register/login, workspace creation, multi-workspace membership and switch;
- cross-tenant workspace/nested resource read, update, delete/assignment denial;
- staff/freelancer assignment scope, immediate revocation, permission denial;
- published vs unpublished public service visibility;
- guest request creation for appointment, event and project models;
- appointment availability, invalid/past slot rejection, sequential conflict,
  and database-level exclusion constraint;
- event request remains pending until confirmed;
- project inquiry → quotation → secure acceptance;
- quotation versions, supersession and price/terms snapshot immutability;
- booking → job creation, status transitions, completion while unpaid;
- invoice schedules, partial/full/rejected payments, refunds and derived status;
- customer claim with verified account + secure token;
- Customer A cannot access Customer B's booking;
- Customer Hub never exposes internal job notes or internal-only delivery links;
- subscription limits enforced server-side;
- public rate limiting, idempotent retry and outbox processing;
- all main console/public/customer pages render with seeded data.

## 4. Assumptions recorded

- D-018: staff/freelancer console access is assignment-only, narrower than the matrix's “limited read”.
- D-019: appointment capacity is workspace-wide in MVP; no general resource
  scheduler. The exclusion constraint is the final concurrency guard.
- D-020: accepted project quotation creates a `PENDING_REVIEW` booking; the
  business still confirms schedule/scope.
- D-021: invoice schedule totals may not exceed the invoice; issue requires exact
  reconciliation or creates one full “Pelunasan” schedule.
- D-022: subscription plan changes are owner-only and manual; no provider is
  selected or faked.
- D-023: Public requests require email **or** phone; email is required for customer
  account verification/claim. Guest access works with either.
- Guest access tokens live for 14 days by default, are hashed at rest and can be
  revoked.

## 5. Deferred / known gaps

- Payment gateway adapter is not implemented because no provider was selected.
- SaaS subscription billing provider is not implemented; plan changes are manual.
- WhatsApp Business API, real email provider, and calendar sync are not wired.
- Customer privacy self-service workflow (verified export/delete request) is P1.
- No file upload/media hosting; external delivery links only.
- No database RLS; application enforcement is mandatory and tested, with the
  booking exclusion constraint as defense-in-depth.
- The business console is an Inertia web application; the versioned JSON API
  currently covers public availability, requests and guest access. A full
  external business REST API is deferred and documented as such.
- No browser E2E/load test suite. Inertia smoke tests cover page rendering.
- Manager role cannot verify payments in the canonical map (safe default).
- Invoice notes and quotation internal notes are staff-only; they are not included
  in customer payloads. Internal cost/margin fields are not modelled at MVP.
- Customer account linking requires a secure token; matching email alone never
  links a booking by design.

## 6. Exact next steps

1. Select a payment provider and implement `PaymentProviderAdapter` with signature
   verification, event dedupe, reconciliation, and refunds. Reuse the existing
   payment allocation/derived-state model.
2. Select a transactional email provider and disable `MAIL_MAILER=log`; add
   delivery monitoring for the outbox.
3. Add customer data export/deletion request workflow and retention policy review
   with legal counsel (Indonesian PDP readiness).
4. Add browser E2E tests for the three booking models, quotation acceptance and
   payment verification; add a load test for public request endpoints.
5. Decide whether appointment capacity needs staff/resource-level scheduling;
   extend `availability_rules` and conflict scope with an ADR before changing.
6. Add object storage (tenant-scoped keys, signed URLs, malware controls) only if
   real customer usage requires uploads; external links remain the default.
7. Implement SaaS subscription billing only after provider/cost review; plan
   entitlement logic is already independent of a provider.
