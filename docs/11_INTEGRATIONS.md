# 11 — Integration Boundaries and Provider Strategy

## 1. General rule

Core domain logic must not depend directly on a specific provider SDK. Use provider adapters and canonical internal models. Provider failure must not create inconsistent booking/job/payment state.

## 2. Payment integration

### MVP
- Manual payment record with amount, currency, method, reference, received date, proof link/file where enabled, and verification actor/status.
- Payment schedules support deposit, installment, final payment.
- Payment status is derived from confirmed allocations and refunds.

### Later provider integration
Create a provider contract with operations equivalent to:
- Create checkout/payment instruction.
- Verify webhook signature.
- Normalize provider event.
- Query/reconcile transaction status.
- Refund where supported.

Canonical internal payment fields:
- Workspace, invoice, payment schedule/allocation.
- Provider name or `MANUAL`.
- Provider transaction/event reference.
- Amount and currency.
- Status.
- Paid/received timestamp.
- Raw event stored only with appropriate minimization/security controls.

Requirements:
- Webhook signature verification.
- Event ID deduplication/idempotency.
- Transactional state update.
- Reconciliation path for missing/out-of-order events.
- No raw card credentials stored.
- Provider fee and settlement are not assumed to equal invoice amount.

Provider selection is open. Compare local QRIS/bank transfer/VA/e-wallet coverage, fees, settlement timing, refund flow, webhook reliability, onboarding, merchant requirements, documentation and support. Do not hard-code a provider into the domain model.

## 3. Messaging integration

### MVP
- Click-to-WhatsApp/manual message links.
- Email notifications through one provider or existing repository service.
- In-app activity where feasible.

### Later
- Official WhatsApp Business Platform or approved partner route.
- Template management and approval.
- Consent/opt-out and notification category.
- Usage quota/cost meter per workspace.
- Retry/backoff and delivery state.

Do not use unofficial automation that risks business account suspension. Do not send marketing messages without the appropriate permission. Transactional messaging must be limited to relevant booking/payment events.

## 4. Calendar integration

MVP: internal calendar is the source of truth.

Later Google Calendar sync must define:
- One-way vs two-way sync.
- Which object types are synchronized.
- Conflict resolution and source-of-truth behavior.
- OAuth scope minimization and token storage.
- Disconnect/revoke behavior.
- Duplicate event prevention.
- Timezone conversion and all-day event semantics.

Do not advertise two-way sync until conflict behavior has been implemented and tested.

## 5. File delivery

MVP supports external URLs shared by business. Later integration may support Google Drive or S3-compatible object storage.

- Store link label, URL, visibility (`INTERNAL` or `CUSTOMER_SHARED`), creator, and timestamp.
- Validate schemes and prevent unsafe server-side URL fetching.
- Avoid exposing internal folder links.
- If file upload is enabled later, use tenant-scoped object keys, signed links, file size/type rules and malware controls.

## 6. Notification architecture

Use a transactional outbox or equivalent:
1. Domain transaction commits.
2. Notification event is persisted.
3. Worker loads event and resolves recipient/template.
4. Adapter sends using provider.
5. Attempt/status is stored.
6. Retry transient errors with bounded exponential backoff.
7. Permanent failure is visible to operations without rolling back domain state.

## 7. Integration test requirements

- Provider webhook with invalid signature is rejected.
- Duplicate webhook is idempotent.
- Out-of-order event does not regress a final payment state.
- Provider timeout does not duplicate payment creation.
- Revoked calendar token stops sync safely.
- Notification retry does not send repeated messages indefinitely.
- A workspace cannot use another workspace's provider credentials/configuration.
