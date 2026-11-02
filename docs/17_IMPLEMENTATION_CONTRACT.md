# 17 — Canonical Implementation Contract

**Status:** Locked for MVP implementation. This document resolves naming and
lifecycle ambiguities across the specification pack. If code and this document
disagree, code must be fixed or this document must be updated with a decision-log
entry. Product intent still comes from `02_PRD.md` and `03_DOMAIN_MODEL.md`.

## 1. Identity and tenant context

| Concept | Implementation |
|---|---|
| Platform user | `App\Models\User`, `web` guard, Laravel Fortify session auth |
| Customer account | `App\Models\CustomerAccount`, `customer` guard, optional and free |
| Workspace | `App\Models\Workspace`, public slug, one business/brand, billing unit |
| Membership | `App\Models\WorkspaceMembership`, unique per user + workspace |
| Tenant context | `App\Services\WorkspaceContext`, populated by `ResolveWorkspace` middleware |
| Workspace route | `/w/{workspace:slug}/...`; membership is validated server-side on every request |
| Customer access | authenticated `customer` guard ownership or expiring `SecureAccessToken` |

Rules:

- A workspace id/slug from the browser is only a lookup key. Authorization uses
  the authenticated membership resolved by middleware.
- Nested route model binding is scoped through the workspace relationship.
- Cross-tenant resources return **404**, not 403, to avoid existence disclosure.
- Customer Hub queries always start from the authenticated account id.
- Staff/freelancer assignment checks use `job_assignments` with `removed_at IS NULL`.
- A platform user can be a customer as well, but the two identities never share
  a session or permissions.

## 2. Workspace roles and capabilities

Canonical role enum: `OWNER`, `ADMIN`, `MANAGER`, `FINANCE`, `STAFF`, `FREELANCER`.
Membership status: `INVITED`, `ACTIVE`, `SUSPENDED`, `REMOVED`.

Capabilities are the only authorization keys:

```
workspace.view, workspace.update, workspace.member.manage, workspace.subscription.manage
service.view, service.manage, service.publish
inquiry.view, inquiry.update
quotation.view, quotation.manage, quotation.send
booking.view, booking.update, booking.confirm, booking.cancel
job.view.all, job.view.assigned, job.manage, job.assign, job.update, job.task.update
customer.view, customer.manage, customer.note
invoice.view, invoice.manage, invoice.issue
payment.record, payment.verify
calendar.view, report.view, report.finance
```

Role mapping lives in `config/workspace.php`. `OWNER` has `*`. Policies and
controllers call `WorkspacePermission`; React only hides unavailable actions.
The backend is authoritative.

Assumption recorded as D-018: STAFF/FREELANCER console access is limited to
assigned jobs, assigned tasks and calendar entries for those jobs. Any broader
"limited read" from the matrix was narrowed rather than exposing customer/finance
data. This is the safest minimal default and can be widened later.

## 3. Service and booking models

Service status: `DRAFT`, `PUBLISHED`, `ARCHIVED`.
Booking model: `APPOINTMENT`, `EVENT_DATE`, `PROJECT_QUOTE`.
Price display: `FIXED`, `STARTING_FROM`, `QUOTE_REQUIRED`, `NO_PUBLIC_PRICE`.

Every service belongs to exactly one workspace and has exactly one booking model.
Historical inquiries, quotations and bookings store a `service_snapshot` and
monetary totals; editing a service never rewrites them.

### Public request payload (canonical)

Common:

```json
{
  "booker": {"name": "...", "email": "...", "phone": "..."},
  "service_recipient": {"name": "...", "email": "...", "phone": "..."},
  "package_id": 12,
  "addon_ids": [3, 4],
  "answers": {"project_title": "...", "brief": "..."},
  "consent": true,
  "website": "",
  "idempotency_key": "client-generated-opaque-key"
}
```

Model-specific fields (top level, not inside `answers`):

- `APPOINTMENT`: `requested_date` (YYYY-MM-DD), `requested_start_time` (HH:MM).
- `EVENT_DATE`: `requested_date`, optional `requested_end_date`, optional
  `requested_start_time`/`requested_end_time`, `location`.
- `PROJECT_QUOTE`: `answers.brief` required, optional `budget_minor`,
  `target_deadline`, `location`.

The server derives the workspace from the public slug and verifies the service is
`PUBLISHED` and public. A client-supplied `workspace_id` is never accepted.

Idempotency: `Idempotency-Key` header or `idempotency_key` body value. Unique per
workspace + service request scope. Replays return the original inquiry reference
and a freshly issued secure access link.

## 4. Lifecycles

### Inquiry

`NEW → UNDER_REVIEW → NEEDS_INFORMATION → UNDER_REVIEW → QUOTED → ACCEPTED → CONVERTED`
with terminal `REJECTED`, `EXPIRED`, `CANCELLED`. A project inquiry stays without
a booking until its quotation is accepted. Appointment/event inquiries receive a
`PENDING_REVIEW` booking at submission.

### Quotation

`DRAFT → SENT → VIEWED → ACCEPTED | DECLINED | EXPIRED`; `SUPERSEDED` when a new
version is created; `CANCELLED` by the business. Acceptance records the accepted
version snapshot, timestamp and responder. Accepted versions are immutable.

### Booking

`PENDING_REVIEW → CONFIRMED | REJECTED | CANCELLED`;
`AWAITING_CUSTOMER → CONFIRMED | CANCELLED`;
`PENDING_PAYMENT → CONFIRMED | CANCELLED`;
`CONFIRMED → RESCHEDULE_REQUESTED | CANCELLED | COMPLETED`;
`RESCHEDULE_REQUESTED → CONFIRMED | CANCELLED`.

Only `CONFIRMED` bookings consume appointment capacity. Event requests remain
pending until explicitly confirmed. Project bookings may have no dates and are
confirmed with agreed scope only.

### Job

`NOT_STARTED → PREPARATION | IN_PROGRESS | ON_HOLD | CANCELLED`;
`PREPARATION → IN_PROGRESS | ON_HOLD | CANCELLED`;
`IN_PROGRESS → IN_REVIEW | ON_HOLD | CANCELLED`;
`IN_REVIEW → IN_PROGRESS | DELIVERED | CANCELLED`;
`DELIVERED → COMPLETED`; `ON_HOLD → PREPARATION | IN_PROGRESS | CANCELLED`.
`COMPLETED` and `CANCELLED` are terminal. Job completion never requires full
payment.

### Invoice and payment

Invoice document status: `DRAFT`, `ISSUED`, `VOID`. Payment state is **derived**:
`DRAFT`, `ISSUED`, `PARTIALLY_PAID`, `PAID`, `OVERDUE`, `REFUNDED`,
`PARTIALLY_REFUNDED`. `paid_minor = sum(confirmed allocations) - refunds`.

Payment status: `PENDING_VERIFICATION`, `CONFIRMED`, `REJECTED`, `REVERSED`.
Only `CONFIRMED` allocations count toward paid. Recording does not mark an invoice
paid. Rejection leaves outstanding unchanged. Money records are append-oriented.

### Subscription

Status: `TRIAL`, `ACTIVE`, `PAST_DUE`, `GRACE`, `CANCELLED`, `SUSPENDED`.
Plans: `TRIAL`, `STARTER`, `STUDIO`, `BUSINESS`. Limits are configured in
`config/workspace.php`. Service creation and member invitation are blocked
server-side beyond the limit. Downgrade never deletes historical records.

## 5. Canonical references

Sequence service uses a workspace-scoped, concurrency-safe counter per document
type/year:

- Inquiry: `REQ-YYYY-000001`
- Quotation: `QTN-YYYY-000001`
- Booking: `BKG-YYYY-000001`
- Job: `JOB-YYYY-000001`
- Invoice: `INV-YYYY-000001`
- Payment: `PAY-YYYY-000001`

Public access tokens are 64-character random values; only SHA-256 hashes are
stored. Staff-facing numeric IDs are never used for guest access. Customer Hub
resources are looked up through ownership, never by guessable id alone.

## 6. Money, dates and timezone

- Amounts: `*_minor` integer columns, currency column on each monetary aggregate.
- Formatting: `Rp1.250.000` via `id-ID`; no floats in domain code.
- Timestamps: UTC. Workspace timezone controls display/slot generation.
- Booking stores `start_at`/`end_at` UTC plus `local_date`, `local_start_time`,
  `local_end_time`, `timezone`. Date-only event intent is preserved in `local_date`.
- Slot conflict check re-reads overlapping confirmed bookings, then relies on
  the PostgreSQL `bookings_no_overlap` exclusion constraint as the final guard.
  The constraint converts a race into a clean conflict response.
- Dates in the past and outside lead time/horizon are rejected server-side.

## 7. API/error conventions

Inertia endpoints redirect with validation errors or flash messages. JSON
endpoints use:

```json
{"error": {"code": "BOOKING_SLOT_UNAVAILABLE", "message": "Jadwal yang dipilih sudah tidak tersedia.", "details": {"field": "requested_start_time"}, "request_id": "..."}}
```

Status mapping: 400 shape, 401 unauthenticated, 403 authorized but denied,
404 absent/cross-tenant, 409 state/duplicate/conflict, 422 business validation,
429 rate limit, 500 unexpected. Public JSON endpoints are rate limited at 10
requests/minute per IP + workspace.

## 8. Frontend route ownership

| Surface | Route prefix | Page owner |
|---|---|---|
| Marketing/landing | `/` | Public layout |
| Public booking | `/b/{workspaceSlug}` | Public layout |
| Guest booking access | `/access/{token}` | Public layout |
| Customer auth/hub | `/customer/*` | Customer layout |
| Workspace console | `/w/{workspaceSlug}/*` | Business layout |
| Workspace chooser/create | `/workspaces` | Business layout |
| Platform account settings | `/settings/*` | Existing app layout |

Navigation is permission-aware but never a security boundary. Every console page
renders loading, empty, validation, permission-denied and not-found states through
Inertia's standard responses and explicit empty-state components.

## 9. Assumptions (safe defaults, recorded)

- D-018: STAFF/FREELANCER access is assignment-only and narrower than the matrix.
- D-019: Appointment capacity is workspace-wide in MVP because no general resource
  scheduler exists yet. This prevents accidental double-booking by any two
  confirmed appointments in the same workspace.
- D-023: Public requests require email **or** phone; email is required for a
  customer account claim/verification path. Guest access works with either.
- D-020: Quotation acceptance creates a `PENDING_REVIEW` booking for project work;
  the business still confirms schedule/scope separately.
- D-022: Manual subscription plan changes are owner-only and clearly labelled as
  manual billing in MVP. No payment provider is selected or faked.
- D-021: Invoice without explicit schedules gets one full "Pelunasan" schedule on
  issue. Scheduled totals may not exceed the invoice total; issuing with schedules
  requires exact reconciliation.
