# 05 — Hybrid Booking Engine Specification

## 1. Scope

Booking behavior is configured at the **service** level. One workspace can publish multiple services using different models.

Supported models:
- `APPOINTMENT`
- `EVENT_DATE`
- `PROJECT_QUOTE`

## 2. Shared service fields

- Name, description, category, status (`DRAFT`, `PUBLISHED`, `ARCHIVED`).
- Booking model.
- Price display mode (`FIXED`, `STARTING_FROM`, `QUOTE_REQUIRED`, `NO_PUBLIC_PRICE`).
- Packages and add-ons.
- Public visibility and booking CTA labels.
- Custom intake fields.
- Deposit policy and cancellation/reschedule policy.
- Lead time and booking window.
- Required customer contact fields.

Historical request/quotation/booking must snapshot labels and commercial terms.

## 3. Appointment model

### Customer inputs
- Service/package/add-ons.
- Preferred date and available start time.
- Booker details.
- Recipient details when different.
- Optional staff preference, location, and custom answers.

### Configuration
- Duration in minutes.
- Slot interval or start-time generation rule.
- Business weekly schedule and date overrides.
- Buffer before/after.
- Minimum lead time and maximum booking horizon.
- Resource requirement and capacity.
- Whether instant confirmation is enabled (default false for MVP).
- Deposit and cancellation rules.

### Availability behavior
- Availability shown to the customer is a projection, not a guarantee. Final submission revalidates server-side.
- Confirmed exclusive resources cannot overlap.
- Concurrent requests must use a database-safe strategy (transaction/constraint/locking) to prevent double booking.
- Pending requests do not consume confirmed capacity unless the service defines a temporary hold with expiration.
- If temporary holds are implemented, they expire automatically and cannot be extended indefinitely.
- Workspace timezone controls display; UTC storage is used for timestamps. Date-only business intent is stored separately.

### MVP simplification
Start with service-level capacity and optional staff assignment. A generalized resource scheduler for rooms/equipment across arbitrary services can follow later.

## 4. Event/date-based model

### Customer inputs
- Event date or date range.
- Event start/end time where relevant.
- Event name/type.
- Location/address or service area.
- Package and add-ons.
- Expected attendees/guests if relevant.
- Crew/equipment requirements as form answers.
- Booker and recipient/contact.

### Configuration
- Dates blocked/unavailable.
- Availability mode: request-only by default; instant confirmation only when capacity and availability are reliable.
- Minimum lead time, blackout dates, travel/area rules.
- Default duration or full-day reservation semantics.
- Deposit and cancellation policy.

### Rules
- A date request is not a confirmed reservation until accepted/confirmed by the business.
- If the business needs time to evaluate staff availability, do not create a confirmed slot at inquiry submission.
- Date/time values must preserve local event intent and timezone.
- Reschedule records previous and new date/time with actor and reason.

## 5. Project/quote-based model

### Customer inputs
- Project title/type.
- Description/brief.
- Desired outcome and scope.
- Budget range (optional/configurable).
- Target deadline (optional/configurable).
- Reference URLs/files if allowed.
- Contact details and recipient/booker.

### Business workflow
1. Request enters inquiry queue.
2. Admin/manager requests clarification or drafts quotation.
3. Quotation contains scope, line items, assumptions, exclusions, validity, payment terms and target timeline.
4. Customer accepts/declines or requests revision.
5. Accepted quotation can create booking/project job.
6. Business confirms start date/timeline separately if not agreed at quote stage.

### MVP boundary
Do not build full contract/e-signature and complex change-order engine initially. Record quotation revision and acceptance with timestamps and immutable agreed snapshot.

## 6. Booking and fulfillment are separate

A `Booking` records the reservation/commitment. A `Job` records execution. A project request can exist before booking; an appointment booking can exist without a complex job until confirmed. The domain service determines when a job is created.

## 7. Common customer request form

- Required name.
- At least one verified/reachable contact method according to policy (email or phone; verification may occur after initial submission).
- Service/package selection where applicable.
- Model-specific date/brief fields.
- Configured custom questions.
- Consent/notice appropriate to the processing purpose.
- Honeypot/rate limit or equivalent anti-spam controls.

Do not request unnecessary sensitive data. Avoid collecting national ID, health details, or other sensitive fields unless a documented business requirement and legal basis exist.

## 8. Availability and conflict policy

- Server is the source of truth.
- Public slot responses can be cached briefly, but submission always rechecks.
- Use transaction isolation, exclusion constraints, unique capacity allocation, or locking appropriate to chosen database.
- Return a clear conflict response and preserve entered customer data where possible.
- Never silently move a customer to another time.
- Record timezone and local datetime context.

## 9. Important edge cases

- Business changes service duration after request submission: historical request remains unchanged.
- Staff becomes unavailable after a pending request: request can be rescheduled or declined; do not silently confirm.
- Two users submit the last slot concurrently: only one may confirm.
- Customer submits twice due to network retry: idempotency prevents duplicate request.
- A business closes a service: existing bookings/jobs remain accessible.
- A quotation expires: customer cannot accept without renewed offer.
- A customer changes booker/recipient: require proper authorization and audit.
- Payment is partial: booking confirmation rule follows service/workspace policy; do not infer confirmation from any payment unless specified.

## 10. Domain events to expose internally

- `inquiry.created`
- `inquiry.updated`
- `quotation.sent`
- `quotation.accepted`
- `quotation.declined`
- `booking.confirmed`
- `booking.rescheduled`
- `booking.cancelled`
- `job.created`
- `job.assigned`
- `job.status_changed`
- `job.delivered`
- `job.completed`
- `payment.recorded`
- `payment.verified`

Events should be emitted after the committed transaction and processed idempotently for notifications/analytics.
