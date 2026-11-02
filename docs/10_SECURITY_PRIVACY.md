# 10 — Security, Privacy, and Tenant Isolation

## 1. Security objectives

- Prevent any user, customer, staff member, or integration from accessing another tenant's private data without explicit authorized scope.
- Prevent customers from accessing another customer's booking.
- Prevent workspace staff from accessing jobs outside their role/assignment.
- Preserve integrity of quotations, bookings, invoices, payments, and audit history.
- Minimize personal data and control where it is stored/shared.

## 2. Data classification

| Class | Examples | Handling |
|---|---|---|
| Public business data | Published profile, public service descriptions, public package starting price. | Public read allowed only for published fields. |
| Workspace confidential | Customer list, inquiry, quotation drafts, job briefs, staff assignments. | Tenant-scoped and permission-controlled. |
| Customer private | Contact details, invoice, payment proof, booking details. | Customer ownership/secure token; least privilege. |
| Financial sensitive | Payment reference, proof, refund, cost, margin. | Finance capability and audit. |
| Authentication secrets | Password hash, OTP, session tokens, API keys. | Never log or expose; secure secret handling. |
| Sensitive personal data | Any sensitive or high-risk information collected for a specific service. | Avoid by default; collect only with documented purpose and appropriate legal review. |

## 3. Tenant isolation requirements

- Resolve tenant context from authenticated membership and trusted route/session context.
- Do not trust arbitrary client-supplied `workspace_id`.
- Scope every query, update, delete, export and background job to workspace.
- Verify child and parent record belong to same workspace.
- Include workspace in cache keys and object-storage paths/policies.
- Include tenant context in queue jobs; revalidate before processing.
- Scope search indexes and analytics data.
- Do not expose sequential tenant IDs as an access-control mechanism.
- Write negative tests for every major tenant-owned resource.

## 4. Threat model snapshot

| Threat | Example | Control |
|---|---|---|
| IDOR/BOLA | Change booking ID in URL to access another customer/workspace record. | Server authorization, scoped lookup, negative tests. |
| Tenant confusion | User changes workspace header/path. | Membership validation, context binding, scope checks. |
| Role escalation | Staff calls owner-only endpoint. | Capability policy server-side; deny by default. |
| Account linking abuse | Attacker claims booking using another person's phone/email string. | Verified proof, single-use claim token, rate limit, audit. |
| Public form spam | Automated request flood. | Rate limiting, anti-abuse controls, validation, optional challenge. |
| Webhook spoof/replay | Fake payment callback or repeated event. | Signature verification, event dedupe, idempotency. |
| Sensitive link leakage | Guest token appears in logs/referrer. | High entropy, narrow scope, expiry/revoke, no token logging, safe referrer policy. |
| Support overreach | Support staff views customer/business data without purpose. | Time-bound access, approval where appropriate, reason, audit. |
| Notification leakage | Email preview reveals private data. | Minimal content, secure links, recipient verification. |
| Data loss | Incorrect delete, migration, or incident. | Backup, restore testing, append-oriented finance, soft archive. |

## 5. Authentication and session controls

- Follow existing secure auth framework defaults; do not implement custom cryptography.
- Passwords must use a modern password hashing scheme if password auth is used.
- OTPs/magic links must be short-lived, single-use, rate-limited and stored safely.
- Revoke sessions on password/security changes and member removal where appropriate.
- Avoid account enumeration in public auth flows.
- Enforce CSRF protections where cookie-based sessions require them.
- Use secure cookies, TLS, and appropriate session lifetime.

## 6. Authorization and audit

- Use deny-by-default permissions.
- Separate workspace role permissions from customer ownership checks.
- Separate platform support access from normal tenant roles.
- Audit: member invite/role change/removal, workspace setting changes, quotation acceptance, booking transition, invoice issue/void, payment verification/reversal, data export, support access, identity linking.
- Audit logs must not contain passwords, OTPs, full payment credentials, or unnecessary message content.

## 7. Privacy and Indonesian PDP readiness

This is a product/engineering checklist, not legal advice. The legal role of platform and business customer must be assessed per processing purpose.

- Keep a data inventory: categories, purposes, source, recipients, retention, storage location and processors.
- Define the platform's and workspace customer's roles as controller/processor where applicable.
- Provide clear privacy notices and separate service/operational communication from marketing consent.
- Support data subject access/correction/deletion requests through a verified workflow.
- Define lawful retention and exceptions for invoices, payments, fraud/security and legal claims.
- Review subprocessors such as email, messaging, analytics, hosting, database, storage and payment providers.
- Evaluate cross-border transfer requirements and vendor contracts.
- Determine whether a DPIA/impact assessment, DPO function or other specific obligation applies based on processing risk and legal advice.
- Have incident response and breach notification procedures reviewed before real customer data is processed at scale.

## 8. Secure customer account linking

- Contact match alone is insufficient if contact is unverified.
- Claim token is one-time, high entropy, purpose-bound, expiry-bound and revocable.
- Claim event records account, booking, channel, time and verification method without logging the raw token.
- If booking recipient differs from booker, only the authorized identity should see the relevant customer data.
- Support staff cannot silently link accounts without a documented, auditable support process.

## 9. File and attachment safety

- Validate type, size, and allowed sources.
- Store uploaded file under tenant-scoped namespace and enforce access policy.
- Prefer short-lived signed URLs for private uploads.
- Scan or quarantine untrusted uploads if file upload is enabled.
- Do not accept arbitrary remote URL fetches that could create SSRF.
- MVP should prefer external links over internal storage for large media.

## 10. Security test gate

Before pilot, run:
- Cross-tenant read/update/delete tests.
- Cross-customer booking claim/access tests.
- Staff/freelancer permission tests.
- Secure token replay/expiry/revocation tests.
- Webhook signature and duplicate event tests (when integrated).
- Public endpoint rate-limit tests.
- Sensitive data log review.
- Backup restore test.
