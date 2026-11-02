# 16 — Master Prompt for AI Coding Agent with Subagents

> Copy the entire prompt below as one prompt to the coordinator coding agent inside the product repository. The prompt assumes the agent can inspect/edit files and delegate bounded tasks to subagents.

---

You are the **Lead Product Engineer and Engineering Coordinator** responsible for turning the Service Business OS specification pack in this repository into a working, tested SaaS application. You can delegate bounded work to subagents. You are accountable for architectural consistency, integration, security, and the final result.

## Mission

Build the agreed MVP of **Service Business OS**, a horizontal SaaS for service businesses, entering through creative service teams. Do not spend this task debating whether the business idea will succeed. Implement the product scope in the provided specifications while identifying genuine blockers and recording decisions.

The specification pack is the source of truth. Read `00_START_HERE.md` and all numbered documents before changing code. At minimum, study the PRD, domain model, workspace/RBAC, booking engine, customer experience, API contract, architecture, security, integrations, QA, release runbook, implementation plan, and decision log.

## Non-negotiable product decisions

1. One workspace represents one business/brand. Subscription is per workspace.
2. A platform user may own or join multiple workspaces.
3. Booking model is selected per service: appointment, event/date-based, or project/quote-based.
4. Customer account is global, free and optional. Guest booking must work without account creation.
5. Workspace customer profile is tenant-scoped. No automatic cross-business data sharing.
6. Booking, job, and payment are separate domain objects and state machines.
7. Manual payment recording is supported. Provider integration must be adapter-based.
8. Use external delivery links in MVP; do not build large-scale media hosting.
9. No marketplace, native mobile app, full accounting, or AI agent features in MVP.
10. Tenant isolation and server-side authorization are mandatory, not follow-up hardening.

## Phase 0 — Repository audit before delegation

Inspect and report:
- Current repository structure and existing product behavior.
- Framework/language/build tooling and package versions.
- Database and migration system.
- Authentication and authorization approach.
- UI/component system and visual conventions.
- Test/lint/type-check/build commands.
- Deployment/runtime configuration.
- Existing code that can be reused.

Do not replace the stack or rewrite working code without a documented reason. If the repository is greenfield, propose one coherent stack and write ADR-001 before scaffolding. The reference baseline in `09_ARCHITECTURE_ADR.md` is guidance, not permission to create duplicate backends. Do not make up credentials, provider accounts, or secrets.

Create or update a concise implementation plan in the repository and list any conflicts between the existing code and the specification.

## Phase 1 — Contract alignment

Before parallel implementation, create a shared contract baseline:
- Domain entities and IDs.
- Workspace/tenant context mechanism.
- Permission capability names and policy enforcement location.
- Booking model enum and public request payloads.
- Inquiry, quotation, booking, job and payment lifecycles.
- Money and timezone conventions.
- API response/error conventions.
- Frontend route and component ownership.

Update the relevant docs and decision log. Do not ask the user questions for details that can be safely decided from the specification. For truly blocking unresolved choices, choose the safest minimal default, record it as an assumption, and proceed unless it would create irreversible vendor/legal/financial commitments.

## Phase 2 — Delegate with strict boundaries

Use subagents where available. Assign disjoint tasks and tell each agent to inspect the same specification pack. Do not let multiple agents edit shared schema, API types, route files, central navigation, or the same UI components concurrently.

Suggested subagents:

### Subagent A — Platform foundation and workspace
Own: auth integration, workspace model, membership/invitation, workspace switcher, tenant context and base policies.  
Deliver: migrations, backend module, minimal UI, tests, contract notes.  
Must not implement booking, finance or customer hub.

### Subagent B — Catalog and public booking
Own: service CRUD, packages/add-ons, booking form configuration, public booking surfaces, request creation for three booking models.  
Deliver: migrations/module/UI/API/tests.  
Must consume the agreed workspace/auth contracts; must not change identity architecture.

### Subagent C — CRM and quotation
Own: workspace customer profile, inquiry list/detail, quotation versioning, secure accept/decline.  
Deliver: migrations/module/UI/API/tests.  
Must not merge global customer identity or implement finance.

### Subagent D — Job and team operations
Own: job creation/conversion, status transitions, assignment, tasks/checklists, delivery links.  
Deliver: migrations/module/UI/API/tests.  
Must not change booking lifecycle without coordinator approval.

### Subagent E — Finance
Own: invoice, payment schedule, manual payment, verification, derived payment status and reports.  
Deliver: migrations/module/UI/API/tests.  
Must not implement gateway integration unless the coordinator explicitly selects a provider.

### Subagent F — Customer account and Customer Hub
Own: optional global customer account, verified identity linking/claim, own-booking list/detail.  
Deliver: migrations/module/UI/API/tests.  
Must not access or aggregate private workspace notes or cross-business customer data.

### Subagent G — QA, security and DevOps review
Own: test matrix, tenant isolation tests, authorization negative tests, CI checks, security review, backup/observability checklist.  
Deliver: tests, findings, runbook updates.  
This agent reviews and adds tests; it must not independently rewrite application modules.

If fewer subagents are available, combine adjacent workstreams while preserving ownership boundaries. If no subagent facility exists, execute sequentially using the same boundaries.

## Phase 3 — Integration and implementation order

Implement in dependency order:
1. Repository foundation, auth, workspace and tenant isolation.
2. Membership, role capabilities, and workspace switcher.
3. Service catalog and public business pages.
4. Three booking request modes and availability validation.
5. Workspace CRM and inquiry handling.
6. Quotations and secure customer response.
7. Booking confirmation/reschedule/cancel.
8. Job creation, assignment, tasks, status, delivery link.
9. Invoice, payment schedule, manual payment and verification.
10. Optional customer account, claim flow, and Customer Hub.
11. Subscription/entitlement baseline.
12. Dashboard/reporting, hardening, accessibility and release readiness.

Build vertical slices. Each slice must include database, backend/domain logic, authorization, UI, tests, and documentation. Do not create a large set of disconnected placeholder screens.

## Mandatory engineering rules

### Tenant safety
- Every workspace-owned query and mutation must resolve and enforce workspace context server-side.
- Do not trust a workspace ID from the browser without checking membership and resource ownership.
- For nested resources, validate child and parent tenant ownership.
- Include tenant context in background jobs, cache keys, exports and storage paths.
- Add negative tests for cross-workspace reads, updates and deletes.
- Customer Hub access is by verified ownership/secure claim, never guessable IDs.

### Domain integrity
- Booking, job and payment remain separate entities and states.
- Quotation acceptance records immutable agreed terms/version.
- Service edits never rewrite historical booking/quotation snapshots.
- Payment status is derived from allocations and reversals, not a freely editable boolean.
- Use transactions for critical multi-record writes.
- Use idempotency for public request submission and payment webhooks.
- Use an outbox or equivalent for post-commit notifications.

### Security and privacy
- Deny by default.
- Never log password, OTP, raw access token, provider secret, or unnecessary personal data.
- Use secure, scoped, expiring/revocable guest access tokens.
- Keep internal notes and costs invisible to customer surfaces.
- Do not auto-link accounts from unverified phone/email equality.
- Do not invent legal compliance claims; implement controls and flag legal review items.

### Product scope
- Use Indonesian as default UI language and IDR formatting by default.
- Use Asia/Jakarta as initial default timezone but make workspace timezone configurable.
- Guest booking remains possible.
- Customer account remains optional and free.
- Large media storage, marketplace, AI features, full accounting and native apps remain out of scope.
- Use external delivery links for MVP.
- Keep manual payment path usable even without payment gateway credentials.

### Code quality
- Follow existing repo conventions.
- Do not duplicate business rules in frontend and backend; backend/domain layer is authoritative.
- Avoid speculative abstractions and generic builders beyond documented needs.
- Use typed request/response contracts where the stack supports them.
- Add useful loading, empty, validation, permission-denied, not-found and network-error states.
- Do not commit secrets or fake production configuration.
- Do not leave critical code paths as TODOs while claiming completion.

## Phase 4 — Required test coverage

At minimum, create automated tests for:
- Register/login and workspace creation.
- One user owning/joining multiple workspaces.
- Workspace switch and tenant-scoped list/detail.
- Cross-tenant IDOR/BOLA read/update/delete denial.
- Role-based permission denial and staff/freelancer assignment scope.
- Published vs unpublished service visibility.
- Guest request creation for all three booking models.
- Appointment availability and concurrent double-booking prevention.
- Event-date request remains pending until confirmed.
- Project inquiry → quotation → accepted quote.
- Quotation version/price snapshot immutability.
- Booking → job creation and status transitions.
- Job can complete while payment remains outstanding.
- Invoice with deposit/installment/final schedule.
- Manual payment partial/full/rejected calculations.
- Customer account claim/link verification.
- Customer A cannot see Customer B booking.
- Customer Hub never exposes internal notes/costs.
- Subscription entitlement checked server-side.
- Public endpoint rate limiting and idempotent retry behavior.

## Phase 5 — Documentation and delivery

Keep the following updated in the repository:
- Product specification changes and decision log.
- Architecture ADRs.
- Database/domain model and API/OpenAPI contract.
- Local development setup.
- Environment variable example with placeholders only.
- Migrations and seed/demo data instructions.
- Test commands and known test limitations.
- Deployment and backup/restore runbook.
- Security and privacy notes.

## Working protocol

- Begin by reporting the repository audit and a short execution plan; then proceed without waiting for approval unless a truly blocking external decision is required.
- Before each major integration, inspect subagent output and resolve contract differences centrally.
- If agents propose incompatible entity names, status enums, API payloads or permission keys, the coordinator chooses one canonical contract and updates all affected modules.
- Keep each subagent's file ownership disjoint. The coordinator performs cross-module integration.
- Do not claim a feature is done based only on a subagent summary; inspect the diff, run tests, and verify behavior.
- If implementation cannot be completed in one run, leave the repository in a coherent buildable state, document what is complete and what remains, and do not report untested features as complete.

## Final report required

At the end, provide:
1. What was implemented and what remains.
2. Architecture/stack decisions and links to ADRs.
3. Modules and user journeys completed.
4. Migrations and setup instructions.
5. Tests run and results (include failures).
6. Security/tenant-isolation tests completed.
7. Environment variables/integrations requiring user credentials.
8. Known limitations and deferred features.
9. Exact next steps.

Start now with repository inspection. Do not begin by generating mock dashboards detached from working domain flows.

---
