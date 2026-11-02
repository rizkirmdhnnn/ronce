# 09 — Logical Architecture and Architecture Decision Records

## 1. Architecture goals

- Deliver an understandable MVP quickly without creating a monolith that has no boundaries.
- Preserve strict tenant isolation.
- Keep booking, job, payment, and notification workflows consistent.
- Allow future booking models and provider integrations without rewriting core domain logic.
- Support asynchronous notifications/webhooks while keeping critical domain writes transactional.
- Keep operational cost and deployment complexity appropriate for an early SaaS.

## 2. Recommended logical architecture

```mermaid
flowchart TB
  subgraph Client Surfaces
    BC[Business Console]
    PB[Public Booking Pages]
    CH[Customer Hub]
  end
  subgraph Application Layer
    API[API / Application Services]
    AUTH[Identity & Authorization]
    TENANT[Tenant Context Resolver]
  end
  subgraph Domain Modules
    WS[Workspace & Membership]
    CAT[Service Catalog]
    CRM[CRM & Customer Identity]
    BOOK[Booking Engine]
    QUOTE[Quotation]
    JOB[Job & Team Operations]
    FIN[Finance & Payment Records]
    SUB[Subscription & Entitlements]
  end
  subgraph Infrastructure
    DB[(Relational Database)]
    QUEUE[Queue / Outbox]
    CACHE[Cache / Rate Limit]
    FILES[Object Storage / External File Links]
    ADAPT[Provider Adapters]
  end
  subgraph External Providers
    MSG[Email / WhatsApp]
    PAY[Payment Gateway]
    CAL[Calendar]
  end
  BC --> API
  PB --> API
  CH --> API
  API --> AUTH
  API --> TENANT
  API --> WS
  API --> CAT
  API --> CRM
  API --> BOOK
  API --> QUOTE
  API --> JOB
  API --> FIN
  API --> SUB
  WS --> DB
  CAT --> DB
  CRM --> DB
  BOOK --> DB
  QUOTE --> DB
  JOB --> DB
  FIN --> DB
  SUB --> DB
  API --> QUEUE
  QUEUE --> ADAPT
  ADAPT --> MSG
  ADAPT --> PAY
  ADAPT --> CAL
  API --> CACHE
  API --> FILES
```

## 3. Deployment shape

Recommended initial shape: one web application plus one modular backend/application API (or one deployable full-stack app if the existing repository strongly favors it), one relational database, one background worker, optional cache, and external provider adapters.

Avoid microservices at MVP. Module boundaries are logical/code-level boundaries first. Split deployment only after throughput, team ownership, or reliability requirements justify it.

## 4. Technology selection policy

The coordinator agent must first inspect the repository:
- Existing framework and package manifests.
- Existing auth, database, migrations, UI system, tests, lint/format, CI/CD.
- Existing environment/deployment assumptions.

**If a usable stack already exists, preserve it.** Do not rewrite a working repository to match a preferred technology.

If the repository is greenfield, use this reference baseline unless there is a documented reason not to:
- Web: Next.js App Router + TypeScript.
- UI: Tailwind CSS, accessible component primitives (existing library if present), lucide-react icons.
- Backend: Laravel API as the default business backend if the team wants explicit backend separation and operational admin ecosystem; alternatively use a typed TypeScript backend only if repository/team constraints make it materially simpler. Choose one; do not maintain duplicate business logic in Next.js and a second backend.
- Database: PostgreSQL.
- Queue/cache: Redis-compatible queue/cache only when needed for jobs, rate limit, or outbox processing.
- File storage: S3-compatible object storage only for files actually uploaded; MVP may store external links.
- API: versioned REST with OpenAPI.
- Runtime: containerized local development and reproducible deployment.

This is a proposal, not a forced stack. The selected stack must be recorded in ADR-001 before scaffolding.

## 5. Module responsibilities

| Module | Owns | Must not own |
|---|---|---|
| Identity | Platform user authentication and customer account identity. | Workspace business record authorization by itself. |
| Workspace | Tenant, membership, invitation, settings. | Booking lifecycle. |
| Catalog | Services, packages, add-ons and booking configuration. | Customer payment state. |
| CRM | Workspace customer profiles and account links. | Cross-tenant customer notes. |
| Booking | Inquiry, availability, quotation/booking coordination and transitions. | Job task execution details. |
| Job | Job, assignment, tasks, delivery milestones. | Invoice payment truth. |
| Finance | Invoice, payment schedule, payment records and allocation. | Booking availability. |
| Subscription | Plans, entitlements and workspace subscription. | Authentication/identity. |
| Notification | Outbox, templates, delivery attempts. | Domain state decisions. |

## 6. Architecture Decision Records

### ADR-001 — Application stack
- **Status:** Open until repository inspection.
- **Decision needed:** Preserve existing stack or select greenfield reference baseline.
- **Criteria:** team familiarity, deployment simplicity, transaction handling, authorization, testability, cost, and maintainability.
- **Required output:** selected stack, rejected alternatives, rationale, migration implications.

### ADR-002 — Multi-tenancy strategy
- **Recommendation:** shared database/shared schema with explicit `workspace_id` scoping and defense-in-depth. Database row-level security may be added if the stack supports it safely, but application-level checks remain mandatory.
- **Status:** Recommended.
- **Trade-off:** lower cost and easier cross-workspace membership; requires disciplined tenant enforcement and test coverage.

### ADR-003 — Modular monolith
- **Recommendation:** one deployable application/domain backend with explicit modules and contracts.
- **Status:** Recommended.
- **Trade-off:** simpler operations; boundaries must be maintained to prevent a tangled codebase.

### ADR-004 — Booking and job separation
- **Recommendation:** separate entities and state machines.
- **Status:** Fixed product decision.

### ADR-005 — Payment provider strategy
- **Recommendation:** payment provider adapter and canonical internal payment events. Begin with manual payment recording; integrate one provider after provider selection.
- **Status:** Partially open.

### ADR-006 — Customer account linking
- **Recommendation:** optional global account; verified identity or secure claim token; never automatic link by unverified contact.
- **Status:** Fixed product decision.

### ADR-007 — File delivery
- **Recommendation:** external links in MVP; do not host large media by default.
- **Status:** Fixed product decision.

## 7. Data access pattern

- Application service receives authenticated principal and workspace context.
- Authorization verifies membership/permission.
- Repository/query layer always receives explicit tenant scope for tenant-owned resources.
- Domain service validates state transition and business invariants.
- Transaction commits domain writes and outbox event.
- Worker sends notifications/provider calls idempotently.

## 8. Cross-cutting concerns

- Correlation/request ID from edge through API, worker and logs.
- Audit log for sensitive actions.
- Outbox for reliable post-commit notifications.
- Idempotency for public submission and external webhook.
- Centralized error mapping.
- Health/readiness endpoints.
- Secrets through environment/secret manager, never committed.
