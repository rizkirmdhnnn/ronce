# 07 — Business Console Information Architecture and Workflows

## 1. Navigation baseline

Primary navigation per active workspace:

1. Overview
2. Inbox / Requests
3. Bookings
4. Customers
5. Calendar
6. Jobs / Projects
7. Team
8. Finance
9. Services
10. Reports
11. Settings

Navigation may be permission-aware. Hiding a menu is not authorization; all actions remain protected server-side.

## 2. Overview dashboard

Purpose: give owner/manager a useful operational snapshot, not a vanity dashboard.

Cards/sections:
- New inquiries requiring action.
- Quotations awaiting customer response.
- Upcoming confirmed bookings.
- Active jobs by status.
- Invoices outstanding/overdue.
- Recent payments recorded.
- Team workload summary (where assignment data exists).

Each metric must have a documented definition and link to the underlying filtered list.

## 3. Requests / Inbox

List columns:
- Request reference.
- Customer.
- Service.
- Booking model.
- Desired date/deadline.
- Request status.
- Assigned owner/manager.
- Created time and last update.

Actions:
- View request details.
- Request more information.
- Draft/send quotation.
- Reject/archive according to policy.
- Convert to booking when the relevant requirements are met.

## 4. Customer profile

Sections:
- Contact and preferred communication channel.
- Request and booking history within this workspace.
- Job history.
- Invoice/payment history according to permission.
- Internal notes.
- Tags/labels.
- Customer account link state (linked/unlinked/claim pending), without exposing another workspace's information.

## 5. Booking detail

Sections:
- Service/package snapshot.
- Booker and recipient.
- Date/time/location and model-specific fields.
- Current booking status.
- Quotation and agreed terms.
- Payment summary.
- Related job.
- Activity timeline.

Actions depend on role and state: confirm, reschedule, cancel, reject, create job, create invoice, send update.

## 6. Job detail

Sections:
- Scope and agreed deliverables.
- Due date/timeline.
- Assignees.
- Tasks/checklist.
- Customer-facing progress milestones.
- Internal notes.
- Expenses/costs (later/P1).
- Delivery links.
- Related booking/quotation/invoice.
- Activity timeline.

Internal and customer-facing notes must be separate fields/visibility classes. Never infer that all job notes can be shown to a customer.

## 7. Calendar

Views:
- Day/week/month as practical.
- Filter by service, booking model, staff, status.
- Show conflict/unavailable state.
- Allow open detail and reschedule only with permission.
- Appointment time display uses workspace timezone.
- Event date may be date-only or a local time interval; preserve semantics.

## 8. Finance

Views:
- Invoices list and detail.
- Payment schedules/due dates.
- Manual payment recording and verification queue.
- Outstanding and overdue list.
- Refund/adjustment history when supported.

Do not present the MVP as a complete accounting ledger. Label recorded revenue and expenses accurately; distinguish booked value, invoiced amount, paid amount, and recognized revenue if the latter is not supported.

## 9. Services setup

Wizard:
1. Service name, description, category.
2. Select booking model.
3. Package and add-ons.
4. Booking form fields.
5. Availability/lead-time settings appropriate to model.
6. Deposit and cancellation rules.
7. Preview public page.
8. Publish.

Only show settings relevant to selected model. Default templates should reduce setup work.

## 10. Team and permissions

- List members, role, status, last active and invitation status.
- Invite, resend, revoke, suspend, change role.
- Assignment is separate from membership: not every member is assigned to every job.
- Freelancer view should minimize exposure to customer and finance data.

## 11. Settings

- Workspace profile and branding.
- Timezone, locale, currency.
- Business hours and date overrides.
- Booking policies.
- Members and permissions.
- Subscription/plan.
- Integrations and notification settings.
- Privacy and data export/delete request process.

## 12. UX quality bar

- Every list has search/filter/sort and a meaningful empty state.
- Every form preserves entered data after validation errors where safe.
- Critical actions require confirmation and explain the consequence.
- Status changes are explicit and auditable.
- Avoid exposing internal database terms or generic “object” terminology in UI.
- Ensure customer-facing statuses are translated to understandable language rather than exposing raw enum values.
