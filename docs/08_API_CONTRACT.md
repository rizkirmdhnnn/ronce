# 08 — API Contract and Resource Boundaries

**Note:** This is a framework-neutral contract baseline. The coordinator agent should adapt naming, serialization, and routing to the repository's conventions, then publish an OpenAPI contract. Do not create separate APIs for every UI screen without domain boundaries.

## 1. API conventions

- Version public/business APIs under `/api/v1` or the existing project convention.
- Authenticated business routes require active workspace context and membership.
- Workspace-owned resources must be tenant-scoped server-side.
- Public booking routes use a public workspace slug and published service identifier; never expose internal tenant secrets.
- Guest/customer routes use an authenticated customer identity or secure scoped token.
- Use consistent JSON response shapes and error codes.
- Use pagination for list resources; never return unbounded tenant collections.
- Use idempotency keys for request submission, payment webhook handling, and other retry-prone creation operations.
- All timestamps should be ISO 8601 with timezone indication; money includes integer amount and currency.

## 2. Suggested route map

### Platform identity
- `POST /auth/register`
- `POST /auth/login`
- `POST /auth/logout`
- `GET /me`
- `GET /me/workspaces`
- `POST /workspaces`
- `GET /workspaces/{workspaceId}`
- `POST /workspaces/{workspaceId}/invitations`
- `POST /invitations/{token}/accept`

### Workspace services
- `GET /workspaces/{workspaceId}/services`
- `POST /workspaces/{workspaceId}/services`
- `GET /workspaces/{workspaceId}/services/{serviceId}`
- `PATCH /workspaces/{workspaceId}/services/{serviceId}`
- `POST /workspaces/{workspaceId}/services/{serviceId}/publish`
- `POST /workspaces/{workspaceId}/services/{serviceId}/archive`

### Public booking
- `GET /public/{workspaceSlug}`
- `GET /public/{workspaceSlug}/services`
- `GET /public/{workspaceSlug}/services/{serviceSlug}`
- `GET /public/{workspaceSlug}/services/{serviceSlug}/availability`
- `POST /public/{workspaceSlug}/requests`
- `GET /public/booking-access/{token}`
- `POST /public/booking-access/{token}/claim` (only if secure token flow is selected)

### Business operations
- `GET /workspaces/{workspaceId}/inquiries`
- `GET /workspaces/{workspaceId}/inquiries/{inquiryId}`
- `POST /workspaces/{workspaceId}/inquiries/{inquiryId}/quotations`
- `POST /workspaces/{workspaceId}/quotations/{quotationId}/send`
- `POST /workspaces/{workspaceId}/bookings/{bookingId}/confirm`
- `POST /workspaces/{workspaceId}/bookings/{bookingId}/reschedule`
- `POST /workspaces/{workspaceId}/bookings/{bookingId}/cancel`
- `GET /workspaces/{workspaceId}/jobs`
- `POST /workspaces/{workspaceId}/jobs`
- `PATCH /workspaces/{workspaceId}/jobs/{jobId}`
- `POST /workspaces/{workspaceId}/jobs/{jobId}/assignments`
- `POST /workspaces/{workspaceId}/jobs/{jobId}/tasks`

### Finance
- `GET /workspaces/{workspaceId}/invoices`
- `POST /workspaces/{workspaceId}/invoices`
- `GET /workspaces/{workspaceId}/invoices/{invoiceId}`
- `POST /workspaces/{workspaceId}/invoices/{invoiceId}/payment-schedules`
- `POST /workspaces/{workspaceId}/invoices/{invoiceId}/payments/manual`
- `POST /workspaces/{workspaceId}/payments/{paymentId}/verify`

### Customer account
- `POST /customer/auth/register`
- `POST /customer/auth/login`
- `GET /customer/me`
- `GET /customer/me/bookings`
- `GET /customer/me/bookings/{bookingId}`
- `POST /customer/me/booking-claims`

### Subscription
- `GET /workspaces/{workspaceId}/subscription`
- `POST /workspaces/{workspaceId}/subscription/checkout` (when provider exists)
- `POST /webhooks/billing/{provider}`

## 3. Example request — public project inquiry

```json
{
  "service_id": "srv_public_id",
  "booking_model": "PROJECT_QUOTE",
  "booker": {
    "name": "Andi Pratama",
    "email": "andi@example.com",
    "phone": "+6281234567890"
  },
  "service_recipient": {
    "name": "Andi Pratama"
  },
  "answers": {
    "project_title": "Product launch video",
    "brief": "Video production for a new product launch",
    "target_deadline": "2026-12-10",
    "budget_range": "10-20 juta"
  },
  "idempotency_key": "client-generated-random-key"
}
```

The server derives workspace from the public service/workspace slug and verifies the service is published. Do not trust a `workspace_id` submitted by the public client.

## 4. Example response — created inquiry

```json
{
  "data": {
    "reference": "REQ-2026-000123",
    "status": "NEW",
    "next_step": "BUSINESS_REVIEW",
    "customer_access": {
      "url": "https://example.invalid/booking/access/opaque-token",
      "expires_at": "2026-11-09T10:00:00Z"
    }
  }
}
```

The URL is illustrative. Never use a predictable sequential ID as the access token.

## 5. Error structure

```json
{
  "error": {
    "code": "BOOKING_SLOT_UNAVAILABLE",
    "message": "Jadwal yang dipilih sudah tidak tersedia.",
    "details": {
      "field": "start_at"
    },
    "request_id": "req_opaque_id"
  }
}
```

Recommended status mapping:
- `400` invalid request shape.
- `401` unauthenticated.
- `403` authenticated but not authorized.
- `404` resource absent or intentionally concealed across tenant boundary.
- `409` state conflict, duplicate, or slot unavailable.
- `422` business validation failure.
- `429` rate limited.
- `500` unexpected server error.

Do not reveal whether another tenant's resource exists. Returning `404` for cross-tenant IDs is often safer than `403` if existence disclosure matters.

## 6. Contract rules

- Mutating endpoints validate actor, tenant, state transition, and entitlement server-side.
- Use transactions for creating related inquiry/customer/request records.
- Use an outbox for notifications emitted after successful commit.
- Webhook handlers must verify provider signature, be idempotent, and record provider event IDs.
- Payment status is derived from recorded payment allocations/refunds.
- Do not expose internal notes, margin, internal task comments, or raw provider secrets.
- Public request endpoints require rate limiting and abuse protection.
- Document each endpoint's permission, idempotency behavior, state side effects, and tenant context in OpenAPI.
