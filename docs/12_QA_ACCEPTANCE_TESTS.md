# 12 — QA Strategy and Critical Acceptance Tests

## 1. Test pyramid

- Unit tests: domain rules, state transitions, money calculations, permission policies, booking availability.
- Integration tests: repositories, transactions, tenant scope, payment allocation, outbox and webhooks.
- API tests: request validation, auth, permission, idempotency and response contracts.
- UI/component tests: forms, error states, conditional fields and role-based actions.
- End-to-end tests: representative business and customer journeys.
- Security tests: BOLA/IDOR, tenant boundary, token claim and webhook abuse.

## 2. Critical end-to-end scenarios

### Scenario A — Workspace setup and publish
1. New user registers.
2. Creates workspace.
3. Completes profile and timezone.
4. Creates appointment service and publishes.
5. Public page displays service.
6. Unpublished/draft service is not visible.

Expected: workspace is owned by creator; no second tenant data is exposed.

### Scenario B — Guest appointment request
1. Customer opens public page.
2. Selects service and available slot.
3. Enters booker details.
4. Submits request without account.
5. Receives reference and secure link.
6. Admin views request in correct workspace.

Expected: no account requirement; slot is revalidated server-side; request is not falsely confirmed if manual review is required.

### Scenario C — Event/date-based request
1. Customer selects event service.
2. Enters date, time, location and package.
3. Submits request.
4. Admin reviews availability and confirms or quotes.

Expected: event date intent is preserved; pending request does not consume final capacity unless explicit hold policy exists.

### Scenario D — Project quote flow
1. Customer submits brief.
2. Admin creates quotation with line items and validity.
3. Customer accepts via secure link.
4. System records acceptance and creates/permits booking/job creation.

Expected: accepted quote snapshot is immutable and actor/time are auditable.

### Scenario E — Job fulfillment and finance
1. Confirmed booking generates job.
2. Manager assigns staff.
3. Staff updates tasks/status.
4. Finance issues invoice with deposit and final schedule.
5. Manual payment is recorded and verified.
6. Job is delivered/completed while final payment remains outstanding.

Expected: job status and payment status remain independent and correct.

### Scenario F — Customer account linking
1. Guest submits booking using contact.
2. Customer creates global account and verifies contact.
3. Customer claims eligible booking.
4. Customer sees the booking in Customer Hub.
5. Customer attempts to access another customer's booking.

Expected: own booking is visible; other booking is denied; no unverified auto-merge.

### Scenario G — Multi-workspace membership
1. User owns Workspace A and is staff in Workspace B.
2. Switches workspace.
3. Opens same-named resource ID route where possible.
4. Attempts direct API access to B while active context is A.

Expected: access follows membership and tenant scope; resource IDs never bypass context.

## 3. Permission matrix tests

Test each sensitive action for each role, not merely the UI visibility:
- Invite/remove member.
- Change service/price.
- Confirm/cancel/reschedule booking.
- View all vs assigned jobs.
- Create invoice.
- Verify payment.
- View finance reports.
- Export customers.
- Change subscription.
- View internal notes.
- Access customer detail using secure token.

## 4. Booking concurrency tests

- Two customers submit same exclusive slot concurrently.
- Two managers confirm overlapping reservations concurrently.
- Service duration changes while an old request is pending.
- Slot timezone crosses daylight/timezone boundary (even if initial deployment uses one timezone, domain should be safe).
- Hold expires while customer is on payment page.
- Customer retries after network timeout.

Expected: deterministic winner/conflict, no double booking, no duplicate request, no silent time change.

## 5. Money correctness tests

- Multiple payment schedules sum to invoice total.
- Partial payment yields partially paid.
- Full allocation yields paid.
- Rejected manual payment does not reduce outstanding amount.
- Refund reduces net paid amount according to allocation policy.
- Currency mismatch is rejected unless explicit conversion is supported.
- Rounding/discount calculation is deterministic.
- Changing service catalog price does not change issued invoice/accepted quotation.

## 6. Security and abuse tests

- Cross-tenant IDOR/BOLA read/update/delete.
- Cross-customer access.
- Secure link expiry/revoke/replay.
- Account linking with unverified matching contact.
- Public booking spam and rate limit.
- Unauthorized role escalation.
- Forged/duplicate payment webhook.
- Sensitive fields absent from application logs.
- Stored XSS in customer notes/brief fields.
- Unsafe URL/SSRF attempt if file link validation is involved.

## 7. Release gates

Do not invite real customers until:
- Critical P0 tests pass.
- Tenant isolation negative tests pass.
- Backup/restore is tested.
- No known critical/high security issue is open without an explicit risk acceptance.
- Error monitoring and support contact are configured.
- Terms/privacy notice are reviewed for the actual operating model.
- A rollback procedure exists.
