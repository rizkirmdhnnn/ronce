# Changelog

All notable changes to this project are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `LICENSE` (MIT), `CONTRIBUTING.md`, `SECURITY.md` and this changelog, ahead of
  the first public release.
- Grouped navigation in the business console: primary destination, then
  Operasional, Keuangan and Kelola. Groups collapse automatically when a role has
  no items in them.
- Page-level error surface in the console. Business-rule rejections (slot
  conflicts, invalid state transitions, invoice reconciliation failures,
  overpayments, plan limits) now render a visible message instead of failing
  silently.

### Changed

- The console sidebar is a light surface that sits on the same plane as the
  content area, separated by a hairline border. Larger hit targets, a clearer
  active state, and group labels that meet contrast requirements.
- Console cards use theme tokens instead of a hardcoded white background, so dark
  mode is legible.
- `DatabaseSeeder` refuses to run when `APP_ENV=production`; the demo accounts use
  a publicly known password and must never exist in production.
- Document reference allocation skips numbers already present in the database, so
  a stale counter can no longer produce a duplicate reference.

### Fixed

- Workspace console pages rendered blank because shared Inertia props resolved
  the workspace before the route middleware had set it.
- Public booking pages crashed on any host that is not `localhost` or HTTPS,
  because `crypto.randomUUID` is only available in a secure context.
- Public submissions returned HTTP 500 on a duplicate inquiry reference.
- Trial workspaces crashed the settings page on an invalid date value.
- Rescheduling an event booking left a stale end date, producing an impossible
  date range.
- A rejected inquiry could still be given a new quotation version and converted
  into a booking.
- Empty custom form answers rendered as literal `null` rows.

## [0.1.0] — 2026-11-02

First working MVP.

### Added

- Multi-tenant workspaces with URL-scoped routing and server-side membership
  resolution.
- Capability-based roles: owner, admin, manager, finance, staff, freelancer.
- Service catalog with three booking models (appointment, event date, project
  quote), packages, add-ons, custom form fields and weekly availability.
- Public booking pages with guest checkout, idempotent submission, honeypot and
  rate limiting.
- PostgreSQL exclusion constraint preventing overlapping confirmed appointments.
- Inquiry inbox, versioned quotations with secure send links and immutable
  acceptance snapshots.
- Booking lifecycle: confirm, reject, reschedule with history, cancel.
- Jobs created from confirmed bookings, with tasks, status machine, team
  assignment, delivery links and internal/customer notes.
- Invoices with payment schedules, manual payments, verification, rejection and
  refunds; payment state derived from confirmed allocations.
- Optional customer account with a separate auth guard, secure claim flow and a
  cross-business customer hub.
- Subscription plans with server-enforced service and member limits.
- Reports: confirmed booking value, issued invoice value, verified payments,
  outstanding balance and jobs by status.
- Transactional outbox with retry, backoff and a scheduled processor.
- Activity log across membership, service, inquiry, quotation, booking, job,
  invoice, payment and customer-link actions.

[Unreleased]: https://github.com/rizkirmdhnnn/ronce/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/rizkirmdhnnn/ronce/releases/tag/v0.1.0
