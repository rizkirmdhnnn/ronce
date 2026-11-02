# 14 — Implementation Plan and Work Breakdown

> **Implementation note (2 November 2026):** The MVP vertical slices in this
> plan were implemented in the existing Laravel/Inertia repository. See
> `18_IMPLEMENTATION_STATUS.md` for delivered scope, test evidence, assumptions
> and remaining items. The sequence below remains the backlog reference.

## 1. Execution approach

Implement in vertical slices. Each slice should deliver a working user journey end-to-end, including schema, domain logic, API, UI, authorization, tests and documentation. Avoid building all tables first and postponing integration/testing until the end.

## 2. Workstreams and ownership boundaries

| Workstream | Owns | Dependencies |
|---|---|---|
| A. Repository & platform foundation | Stack audit, app setup, auth, base UI, CI, environment. | None. |
| B. Workspace & access control | Tenant, membership, invitations, policies, switcher. | A. |
| C. Catalog & public experience | Services, packages, forms, public pages. | B. |
| D. Booking engine | Appointment/event/project request flows, availability, conflicts. | B, C. |
| E. CRM & quotation | Workspace customer profiles, inquiry, quotation, acceptance. | B, C, D. |
| F. Job operations | Job, assignment, task, status, delivery link. | E. |
| G. Finance | Invoice, payment schedule, manual payment, verification. | E, F. |
| H. Customer Hub | Global account, identity linking, customer booking view. | A, B, D, E, G. |
| I. Subscription | Workspace plan, entitlement checks, trial/active/past_due. | B. |
| J. QA/security/release | Cross-cutting tests, observability, backup and runbook. | All workstreams progressively. |

## 3. Suggested implementation phases

### Phase 0 — Repository audit and architecture lock
- Inspect existing repo and toolchain.
- Document current architecture and reuse opportunities.
- Decide stack only if greenfield or current stack is inadequate.
- Define local development and CI baseline.
- Produce ADR-001 and update this plan.

**Exit:** clean local setup, test/build/lint commands documented, module skeleton agreed.

### Phase 1 — Identity and workspace foundation
- Authentication integration.
- Workspace, membership, roles/capabilities.
- Workspace switcher and context resolution.
- Tenant-scoped base query/repository pattern.
- Negative tenant access tests.

**Exit:** one user can create/join/switch workspaces without data leakage.

### Phase 2 — Catalog and public booking
- Service CRUD and publish lifecycle.
- Packages/add-ons and custom form fields.
- Public workspace/service pages.
- Appointment request.
- Event/date request.
- Project inquiry request.
- Rate limiting and idempotency.

**Exit:** guest can submit every model; admin can view request.

### Phase 3 — CRM and quotation
- Workspace customer profile and matching strategy.
- Inquiry list/detail.
- Quotation editor, versioning and secure customer response.
- Booking confirmation/reschedule/cancel.

**Exit:** request-to-quote-to-confirmed-booking journey works.

### Phase 4 — Job and team operations
- Job creation/conversion.
- Assignment, tasks/checklist, status timeline.
- Delivery link and customer-visible progress.

**Exit:** confirmed work can be assigned and completed.

### Phase 5 — Finance
- Invoice and payment schedule.
- Manual payment record/verification.
- Derived payment status and outstanding views.

**Exit:** deposit/partial/final payment are correct and auditable.

### Phase 6 — Customer Hub and subscription
- Optional global customer account.
- Verification and booking claim.
- Customer Hub booking list/detail.
- Workspace subscription and entitlement enforcement.

**Exit:** customer sees only own linked bookings; plan limits are enforced server-side.

### Phase 7 — Hardening and pilot
- Security test sweep, load smoke, accessibility, backup restore, observability.
- Onboarding docs, support and legal readiness.
- Pilot deployment and feedback instrumentation.

**Exit:** P0 requirements and release gates satisfied.

## 4. Critical dependency order

```mermaid
flowchart TD
  A[Repository audit and stack ADR] --> B[Auth and workspace context]
  B --> C[RBAC and tenant isolation]
  C --> D[Service catalog]
  D --> E[Public booking requests]
  E --> F[CRM and quotation]
  F --> G[Booking confirmation]
  G --> H[Job and team assignment]
  H --> I[Invoice and payment records]
  B --> J[Customer account identity]
  G --> K[Customer booking access]
  J --> K
  I --> K
  B --> L[Subscription and entitlements]
  D --> L
  E --> M[QA/security hardening]
  F --> M
  H --> M
  I --> M
  K --> M
  L --> M
```

## 5. Vertical-slice acceptance order

1. User creates workspace and publishes service.
2. Guest submits request for one booking model.
3. Admin reviews request and sends quotation.
4. Customer accepts quotation.
5. Admin confirms booking and creates job.
6. Manager assigns crew and staff updates job.
7. Finance issues invoice and records deposit/final payment.
8. Customer sees permitted status/payment/delivery.
9. Repeat for all three booking models and multi-tenant/role scenarios.

## 6. AI subagent ownership policy

A coordinator may delegate work, but each subagent must own a disjoint output boundary. Examples:
- Product/PRD agent: requirements and acceptance criteria only.
- Domain agent: entity/state model and migration proposal only.
- Workspace/security agent: tenant, RBAC and security review only.
- Booking agent: booking rules and booking module only.
- UX agent: screens and UI flows only.
- QA agent: tests and acceptance coverage only.

The coordinator owns integration and final code edits across shared contracts. Do not allow two agents to independently modify the same schema, route, component, or shared type. Agree contracts first, then delegate implementation.

## 7. Task completion report format

Each workstream must report:
- Scope completed.
- Files created/changed.
- Database migrations.
- API/UI contract changes.
- Tests added and commands run.
- Known gaps and assumptions.
- Security/tenant boundary considerations.
- Dependencies for the next workstream.
