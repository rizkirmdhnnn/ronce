# 15 — Decision Log and Open Questions

## 1. Accepted decisions

| ID | Decision | Status |
|---|---|---|
| D-001 | Product is horizontal SaaS with creative services as initial entry market. | Accepted |
| D-002 | One workspace represents one business/brand. | Accepted |
| D-003 | Subscription is billed per workspace. | Accepted |
| D-004 | A platform user can own or join multiple workspaces. | Accepted |
| D-005 | Booking model is configured per service. | Accepted |
| D-006 | Supported booking models: appointment, event/date-based, project/quote-based. | Accepted |
| D-007 | Customer account is global, free, optional and guest booking remains supported. | Accepted |
| D-008 | Workspace customer profile is tenant-scoped; no automatic cross-business sharing. | Accepted |
| D-009 | Booking, job and payment are distinct entities and state machines. | Accepted |
| D-010 | MVP records manual payments; provider integration is adapter-based. | Accepted |
| D-011 | MVP uses external links for large deliverables. | Accepted |
| D-012 | Marketplace, native mobile apps, full accounting and AI features are out of MVP. | Accepted |
| D-013 | Initial pricing hypothesis: Free/Trial, Starter Rp99k, Studio/Team Rp249k, Business Rp499k per month. | Hypothesis; not locked |
| D-014 | Initial ICP screening: creative businesses with approximately 2–20 team members. | Hypothesis; not locked |
| D-015 | Preserve Laravel 13 + Inertia React 3 + PostgreSQL modular monolith; see `docs/adr/ADR-001-application-stack.md`. | Accepted |
| D-016 | Tenant context is resolved server-side from `/w/{workspaceSlug}` + active membership; cross-tenant IDs return 404. | Accepted |
| D-017 | Customer identity uses a separate `customer` auth guard and `customer_accounts` table; no shared session with staff. | Accepted |
| D-018 | STAFF/FREELANCER console access is assignment-only (jobs/tasks/calendar), narrower than the read matrix. | Accepted (MVP) |
| D-019 | Appointment capacity is workspace-wide in MVP; PostgreSQL exclusion constraint protects confirmed bookings. | Accepted (MVP) |
| D-020 | Quotation acceptance creates a `PENDING_REVIEW` booking; business still confirms schedule/scope. | Accepted |
| D-021 | Invoice schedules must not exceed invoice total; issue requires exact reconciliation or creates one full schedule. | Accepted |
| D-022 | Subscription plan changes are manual, owner-only baseline without a billing provider. | Accepted (MVP) |
| D-023 | Public requests require email or phone; email is required for customer account verification/claim. | Accepted |

## 2. Open technical decisions

| ID | Topic | Default to use unless evidence says otherwise | Owner |
|---|---|---|---|
| O-001 | Existing repository/stack | Preserve existing stack if usable; otherwise propose greenfield baseline in ADR. | Coordinator |
| O-002 | Auth method | Use established framework/provider; avoid custom auth implementation. | Engineering |
| O-003 | Database tenancy enforcement | Shared relational database with explicit workspace scoping and negative tests; add database RLS if safely supported. | Engineering |
| O-004 | Public identifiers | Opaque public slugs/IDs distinct from internal keys. | Engineering |
| O-005 | Customer verification | Email or phone verification plus secure claim link. | Product/Security |
| O-006 | Payment gateway | Manual-first; compare providers before selecting one. | Product/Finance |
| O-007 | WhatsApp approach | Manual click-to-chat first; official API/partner only after cost and policy review. | Product/Ops |
| O-008 | Invoice numbering | Workspace-scoped sequence with concurrency-safe allocation. | Engineering |
| O-009 | Timezone implementation | UTC timestamps plus workspace timezone and explicit local date/time semantics. | Engineering |
| O-010 | Subscription billing provider | Select after cost, webhook and operational review; entitlements independent of provider. | Product/Engineering |

## 3. Open product questions

- Whether project-based requests create a booking automatically after quote acceptance or require a separate schedule confirmation.
- Whether appointment MVP uses staff-level capacity, service-level capacity, or both.
- Whether event-date requests need a soft-hold state and for how long.
- Whether package pricing is fixed, starting-from, or quote-required by default per template.
- Which customer contact method is required at public submission, and which must be verified before claim.
- Which fields are customer-visible in job progress and how each milestone is configured.
- Whether manual payment proof upload is needed at MVP or whether admin-only recording is sufficient.
- Whether the first paid beta needs a payment gateway integration or can use manual recording.
- What plan limits are actually needed after usage observation.

## 4. Change control

Any change that affects tenant boundaries, customer identity, booking/job/payment lifecycle, pricing logic, permission or financial integrity requires:
1. A written change proposal.
2. Impact assessment on PRD/domain/API/security/tests.
3. A decision owner.
4. Updated decision log and affected documents.
5. Regression tests for old behavior.

Do not introduce product behavior solely because a subagent finds it easier to implement.
