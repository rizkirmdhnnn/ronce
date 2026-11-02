# Service Business OS — Development Handoff Pack

**Document set:** Engineering & Product Specification  
**Version:** 0.1  
**Date:** 2 November 2026  
**Status:** Baseline for AI-assisted implementation; open questions are explicitly marked.  
**Working product name:** Service Business OS (name/brand TBD)

## Purpose

This package translates the agreed business direction into implementation-ready product and engineering documents. It is intended to be used inside the product repository by a coordinator coding agent that can delegate bounded tasks to subagents.

This is not a market validation plan. The current instruction is to proceed with implementation while preserving the agreed scope and avoiding unnecessary speculative features.

## Read in this order

1. `01_PRODUCT_BRIEF.md` — product context and fixed decisions.
2. `02_PRD.md` — functional scope, requirements, and acceptance criteria.
3. `03_DOMAIN_MODEL.md` — entities, relationships, invariants, and state machines.
4. `04_WORKSPACE_IDENTITY_RBAC.md` — identity, tenant boundaries, roles, and authorization.
5. `05_BOOKING_ENGINE_SPEC.md` — appointment, event/date-based, and project/quote-based behavior.
6. `06_CUSTOMER_EXPERIENCE.md` — guest booking, customer account, secure claim, and Customer Hub.
7. `07_BUSINESS_CONSOLE_SPEC.md` — business-side information architecture and workflows.
8. `08_API_CONTRACT.md` — API resource boundaries and contract conventions.
9. `09_ARCHITECTURE_ADR.md` — logical architecture and technology decision policy.
10. `10_SECURITY_PRIVACY.md` — security, tenant isolation, and privacy requirements.
11. `11_INTEGRATIONS.md` — payment, messaging, calendar, and file delivery boundaries.
12. `12_QA_ACCEPTANCE_TESTS.md` — test strategy and critical scenarios.
13. `13_DEVOPS_RELEASE_RUNBOOK.md` — environments, deployment, backup, and operations.
14. `14_IMPLEMENTATION_PLAN.md` — phased engineering backlog and dependencies.
15. `15_DECISION_LOG_AND_OPEN_QUESTIONS.md` — decisions that are fixed vs. still open.
16. `16_MASTER_AGENT_PROMPT.md` — the single prompt to give the coordinator agent.

## Fixed product decisions

| Area | Decision |
|---|---|
| Business direction | Horizontal SaaS, entering through creative service businesses |
| Workspace | One workspace represents one business/brand |
| Workspace billing | Subscription is charged per workspace |
| Multiple workspaces | One platform user can own or join multiple workspaces |
| Booking engine | Hybrid; booking model is selected per service |
| Booking models | Appointment, event/date-based, project/quote-based |
| Customer account | One optional global customer account across businesses |
| Guest booking | Must be supported; account creation is never mandatory to submit an initial request |
| Customer data | Workspace customer profile is tenant-scoped; no automatic cross-business sharing |
| Product focus | Balanced business operations and customer-facing booking experience |
| Core objects | Request/Inquiry, Quotation, Booking, Job, Payment, Workspace Customer Profile, Platform Customer Account |
| Payment MVP | Manual payment recording and verification; gateway integration behind an adapter when selected |
| File delivery MVP | External file links; do not build a large media storage product |
| Marketplace | Out of scope |

## Working assumptions for implementation

- Build a responsive web application first; do not create native mobile apps in this scope.
- Prefer a modular monolith for the first production version. Do not split into microservices without an explicit architecture decision.
- Use PostgreSQL or the repository's existing relational database. If the repository already has a database, preserve it unless a concrete blocker is documented.
- Enforce tenant scope server-side on every workspace-owned record and operation.
- Keep provider-specific integrations behind interfaces/adapters.
- Use Indonesian as the default UI language, with labels and data structures that can be localized later.
- Use `Asia/Jakarta` as the initial default workspace timezone, but store timestamps consistently and allow workspace timezone configuration.
- Prices use IDR by default; currency must be a workspace setting even if only IDR is enabled initially.

## Source-of-truth rules

1. If the existing repository has established architecture or conventions, inspect and reuse them. Do not rewrite the stack just because this pack contains a suggested baseline.
2. The documents in this pack are the product contract. If implementation discovers a contradiction, stop and record an ADR/change proposal rather than silently changing behavior.
3. `15_DECISION_LOG_AND_OPEN_QUESTIONS.md` is the decision ledger. Update it when a meaningful decision is made.
4. The PRD and domain model outrank ad hoc comments or assumptions in code.
5. Do not invent external provider credentials, production secrets, merchant accounts, or legal approvals.
6. Do not mark a feature complete unless code, tests, migrations, and documentation are consistent.

## Definition of done for an implementation slice

- User story and acceptance criteria are satisfied.
- Tenant isolation and authorization are tested.
- Validation and error states are implemented.
- Database changes have reversible migrations where practical.
- API contracts and UI state are consistent.
- Tests cover happy path, permission denial, invalid input, and important edge cases.
- No secrets are committed.
- Documentation and decision log are updated.
- The coordinator reports changed files, tests run, known gaps, and the next dependency.
