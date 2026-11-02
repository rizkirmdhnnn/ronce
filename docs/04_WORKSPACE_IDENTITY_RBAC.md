# 04 — Workspace, Identity, and Authorization Model

## 1. Identity types

### Platform user
A human identity used to authenticate. It may have workspace memberships, a customer account, or both.

### Workspace membership
A relationship between a platform user and one workspace. It has role, status, invitation/activation timestamps, and optional permission overrides.

### Workspace customer profile
A business-specific customer record. It is not a staff membership and does not grant access to the workspace console.

### Customer account
An optional global customer-facing identity. It can link verified workspace customer profiles and secure booking access, but does not grant business-console access.

## 2. Workspace boundary

One workspace = one business/brand and one billing unit.

A workspace owns:
- Business profile and public booking page.
- Services, packages, add-ons, form configuration.
- Customer profiles and internal notes.
- Inquiries, quotations, bookings, jobs, tasks and assignments.
- Invoices, payment schedules, payment records and expenses (when added).
- Members, roles, invitations, settings and integrations.
- Subscription and entitlement usage.

A workspace does not own:
- Global platform login credentials.
- Global customer account identity.
- Another workspace's customer profiles or financial records.

## 3. Membership roles

| Role | Default authority |
|---|---|
| OWNER | Full workspace control, billing, member and role administration, data export and closure actions. |
| ADMIN | Operational configuration and member administration within granted limits; billing/ownership controls may be restricted. |
| MANAGER | Services, requests, bookings, jobs, schedule and team coordination. No default access to all financial settings. |
| FINANCE | Invoices, payment schedules, payment verification, refunds/adjustments when authorized, and finance reports. |
| STAFF | Assigned/relevant customer work, schedules, job tasks, and status updates. |
| FREELANCER | Assigned jobs and minimum necessary brief/schedule/location/delivery fields; membership or assignment can be time-bound. |

Do not rely only on role names. Implement permissions as capabilities (for example `booking.read`, `booking.update`, `finance.payment.verify`, `workspace.member.invite`) and role-to-permission mapping.

## 4. Permission matrix (baseline)

Legend: `F` = full, `L` = limited/assigned, `R` = read, `—` = no access. Permission may be narrowed by record ownership/assignment.

| Capability | Owner | Admin | Manager | Finance | Staff | Freelancer | Customer |
|---|---:|---:|---:|---:|---:|---:|---:|
| Workspace settings | F | L | — | — | — | — | — |
| Billing/subscription | F | L | — | — | — | — | — |
| Invite/remove members | F | L | — | — | — | — | — |
| Manage services | F | F | L | — | — | — | — |
| View all inquiries | F | F | F | R | L | — | Own only |
| Update booking | F | F | F | R | L | — | Request change only |
| View all jobs | F | F | F | R | L | — | Shared progress only |
| Update job/task | F | F | F | — | L | L | — |
| Assign team | F | F | F | — | — | — | — |
| View invoices | F | F | L | F | — | — | Own only |
| Issue invoice | F | F | L | F | — | — | — |
| Verify payment | F | L | — | F | — | — | — |
| View finance reports | F | L | L | F | — | — | — |
| Customer internal notes | F | F | L | — | L | — | — |
| Customer account profile | Own platform identity only | Own platform identity only | Own platform identity only | Own platform identity only | Own platform identity only | Own platform identity only | Own identity only |

`Customer` column describes customer self-service access, not workspace membership.

## 5. Authorization rules

1. Every request resolves a workspace context from a trusted route/session/token context; never trust a client-supplied `workspace_id` without membership validation.
2. Every tenant-owned query is scoped by the active workspace and then by record-level policy.
3. For nested resources, validate both child and parent workspace ownership. A valid child ID must not bypass parent scope.
4. Staff and freelancer access is assignment-aware. Guessing a job ID is not authorization.
5. Customer access uses authenticated account ownership or a secure resource token with limited scope and expiry.
6. Platform support access is separate from normal admin role and requires reason, time bound, least privilege, and audit.
7. Subscription entitlement is checked server-side after authentication/tenant authorization and before the protected action.
8. Cross-workspace export/report endpoints require explicit scope and should not exist for normal workspace members by default.

## 6. Invitation lifecycle

`CREATED -> SENT -> ACCEPTED` or `EXPIRED / REVOKED`.

- Invitation is scoped to one workspace and intended role.
- Invitation token is high entropy, single-use, time-limited, stored hashed where practical.
- Accepting requires authentication and verifies intended email/account according to policy.
- Re-sending should invalidate or rotate the previous token.
- Removing a member revokes workspace access immediately; historical actor attribution remains.

## 7. Workspace lifecycle

`TRIAL -> ACTIVE -> PAST_DUE -> GRACE -> SUSPENDED -> CLOSED` (the precise path depends on billing policy).

- Suspension must not silently delete data.
- Owner must be informed of restricted actions and recovery options.
- Membership revocation and workspace suspension are separate concepts.
- Workspace ownership transfer must be explicit and audited.

## 8. Customer identity linking

- A booking submitted by a guest creates/links a workspace customer profile using conservative matching rules.
- Global account linking requires verified email/phone or a secure claim flow delivered to the booking contact.
- If multiple profiles could match, require explicit resolution; do not auto-merge.
- A global customer account can list only bookings whose ownership/link has been verified.
- One booking can have a `booker` and a `service_recipient`; each may differ.

## 9. Mandatory authorization tests

- Workspace A user reads Workspace B resource by direct API ID: denied.
- Workspace A user updates Workspace B resource by direct API ID: denied.
- Staff reads an unassigned job in same workspace: denied unless role capability grants it.
- Freelancer continues to access job after assignment revoked: denied.
- Customer A accesses Customer B booking: denied.
- Guest secure token accesses only one booking and permitted fields: allowed; other booking IDs denied.
- Suspended workspace cannot create restricted resources.
- Platform support access without a recorded reason/approved path: denied.
