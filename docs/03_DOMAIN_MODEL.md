# 03 — Domain Model, Entities, and State Machines

## 1. Core modeling rule

The product has three distinct contexts:

1. **Platform identity context:** users, authentication, global customer identity, workspace membership.
2. **Workspace business context:** services, workspace customer profiles, requests, quotations, bookings, jobs, invoices, payments, team assignments.
3. **Customer access context:** secure access to a guest booking or authenticated customer's own records.

A platform user is not the same thing as a workspace customer profile. A workspace customer profile is not the same thing as a global customer account.

## 2. Entity glossary

| Entity | Scope | Purpose |
|---|---|---|
| PlatformUser | Global | Authenticated human identity. |
| CustomerAccount | Global | Optional customer-facing identity; may be linked to verified contact methods. |
| Workspace | Tenant | One business/brand and its configuration/subscription. |
| WorkspaceMembership | Tenant + global user | User's role/status in one workspace. |
| WorkspaceInvitation | Tenant | Pending invitation for a user. |
| WorkspaceCustomer | Tenant | Customer relationship and business-specific notes/contact details. |
| Service | Tenant | A sellable service and its booking model. |
| ServicePackage | Tenant/service | Packaged option, price, duration/scope, and terms. |
| ServiceAddon | Tenant/service | Optional extra. |
| BookingFormField | Tenant/service | Configurable question shown during request intake. |
| Inquiry | Tenant | Initial expression of interest/request. |
| Quotation | Tenant | Commercial offer with versions, items, validity, and response. |
| Booking | Tenant | Confirmed or pending reservation commitment. |
| AvailabilityRule | Tenant/service/resource | Availability and scheduling rules. |
| Resource | Tenant | Bookable staff, room, equipment, or capacity unit (limited in MVP). |
| Job | Tenant | Operational fulfillment of agreed work. |
| JobTask | Tenant/job | Checklist/task item. |
| JobAssignment | Tenant/job/user | Assignment of member(s) to work. |
| Invoice | Tenant | Amount due and commercial document. |
| PaymentSchedule | Tenant/invoice | Due amount/date such as deposit or installment. |
| PaymentRecord | Tenant | Manual or gateway-reported money receipt. |
| PaymentAllocation | Tenant | Maps a payment to one or more invoices/schedules. |
| RefundRecord | Tenant | Reversal/refund record when supported. |
| ActivityLog | Tenant or platform | Auditable action metadata. |
| SecureAccessToken | Scoped | Revocable token for guest/customer resource access. |
| Subscription | Tenant | Plan, status, period, and provider references. |
| EntitlementUsage | Tenant | Usage counters needed for limits. |
| NotificationOutbox | Tenant/platform | Durable outgoing notification intent. |

## 3. Logical relationship diagram

```mermaid
erDiagram
  PLATFORM_USER ||--o{ WORKSPACE_MEMBERSHIP : has
  WORKSPACE ||--o{ WORKSPACE_MEMBERSHIP : contains
  WORKSPACE ||--o{ WORKSPACE_CUSTOMER : owns
  CUSTOMER_ACCOUNT o|--o{ WORKSPACE_CUSTOMER : may_link
  WORKSPACE ||--o{ SERVICE : offers
  SERVICE ||--o{ SERVICE_PACKAGE : has
  SERVICE ||--o{ SERVICE_ADDON : has
  SERVICE ||--o{ BOOKING_FORM_FIELD : configures
  WORKSPACE_CUSTOMER ||--o{ INQUIRY : submits
  SERVICE ||--o{ INQUIRY : requested_for
  INQUIRY ||--o{ QUOTATION : receives
  INQUIRY o|--o| BOOKING : may_convert_to
  QUOTATION o|--o| BOOKING : may_confirm
  BOOKING ||--o| JOB : fulfills_as
  JOB ||--o{ JOB_TASK : contains
  JOB ||--o{ JOB_ASSIGNMENT : assigned_to
  WORKSPACE_MEMBERSHIP ||--o{ JOB_ASSIGNMENT : member
  JOB ||--o{ INVOICE : may_generate
  BOOKING ||--o{ INVOICE : may_generate
  INVOICE ||--o{ PAYMENT_SCHEDULE : schedules
  INVOICE ||--o{ PAYMENT_ALLOCATION : allocated
  PAYMENT_RECORD ||--o{ PAYMENT_ALLOCATION : allocated_to
  WORKSPACE ||--o| SUBSCRIPTION : billed_by
```

## 4. Entity invariants

### Workspace and membership
- Every tenant-owned entity must include a `workspace_id` or be reachable only through a tenant-owned parent with enforceable tenant scope.
- Workspace owner must always have an active owner membership; ownership transfer is an explicit audited operation.
- Membership role is evaluated in the active workspace context; global account identity grants no automatic workspace access.
- A user can be a customer in a workspace and a staff member in another workspace.

### Workspace customer and global customer account
- `WorkspaceCustomer` is the source of truth for business-specific customer information and private notes.
- `CustomerAccount` is optional and global; it stores only information required for platform identity and customer hub access.
- Linking is explicit and verified. Do not merge two profiles based only on equal unverified phone/email.
- A workspace may have duplicate customer profiles until a safe merge process is implemented; incorrect cross-customer merge is worse than duplication.

### Service and price snapshots
- Service has one booking model: `APPOINTMENT`, `EVENT_DATE`, or `PROJECT_QUOTE`.
- Booking/quotation retains a snapshot of agreed service label, package, add-ons, price, terms, and relevant input fields at the time of agreement.
- Editing a live service must not rewrite historical commercial terms.

### Inquiry, quotation, booking
- An inquiry can exist without a quotation or booking.
- A quotation can be revised; accepted versions are immutable.
- A booking represents a reservation commitment, not the execution status of the job.
- For project quote-based work, an inquiry may be converted to quotation before a booking is created.
- For appointment/event requests, the initial submission does not automatically mean confirmed unless the service explicitly supports safe instant confirmation.

### Job and payment
- A booking can generate one primary job in MVP. Design relationships so split jobs can be added later if needed.
- A job can be completed while an invoice remains partially unpaid.
- Payment status is derived from payment allocations and refunds. Never store a freely editable `is_paid` flag as the source of truth.
- Financial records should be append-oriented; corrections use reversal/adjustment records rather than silent destructive edits.

## 5. Recommended lifecycle enums

### Inquiry status
`NEW`, `UNDER_REVIEW`, `NEEDS_INFORMATION`, `QUOTED`, `ACCEPTED`, `REJECTED`, `EXPIRED`, `CONVERTED`, `CANCELLED`.

### Quotation status
`DRAFT`, `SENT`, `VIEWED`, `ACCEPTED`, `DECLINED`, `EXPIRED`, `SUPERSEDED`, `CANCELLED`.

### Booking status
`PENDING_REVIEW`, `AWAITING_CUSTOMER`, `PENDING_PAYMENT`, `CONFIRMED`, `RESCHEDULE_REQUESTED`, `CANCELLED`, `REJECTED`, `COMPLETED`.

### Job status
`NOT_STARTED`, `PREPARATION`, `IN_PROGRESS`, `IN_REVIEW`, `DELIVERED`, `COMPLETED`, `ON_HOLD`, `CANCELLED`.

### Invoice status (derived)
`DRAFT`, `ISSUED`, `PARTIALLY_PAID`, `PAID`, `OVERDUE`, `VOID`, `REFUNDED`, `PARTIALLY_REFUNDED`.

### Payment record status
`PENDING_VERIFICATION`, `CONFIRMED`, `REJECTED`, `REVERSED`.

## 6. State machine constraints

```mermaid
stateDiagram-v2
  [*] --> NEW
  NEW --> UNDER_REVIEW
  UNDER_REVIEW --> NEEDS_INFORMATION
  NEEDS_INFORMATION --> UNDER_REVIEW
  UNDER_REVIEW --> QUOTED
  QUOTED --> ACCEPTED
  QUOTED --> REJECTED
  QUOTED --> EXPIRED
  ACCEPTED --> CONVERTED
  UNDER_REVIEW --> REJECTED
  NEW --> CANCELLED
```

```mermaid
stateDiagram-v2
  [*] --> NOT_STARTED
  NOT_STARTED --> PREPARATION
  PREPARATION --> IN_PROGRESS
  IN_PROGRESS --> IN_REVIEW
  IN_REVIEW --> IN_PROGRESS
  IN_REVIEW --> DELIVERED
  DELIVERED --> COMPLETED
  PREPARATION --> ON_HOLD
  IN_PROGRESS --> ON_HOLD
  ON_HOLD --> IN_PROGRESS
```

The implementation may use more precise transitions, but must define allowed transitions in one domain service/policy rather than scattered UI conditions.

## 7. Money and date rules

- Store amounts in integer minor units (for IDR, integer rupiah is sufficient) or a consistent decimal strategy with explicit currency; never use binary floating point for money.
- Each monetary record has a currency. Workspace default is not enough for historical records.
- Use an explicit timezone for workspace display and scheduling.
- Store timestamps in UTC; store business-local date/time intent where necessary for appointment/event semantics.
- Date-only event dates must not drift due to timezone conversion.
- Record `created_at`, `updated_at`, and actor for important business actions.

## 8. Soft deletion and retention

- Archive services rather than deleting records referenced by history.
- Do not hard-delete invoices, payment records, or accepted quotations as a normal user action.
- Customer deletion/anonymization must be governed by retention policy and legal obligations; preserve only permitted financial/audit records where required.
- Tenant closure must define export, retention, suspension, and deletion lifecycle.
