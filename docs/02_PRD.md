# 02 — Product Requirements Document (PRD)

**Status:** Baseline requirements for MVP implementation.  
**Priority labels:** P0 = required for usable MVP; P1 = next release; P2 = later expansion.

## 1. Goals

- **G-01:** Enable a business to create a workspace and configure services.
- **G-02:** Support three service-level booking modes: appointment, event/date-based, and project/quote-based.
- **G-03:** Connect inquiry, quotation, booking, job, and payment records.
- **G-04:** Allow multiple workspace members with role-based permissions.
- **G-05:** Allow guest customers to submit requests and access their booking securely.
- **G-06:** Allow a customer to optionally link bookings to a global platform account.
- **G-07:** Provide workspace-level subscription entitlements and usage limits.
- **G-08:** Preserve strict tenant isolation.

## 2. Non-goals

See `01_PRODUCT_BRIEF.md`. In particular, no public vendor marketplace, full accounting system, native mobile app, internal media storage platform, or cross-tenant data sharing is part of MVP.

## 3. Functional requirements

### 3.1 Identity and workspace

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| ID-001 | A person can register and authenticate with the supported auth method. | P0 | Valid user can sign in/out; invalid credentials do not create a session. |
| ID-002 | A user can create a workspace. | P0 | Workspace has a unique stable identifier, owner membership, default timezone and currency. |
| ID-003 | A user can belong to multiple workspaces. | P0 | Workspace switcher only shows workspaces where the user has active membership. |
| ID-004 | Workspace data is isolated. | P0 | Requests from a member of Workspace A cannot read, modify, or infer private Workspace B resources. |
| ID-005 | Owner can invite members by email or supported identity. | P0 | Invite token is single-use or safely re-usable according to policy, expires, and creates membership only after acceptance. |
| ID-006 | Workspace can be suspended/archived according to lifecycle policy. | P1 | Suspended workspaces cannot create new transactions; read-only access follows the plan/policy. |

### 3.2 Workspace setup and service catalog

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| CAT-001 | Owner/admin can configure business profile. | P0 | Public page shows only published fields. |
| CAT-002 | Owner/admin can create, edit, publish, unpublish, and archive services. | P0 | Archived/unpublished services are unavailable for new customer requests but remain on existing records. |
| CAT-003 | A service has exactly one booking model at a time. | P0 | Booking model is one of APPOINTMENT, EVENT_DATE, PROJECT_QUOTE. |
| CAT-004 | Service can have packages, add-ons, descriptions, price display mode, and custom questions. | P0 | Customer request stores a snapshot of relevant service/package labels and prices at submission time. |
| CAT-005 | Workspace can set timezone, currency, business hours, and public branding. | P0 | Dates and prices are displayed consistently according to workspace settings. |

### 3.3 Public booking and request intake

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| BKG-001 | Public booking page is accessible without customer login. | P0 | A guest can submit a valid request without creating a platform account. |
| BKG-002 | Public page lists only active, published services. | P0 | Draft, archived, or private services are not visible. |
| BKG-003 | Appointment service captures date/time selection according to configured availability. | P0 | Invalid, unavailable, or past slots are rejected server-side. |
| BKG-004 | Event service captures date/range, time, location and relevant event details. | P0 | Request is created as pending review unless service explicitly enables safe instant confirmation. |
| BKG-005 | Project service captures brief, budget/deadline if configured, and attachments/links if enabled. | P0 | Request is created as pending review; no slot is falsely reserved. |
| BKG-006 | Duplicate submissions are controlled. | P0 | Idempotency/request token or equivalent prevents accidental duplicate records on retry. |
| BKG-007 | Customer receives a confirmation reference and secure access mechanism. | P0 | Confirmation contains no sensitive internal notes and link can be revoked/expired. |

### 3.4 CRM and quotation

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| CRM-001 | New requests create or link a workspace-scoped customer profile. | P0 | Matching is conservative; unverified contact does not automatically merge identities. |
| CRM-002 | Workspace members with permission can view/edit customer profile and internal notes. | P0 | Notes are never exposed to customer portal or another workspace. |
| QTN-001 | Admin/manager can create a quotation from a request. | P0 | Quotation contains line items, subtotal, discount, total, validity and terms. |
| QTN-002 | Customer can accept or decline through a secure link. | P0 | Only valid, unexpired quotation can be accepted; action is audited. |
| QTN-003 | Quotation revision creates a new revision or version history. | P0 | Previously accepted terms remain immutable and traceable. |

### 3.5 Booking and scheduling

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| BKG-008 | Authorized staff can confirm, reschedule, cancel, or reject a request. | P0 | Every transition checks permission, business rules, and availability. |
| BKG-009 | System prevents overlapping confirmed reservations for exclusive resources. | P0 | Concurrency-safe server-side check; two simultaneous submissions cannot double-book the same exclusive capacity. |
| BKG-010 | Booking records retain a snapshot of agreed service/package/price. | P0 | Later catalog edits do not mutate historical booking terms. |
| BKG-011 | Reschedule and cancellation reasons are recorded. | P0 | Timeline shows actor, old value, new value, timestamp, and reason when required. |

### 3.6 Job and team operations

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| JOB-001 | Confirmed booking or accepted quote can create a job. | P0 | Job references workspace, customer profile, source request/booking and agreed scope. |
| JOB-002 | Manager can assign workspace members to a job. | P0 | Assignees must be active members with required role/access. |
| JOB-003 | Authorized users can update job status and checklist/task items. | P0 | Each change is timestamped and auditable. |
| JOB-004 | Staff/freelancer sees only assigned/relevant job data. | P0 | Unauthorized job IDs cannot be accessed by changing URL or API parameters. |
| JOB-005 | Job can store delivery links and completion notes. | P0 | Links are validated and exposed only to authorized users/customer where shared. |

### 3.7 Finance

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FIN-001 | Authorized users can issue an invoice from a quotation/booking/job. | P0 | Invoice number is unique per workspace according to numbering policy. |
| FIN-002 | Invoice can have one or more payment schedule entries. | P0 | Total scheduled amount must reconcile with invoice total unless explicitly marked partial/adjusted. |
| FIN-003 | Admin/finance can record a manual payment and verification state. | P0 | Amount, method, reference, received date, verifier and note are recorded. |
| FIN-004 | Payment status is derived from allocations and refunds, not manually set arbitrarily. | P0 | Partial/full/overdue status is consistent with recorded transactions. |
| FIN-005 | Customer can view own invoice and payment status. | P0 | No internal cost, margin, or private note is exposed. |

### 3.8 Customer account and Customer Hub

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| CUS-001 | Customer may create one global account. | P0 | Account creation is optional and does not block guest booking. |
| CUS-002 | Customer can securely claim/link an eligible guest booking. | P0 | Claim requires verified contact or single-use secure claim mechanism; no auto-link based only on unverified phone/email. |
| CUS-003 | Customer Hub lists only bookings linked to authenticated customer. | P0 | No cross-customer access via ID enumeration or changed URL. |
| CUS-004 | Customer can view booking detail, approved quotation, invoice/payment status, shared progress and delivery links. | P0 | Internal notes and other customers' information remain hidden. |
| CUS-005 | Customer can request correction/deletion through defined privacy process. | P1 | Request is recorded and routed for handling; legal retention exceptions are respected. |

### 3.9 Subscription and entitlements

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| SUB-001 | Subscription is attached to workspace, not platform user. | P0 | A user with multiple workspaces can have different plans per workspace. |
| SUB-002 | Entitlement checks are enforced server-side. | P0 | Hiding UI is not the only enforcement. |
| SUB-003 | Plan, trial, active, past_due, cancelled and grace states are represented. | P0 | Feature access follows documented policy; no silent data deletion on downgrade. |
| SUB-004 | Customer accounts remain free. | P0 | Customer Hub does not require customer subscription. |

### 3.10 Reporting and activity

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| REP-001 | Owner sees counts for new requests, confirmed bookings, active jobs, completed jobs, and outstanding payments. | P0 | Values are workspace-scoped and based on documented definitions. |
| REP-002 | Important actions create an activity log. | P0 | Actor, action, entity, timestamp and safe metadata are available. |

## 4. Non-functional requirements

| ID | Requirement | MVP expectation |
|---|---|---|
| NFR-001 Security | Server-side authorization for every private resource and action. | Mandatory before pilot. |
| NFR-002 Tenant isolation | Every workspace-owned query is scoped and tested. | Mandatory; negative tests included in CI. |
| NFR-003 Reliability | Core booking, quotation, job, and payment writes are transactional where needed. | No partial state on failed critical transaction. |
| NFR-004 Performance | Common business-console list/detail endpoints should feel responsive under expected pilot load. | Establish measurable p95 target after stack and hosting decision; avoid premature arbitrary SLA. |
| NFR-005 Accessibility | Keyboard navigable controls, labels, focus states, contrast, semantic forms. | WCAG 2.2 AA as design target where practical. |
| NFR-006 Localization | IDR formatting, Asia/Jakarta default, Indonesian UI text. | Avoid hard-coded locale assumptions in domain logic. |
| NFR-007 Auditability | Sensitive operations record actor and timestamp. | Required for membership, booking, quotation, invoice, payment and access actions. |
| NFR-008 Maintainability | Modular boundaries and typed contracts. | No unnecessary microservices. |
| NFR-009 Privacy | Data minimization, retention, purpose limitation, customer rights workflow. | Required for pilot handling personal data. |
| NFR-010 Backup | Documented backup and restore test. | Required before storing real customer data at scale. |

## 5. Global acceptance criteria

- A business owner can set up a workspace, create at least one service of each booking model, and publish the public page.
- A guest can submit appointment, event, and project requests.
- An authorized admin can create and send a quotation, accept it through customer link, and confirm/convert the work.
- A job can be assigned, updated, delivered, and completed.
- An invoice can accept multiple payment records and show unpaid/partial/paid correctly.
- A global customer account can claim eligible bookings and see only its own bookings across workspaces.
- A member of another workspace cannot access tenant data, even with a guessed resource identifier.
- Subscription limits are enforced server-side and do not delete historical business records.
