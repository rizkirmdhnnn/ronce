# 06 — Public Booking Experience and Customer Hub

## 1. Experience principles

- Guest-first; do not require account creation before initial request submission.
- Business identity is visible at every stage; this is not a marketplace.
- Explain what happens next: request received, under review, quotation pending, confirmed, or payment required.
- Show only information intended for that customer.
- Make public booking responsive and usable on mobile browsers opened from WhatsApp/Instagram.

## 2. Public booking flow

```mermaid
flowchart TD
  A[Open business link] --> B[View business profile and services]
  B --> C[Select service]
  C --> D{Booking model}
  D -->|Appointment| E[Choose slot and package]
  D -->|Event date| F[Enter event date, location and needs]
  D -->|Project quote| G[Submit brief and target deadline]
  E --> H[Enter booker/contact details]
  F --> H
  G --> H
  H --> I[Review and submit]
  I --> J[Request confirmation and secure access]
  J --> K[Offer optional customer account]
```

## 3. Guest booking

- Guest can submit without creating a password or global account.
- Confirmation page displays request reference and next-step expectation.
- Access to booking detail uses a high-entropy token or equivalent secure mechanism.
- Token should be scoped to the specific resource and permitted actions, expire or be revocable, and avoid exposing internal IDs where unnecessary.
- Sensitive changes (change contact, accept quote, cancel, approve payment-related changes) require stronger verification than merely opening a page.

## 4. Customer account creation and linking

### Principles
- Optional, free, and not a gate to booking.
- Use verified contact methods for identity linking.
- Never auto-link a booking solely because an unverified form field matches an existing phone/email.
- Allow a customer to claim eligible booking from a secure invitation/link or after verification.
- If ambiguity exists, do not guess; request additional verification or business-assisted resolution.

### Suggested flow
1. Customer completes guest booking.
2. Customer receives request confirmation and secure booking link.
3. Customer may choose “Create an account to manage bookings.”
4. Customer verifies email or phone using supported method.
5. System lists eligible bookings matching verified proof or explicitly claimed by secure token.
6. Customer confirms link.
7. Booking appears in Customer Hub.

## 5. Customer Hub information architecture

- Overview: upcoming, awaiting response, payment due, recently completed.
- My bookings: booking list grouped by status/date.
- Booking detail: business identity, service, agreed date/time, approved quotation, shared job status, invoice/payment status, shared files/links.
- Profile: display name, verified email/phone, language, communication preferences.
- Privacy: account data request/delete process and linked business record overview where appropriate.

## 6. Customer Hub visibility policy

Allowed if linked and shared:
- Business public identity.
- Service/package name and agreed commercial snapshot.
- Date/time/location information needed for the booking.
- Customer-facing status and milestones.
- Quotation addressed to the customer.
- Invoice/payment receipt and outstanding amount.
- Delivery links explicitly shared with the customer.

Never expose by default:
- Internal notes.
- Internal team discussion.
- Other customers' details.
- Staff personal contact details unless intentionally shared.
- Internal cost, margin, payout, or finance notes.
- Unpublished quotation drafts or rejected internal alternatives.
- Private attachment or file links not shared with the customer.

## 7. Booker and service recipient

The data model should support separate identities:
- `booker`: person who submits/coordinates/pays.
- `service_recipient`: person who receives the service.

Examples: parent books a class for a child; company admin books photography for an executive; wedding planner books on behalf of a couple. Keep recipient fields minimal and configurable.

## 8. Customer communications

- Every notification must be tied to an event and have a recipient/consent policy.
- Distinguish essential transactional notices from marketing.
- Include business identity and booking reference.
- Do not reveal private booking details in notification previews where a shared device could expose them.
- Provide a clear way to update contact details or request help.
- Notification failure must not roll back a committed booking/payment transaction; use an outbox/retry model.

## 9. UX states

For every customer-facing page, implement:
- Loading.
- Empty state.
- Validation error.
- Unavailable/expired secure link.
- Booking cancelled or changed.
- Quotation expired/revised.
- Payment pending verification.
- Payment confirmed/rejected.
- File link unavailable.
- Network retry and duplicate submission prevention.

## 10. Accessibility and mobile

- Large tap targets, clear labels and keyboard-accessible forms.
- Avoid multi-column forms on small screens.
- Date/time inputs must make timezone/context obvious.
- Currency uses IDR formatting by default.
- Do not rely on color alone for status.
