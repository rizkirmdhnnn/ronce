# RONCE — Browser Validation Report

**Date:** 2 November 2026
**Application:** RONCE Service Business OS (Laravel 13.39 / Inertia 3 / React 19)
**Environment:** local (`http://localhost:8000`), PostgreSQL 18, `MAIL_MAILER=log`
**Browser:** Playwright (Chromium), desktop 1440×900, mobile 390×844
**Tester:** Lead QA (browser automation)

> Every result below was produced by driving the real UI in a browser. Direct
> database queries and HTTP status checks were used only as corroborating
> evidence, never to substitute for a UI action.

---

## 0. Environment and pre-flight

| Item | Value |
|---|---|
| Entry point | `http://localhost:8000` |
| Dev processes | `php artisan serve` + `npm run dev` (Vite on 5173) |
| Database | PostgreSQL `ronce`, seeded demo workspace + QA-created workspaces |
| Mail | `log` driver; verification links read from `storage/logs/laravel.log` and `notification_outbox` |
| Existing test accounts | `owner@ronce.test` … `freelancer@ronce.test` (seeded demo) |
| QA personas | `owner/admin/manager/finance/staff/freelancer/customer@ronce-test.local` |
| Existing E2E suite | none (only Inertia/Pest feature tests) |

**Pre-flight finding:** the repository had no browser E2E suite. The full browser
validation below is therefore the first end-to-end evidence for this build.

---

## Workflow 01 — Platform Authentication

**Status:** PASS (after P0 repair, see WF-02)

**Persona:** RONCE Test Owner (`owner@ronce-test.local`)

**Steps executed:**
1. Opened `/` and `/register`.
2. Submitted the register form with an invalid email, short password and
   mismatched confirmation.
3. Submitted valid data and completed the email verification link.
4. Logged out, logged back in with the correct password.
5. Attempted login with a wrong password.
6. Requested a protected workspace URL while unauthenticated.

**Expected:** registration validates input; verification gates the app; sessions
persist; bad credentials are rejected with a readable message; protected routes
redirect to login.

**Actual:**
- Invalid email was blocked by native HTML5 validation; short password produced
  `The password field must be at least 8 characters.`
- After registration the app redirected to `/email/verify` and blocked the
  console until the signed link was opened.
- Wrong password produced `These credentials do not match our records.` and the
  session stayed anonymous.
- `/w/ronce-studio/dashboard` while logged out redirected to `/login`.
- Logout from the user menu returned to `/`; a subsequent protected URL again
  redirected to `/login`.

**Evidence:** console log clean; no failed network requests other than the
expected 302 on unauthenticated access.

**Issues:** none.

**Conclusion:** PASS.

---

## Workflow 02 — Workspace Creation

**Status:** PASS (after a P0 repair)

**Steps executed:**
1. Logged in as RONCE Test Owner.
2. Created **RONCE Creative Studio** (IDR, Asia/Jakarta).
3. Created **RONCE Production House** (IDR, Asia/Jakarta).
4. Switched workspaces through the sidebar workspace switcher.
5. Edited Workspace A's tagline and website, saved, navigated away and reloaded.
6. Verified Workspace B settings are unaffected.

**Expected:** one account owns multiple workspaces; settings are independent; the
active workspace is always visible.

**Actual (first run — FAILED):**

Every workspace console page rendered a **blank screen**. The browser console
showed:

```
TypeError: Cannot read properties of null (reading 'slug')
    at Overview (resources/js/pages/workspace/overview.tsx:25)
```

The Inertia page payload contained `"currentWorkspace": null` and
`"permissions": []` even on an authorized workspace route.

**Root cause:** `HandleInertiaRequests` is registered as a global `web`
middleware, so it ran **before** the route-level `ResolveWorkspace` middleware.
It therefore always serialized the workspace context as `null`, which crashed
every console page that dereferenced `currentWorkspace.slug`.

**Repair:**
- `app/Http/Middleware/HandleInertiaRequests.php` — `currentWorkspace` and
  `permissions` are now resolved lazily through closures evaluated when the
  response props are built, i.e. after `ResolveWorkspace` has populated
  `WorkspaceContext`.
- `tests/Feature/ConsoleWorkspaceContextTest.php` — new regression test asserting
  the console shares the resolved workspace slug/role/capabilities and that
  non-workspace routes still receive `null`/`[]`.

**Retest (PASS):** dashboard, services, team, settings and every other console
page render with the correct workspace, role badge and navigation. Workspace A's
website change survived a reload; Workspace B kept its own values.

**Additional defect found and fixed (P1):** trial workspaces crashed the settings
page with `RangeError: Invalid time value` because `formatDate()` appended
`T00:00:00` to an ISO **datetime** (`subscription.trial_ends_at`).
`resources/js/lib/format.ts` now only appends the time suffix for date-only
strings. Verified: `Uji coba berakhir 16 November 2026` renders on the trial
workspace, and the inquiry detail page (which also used `formatDate` on a
datetime) no longer crashes.

**Conclusion:** PASS after repair.

---

## Workflow 03 — Team Invitation and Permissions

**Status:** PASS

**Steps executed:**
1. As Owner, invited Admin, Manager, Finance, Staff and Freelancer with the
   matching role.
2. Registered each persona and verified their email.
3. Accepted each invitation through its single-use link.
4. Logged in as each role and inspected the sidebar.
5. Attempted restricted routes directly by URL.
6. Attempted cross-workspace resource URLs.

**Expected:** role-appropriate navigation; server-side denial regardless of UI;
invitations bound to the invited email; cross-workspace access denied.

**Actual:**
- Invitation links rendered the correct workspace, role and invited email, and
  only the matching account could accept.
- Sidebar per role:
  - Admin — full operational menu incl. Keuangan, Pembayaran, Tim, Layanan.
  - Manager — no Tim/Settings; has Layanan, Laporan.
  - Finance — Keuangan, Pembayaran, Laporan; no Layanan/Tim/Settings.
  - Staff / Freelancer — only Ikhtisar, Pekerjaan, Kalender.
- Direct URL checks as Freelancer: `/team`, `/settings`, `/invoices`,
  `/customers`, `/services` → **403**; `/w/ronce-studio/dashboard` → **404**.
- As Finance: `/team`, `/services`, `/settings` → **403**; `/reports`,
  `/invoices`, `/payments`, `/bookings`, `/jobs`, `/customers`, `/inquiries` → 200.
- Admin visiting `/settings/subscription` → 403 while the UI correctly hides the
  “Paket & tagihan” link (UI and server agree).

**Issues:** none blocking. Note (P3): the 403 page is the bare framework error
page (“This action is unauthorized.”), not a branded state.

**Conclusion:** PASS.

---

## Workflow 04 — Service Catalog Configuration

**Status:** PASS

**Steps executed (as Admin, Workspace A):**
1. Created **Self Photo Studio** — APPOINTMENT, 60 min, Rp250.000, 50% deposit,
   Mon–Sat 09:00–17:00.
2. Created **Wedding Photography** — EVENT_DATE, “Mulai dari” Rp8.000.000,
   600 min, 30% deposit.
3. Created **Commercial Video Production** — PROJECT_QUOTE, “Perlu penawaran”,
   1440 min, 30% deposit.
4. Published all three via the “Terbitkan” action.
5. Opened `/b/ronce-creative-studio` and each service page.
6. Edited Workspace A's tagline/website and confirmed the public page reflects it.

**Expected:** three booking models coexist in one workspace; pricing and
configuration persist; public pages show the published data only.

**Actual:**
- Catalog listed all three with correct model badges, duration and price.
- Public catalog rendered `Rp250.000`, `Mulai Rp8.000.000`, `Perlu penawaran`
  with the correct booking-model labels.
- Public pages showed the updated tagline and website.
- Draft services were not publicly reachable until published.

**Evidence:** `docs/qa/screenshots/wf04-service-create-form.png`,
`docs/qa/screenshots/wf04-public-catalog.png`.

**Issues:** none. A suspected “form value reset when switching booking model”
was investigated and **withdrawn**: with the lead-time field set to 48, switching
APPOINTMENT → EVENT_DATE → APPOINTMENT preserved every value. The original
observation came from a probe that addressed inputs by positional index, which
shifts when conditional fields unmount.

**Conclusion:** PASS.

---

## Workflow 05 — Appointment Booking

**Status:** PASS

**Persona:** guest (fresh browser context, no account)

**Steps executed:**
1. Opened `/b/ronce-creative-studio/s/self-photo-studio`.
2. Tried a past date (2026-10-20) — no slots offered.
3. Selected 2026-11-10, chose 10:00.
4. Submitted with empty required fields — blocked.
5. Submitted with synthetic guest data and consent.
6. Opened the returned secure access link.
7. Opened the Business Console as Admin, inspected the booking, the calendar.
8. Reloaded the console and the guest link.

**Expected:** valid booking created as `PENDING_REVIEW`; invalid/past slots
rejected; duplicates prevented; booking visible in console + calendar.

**Actual:**
- Past date: “Tidak ada slot tersedia pada tanggal ini.”
- Empty submit: native validation blocked name/consent.
- Successful submit returned `/access/{token}` with `REQ-2026-000001`,
  `BKG-2026-000001`, 10 Nov 2026 10:00–11:00, Rp250.000.
- Console booking list showed the record; the calendar rendered it on 10 Nov at
  10:00 with the `PENDING REVIEW` legend.
- Reload preserved everything.
- Double-submit test (two rapid clicks): exactly **one** inquiry and **one**
  booking were created (idempotency key honoured).
- Confirmed-slot double booking via the public endpoint returned
  **422** `Jadwal yang dipilih sudah tidak tersedia.`

**Issues (P3, fixed):** the guest access page rendered empty answer fields as
literal `null` rows (`brief null`, `event name null`, …). Fixed at the source in
`PublicRequestService::answers()` (empty answers are dropped) plus defensive
filtering in the customer request view and the inquiry detail view.
Regression: `tests/Feature/PublicRequestAnswersTest.php`.

**Conclusion:** PASS.

---

## Workflow 06 — Event / Date-based Booking

**Status:** PASS

**Steps executed:**
1. Opened `/b/ronce-creative-studio/s/wedding-photography`.
2. Submitted event date 5–6 Dec 2026, 08:00–17:00, location
   “Hotel Mulia, Jakarta”, 250 guests, event name, guest contact.
3. Verified the guest access page.
4. Confirmed the booking as Admin; checked the timeline.

**Expected:** event-specific fields captured; booking stays pending until
confirmed; state changes recorded.

**Actual:** inquiry `REQ-2026-000002` captured event name, guests, location,
date range and time window. Booking `BKG-2026-000002` was `PENDING_REVIEW`
until confirmed, then `CONFIRMED` with a `booking · confirmed` timeline entry.

**Conclusion:** PASS.

---

## Workflow 07 — Project Inquiry and Quotation

**Status:** PASS

**Steps executed:**
1. Opened `/b/ronce-creative-studio/s/commercial-video-production`.
2. Submitted brief, title, target deadline, budget Rp45.000.000.
3. As Admin, opened the inquiry and created a quotation with three line items,
   a Rp2.000.000 discount, 50% deposit and validity 31 Dec 2026.
4. Sent the quotation.
5. Opened the secure guest link and accepted it.
6. Verified the resulting booking and the immutable accepted snapshot.

**Expected:** totals correct; approval recorded; booking created from the
accepted quotation.

**Actual:**
- Line items: 12.000.000 + 18.000.000 + 8.000.000 = subtotal **38.000.000**;
  discount 2.000.000 → total **36.000.000**. Matches the DB and the UI.
- `QTN-2026-000001` moved `DRAFT → SENT → ACCEPTED`.
- Guest page switched to `CONVERTED` and produced `BKG-2026-000003`
  (`PENDING_REVIEW`, agreed total Rp36.000.000) per decision D-020.

**Not exercised:** letting a quotation expire. The state exists server-side but
expiry is driven by a scheduled job, not by a UI action.

**Additional defect found while re-testing this workflow (P1, fixed):** an
inquiry already in terminal `REJECTED` state could still be given a **new**
quotation version. That version could be sent and accepted, flipping the closed
inquiry to `CONVERTED` and creating a booking — resurrecting a request the
customer had already declined.

Reproduced in the browser: declined `QTN-2026-000002` on `REQ-2026-000005`
→ inquiry `REJECTED` → console still showed “Penawaran baru” → created and sent
`QTN-2026-000003` → guest page still showed `REJECTED` but rendered an
**accept** button → accepting converted the inquiry to `CONVERTED`.

**Repair:**
- `InquiryStatus::isImmutableForQuotation()` now includes `Rejected`.
- `QuotationService::send()` refuses to send when the inquiry is closed.
- The console hides “Penawaran baru” for `REJECTED` inquiries.
- `tests/Feature/RejectedInquiryQuotationTest.php` — 3 regression tests.

**Retest (PASS):** the button is gone; a direct server POST bypassing the UI
returns **422** `Permintaan ini sudah tidak dapat dibuatkan penawaran baru.` and
the inquiry stays `REJECTED`.

**Conclusion:** PASS.

---

## Workflow 08 — Booking and Payment

**Status:** PASS

**Steps executed:**
1. Opened confirmed booking `BKG-2026-000001`, created an invoice.
2. Added two payment schedules (Deposit 50% Rp125.000, Pelunasan Rp125.000).
3. Issued the invoice.
4. Recorded a manual Rp125.000 bank transfer.
5. Verified the payment.
6. Recorded the second Rp125.000 instalment and verified it.

**Expected:** recording does not mark paid; verification does; derived state and
outstanding balance are consistent; invalid amounts rejected.

**Actual:**
- After recording (before verification): paid **Rp0**, outstanding **Rp250.000**,
  state **Belum dibayar**, payment `PENDING VERIFICATION`.
- After verification: paid **Rp125.000**, outstanding **Rp125.000**, state
  **Dibayar sebagian**.
- After the second verified instalment: paid **Rp250.000**, outstanding **Rp0**,
  state **Lunas**.
- Amount input enforces `min 1` and `max = outstanding` (negative and
  overpayment blocked by the browser and by validation).

**Evidence:** DB shows two `CONFIRMED` payments of 125.000 each and matching
allocations; invoice total 250.000.

**Conclusion:** PASS.

---

## Workflow 09 — Job and Operations Management

**Status:** PASS

**Steps executed:**
1. From the confirmed booking, created `JOB-2026-000001`.
2. Assigned RONCE Test Staff.
3. Added three checklist tasks and completed one.
4. Moved status `NOT_STARTED → PREPARATION → IN_PROGRESS → IN_REVIEW →
   DELIVERED → COMPLETED`.
5. Checked the activity timeline.
6. Logged in as Freelancer and tried to open the job directly.

**Expected:** booking↔job relationship correct; assignment visible to the
assignee; status persists; history recorded; unassigned roles denied.

**Actual:**
- Job created with deadline 10 Nov 2026 and a full timeline
  (`created`, `assigned`, `task created` ×3, `task updated`, `status changed`).
- Staff sidebar showed only Ikhtisar/Pekerjaan/Kalender and the job list showed
  the assigned job.
- Freelancer (not assigned) saw “Belum ada pekerjaan yang ditugaskan” and
  `/jobs/2` returned **403**.
- Completing the job did **not** require full payment (correct per contract).

**Evidence:** `docs/qa/screenshots/wf09-job-completed.png`.

**Conclusion:** PASS.

---

## Workflow 10 — Reschedule and Cancellation

**Status:** PASS (after a P2 repair)

**Steps executed:**
1. Opened `BKG-2026-000002` (event booking, 5–6 Dec 2026).
2. Rescheduled to 12 Dec 2026, 09:00–18:00, with a reason.
3. Observed the rendered date range.
4. Retried with an explicit end date after the fix.
5. Cancelled the booking with a reason and checked the calendar.

**Expected:** old slot released, new slot reserved, previous schedule preserved
in history, cancellation keeps history.

**Actual (first run — FAILED):**
After rescheduling, the booking displayed **“12 Desember 2026 – 6 Desember
2026”** — an impossible range. `local_end_date` was never updated by the
reschedule flow, so it kept the original 6 Dec value.

**Repair:**
- `app/Services/BookingService::reschedule()` now accepts an optional end date
  and keeps `local_end_date` coherent (falls back to the new start date).
- `previous` history now records `local_end_date` as well.
- `BookingController::reschedule()` validates `local_end_date`
  (`after_or_equal:local_date`).
- The reschedule form exposes “Tanggal selesai (opsional)” for event bookings.
- `tests/Feature/BookingRescheduleTest.php` — 3 regression tests (coherent range,
  collapse to one day, end-before-start rejected).

**Retest (PASS):** rescheduling to 15–16 Dec rendered
“15 Desember 2026 – 16 Desember 2026”, with two `booking · rescheduled` timeline
entries preserving the earlier values. Cancellation set `CANCELLED`, showed the
reason to the business and to the customer, kept the payment/invoice history
untouched, and removed the event from the calendar (the confirmed appointment on
10 Nov remained).

**Conclusion:** PASS after repair.

---

## Workflow 11 — Customer Account and Customer Hub

**Status:** PASS

**Steps executed:**
1. Guest-booked in Workspace A (Workflow 05).
2. Registered `customer@ronce-test.local`, verified the email via the outbox link.
3. Claimed the guest booking by pasting the secure access link.
4. Opened the Customer Hub and the booking detail.
5. Booked again in Workspace B with the same email and claimed that booking.
6. Reloaded the hub; verified both workspaces appear.
7. Attempted another customer's booking id (`/customer/hub/bookings/1`).
8. Registered a second customer and attempted to claim a booking already linked
   to the first.

**Expected:** only linked bookings visible; cross-customer access denied;
workspace data isolated; guest booking possible without an account.

**Actual:**
- Hub listed 5 bookings across **RONCE Creative Studio** and **RONCE Production
  House**, with status, date and time per booking.
- Booking detail showed customer-safe fields only — no internal notes, no
  internal delivery links, no cost/margin.
- `/customer/hub/bookings/1` → **404**.
- Second customer claiming the same link → **403**; the hub stayed empty for that
  account (no leak).

**Issues (P3):** the 403 on a conflicting claim surfaces as a bare error page with
no in-page message. Server behaviour is correct and safe; UX is abrupt.

**Additional verification:** the “Tolak” (decline) action **does exist** on the
guest page and works end to end — declining `QTN-2026-000002` set the quotation
to `DECLINED` and the inquiry to `REJECTED`, and both the business console and
the customer page reflected it. An earlier note claiming this UI was missing was
wrong and has been retracted.

**Conclusion:** PASS.

---

## Workflow 12 — Finance and Reporting

**Status:** PASS

**Steps executed:**
1. Opened `/reports` as Owner and as Finance.
2. Compared report totals against invoice/payment records.
3. Checked role access for Finance.

**Expected:** aggregates match underlying records; role access correct; no
cross-workspace data.

**Actual:**
- Report showed: confirmed booking value Rp250.000 (1 booking), issued invoice
  value Rp250.000 (1 invoice), verified payments Rp250.000, outstanding Rp0.
- Invoice `INV-2026-000001` total Rp250.000, paid Rp250.000, state `PAID` —
  consistent with the two verified Rp125.000 payments.
- Finance had full read access to invoices/payments/reports but was denied
  `/services`, `/team`, `/settings` (403).
- Totals never mixed Workspace A and Workspace B data.

**Evidence:** `docs/qa/screenshots/wf12-reports.png`.

**Conclusion:** PASS.

---

## Workflow 13 — Workspace Isolation

**Status:** PASS

**Steps executed (as Owner, then Admin, in Workspace A):**
1. Requested Workspace A resource ids through the Workspace B URL prefix.
2. Requested Workspace B ids through the Workspace A prefix.
3. Sent cross-tenant POSTs (cancel booking, change job status, issue invoice).
4. Repeated with the Admin account.

**Expected:** cross-tenant access denied without leaking existence.

**Actual:**
- `GET /w/ronce-studio/bookings/3`, `/invoices/2`, `/jobs/2`, `/dashboard`
  while authenticated to Workspace A → **404**.
- `POST` cross-tenant cancel / job-status / invoice-issue → **404**.
- Admin had no membership in Workspace B → all Workspace B URLs **404**.
- No resource data appeared in any denied response.

**Conclusion:** PASS. Tenant isolation is enforced server-side.

---

## Workflow 14 — Responsive and Usability Validation

**Status:** PASS

Viewports: 1440×900, 1280×800, 768×1024, 390×844.

| Surface | Overflow | Notes |
|---|---|---|
| Public business page | none at any width | cards stack cleanly |
| Public service + booking form | none | slot buttons wrap, date input usable |
| Console dashboard | none | sidebar becomes a drawer below `lg` |
| Booking detail / invoice | none | two-column panels collapse |
| Customer Hub | none | cards stack, claim form full width |
| Login / register | none | single column |

**Actual:**
- `document.scrollWidth === clientWidth` at every tested width on every surface.
- On mobile the sidebar is hidden and the “Toggle sidebar” control opens a
  proper modal drawer with all nav items.
- Primary CTAs (“Ajukan permintaan”, “Tautkan”, “Catat pembayaran”) remain
  reachable and full width.

**Evidence:** `docs/qa/screenshots/wf14-mobile-public-catalog.png`,
`docs/qa/screenshots/wf14-mobile-console-dashboard.png`.

**Issues (P3):** the console uses several browser-native `confirm()`/`prompt()`
dialogs for destructive actions (publish, cancel, reschedule reason). They are
functional but not themed and block automation less gracefully than an in-app
modal.

**Conclusion:** PASS.

---

## Re-validation on `http://ronce.test` (real hostname)

**Status:** PASS (after two P0/P1 repairs)

The first pass ran only on `http://localhost:8000`. The product owner reported a
blank page on `http://ronce.test/b/ronce-studio/s/dokumentasi-acara`, which
exposed two defects that `localhost` structurally cannot show.

**QA-008 — P0 — public booking blank.** Console:
`TypeError: crypto.randomUUID is not a function` at `randomKey()`
(`resources/js/lib/format.ts`). `crypto.randomUUID` is only defined in secure
contexts; `http://ronce.test` is not one, so `PublicService` threw during render
and the page went white. **Every** public service page was affected.

Fix: `randomKey()` falls back to a UUID v4 built from `crypto.getRandomValues`,
then to `Math.random` when Web Crypto is absent.

**QA-009 — P1 — public submissions 500.** Submitting the event form returned
`500` with `duplicate key value violates unique constraint
"inquiries_workspace_id_reference_unique"`. The seeder writes fixed references
but never seeds `document_sequences`, so the counter started at 0 and reissued
`REQ-2026-000001`. No guest could book in the demo workspace.

Fix: `SequenceService` skips numbers already present in the table; the seeder
syncs its counters. Regression: `tests/Feature/SequenceAllocationTest.php`.

**Retest results on `ronce.test`:**

| Surface | Result |
|---|---|
| `/`, `/b/ronce-studio`, all 3 service pages | 200, no console errors |
| `/login`, `/register`, `/customer/login`, `/customer/register` | 200, no console errors |
| Event booking submit | 302 → `REQ-2026-000004` |
| Appointment booking submit | 302 → `REQ-2026-000005` |
| Project inquiry submit | 302 → `REQ-2026-000006` |
| Console login + 12 pages | 200, no console errors |

**Conclusion:** PASS after repair.

---

## Workflow 15 — Error Handling and Reliability

**Status:** PASS

| Scenario | Result |
|---|---|
| Empty register form | native validation blocks submit |
| Invalid email | native validation |
| Short password | `The password field must be at least 8 characters.` |
| Wrong credentials | `These credentials do not match our records.` |
| Protected route while logged out | 302 → `/login` |
| Nonexistent public workspace | 404 |
| Nonexistent service | 404 |
| Invalid/expired guest token | 410 |
| Tampered customer verification signature | 403 |
| Nonexistent booking/job/invoice id | 404 |
| Negative payment amount | blocked (`>= 1`) |
| Overpayment | blocked (`<= outstanding`) |
| Double click on booking submit | 1 record (idempotency) |
| Double booking of a confirmed slot | 422 with a readable message |
| Cross-tenant POST | 404 |

**Console/network:** no uncaught exceptions on any tested page after the repairs
above. The only console errors observed during the run were the expected
4xx resource errors on denied requests.

**Conclusion:** PASS.

---

## Complete business lifecycle

Executed end to end in Workspace A:

Register → Create Workspace → Configure 3 Services → Receive Appointment Booking →
Receive Event Booking → Receive Project Brief → Build Quotation → Send →
Customer Accepts → Booking Created → Confirm Booking → Issue Invoice with
Deposit + Final Schedule → Record Deposit → Verify → Create Job → Assign Staff →
Tasks → Status through Delivery → Complete Job → Record Final Payment → Verify →
Invoice Paid → Reports Reconciled.

Multi-workspace and multi-customer behaviour was validated alongside
(Workspace B created, its own service published, its own guest booking claimed by
the same customer account, with no data crossing between workspaces).

---

## Summary

| Workflow | Result |
|---|---|
| 01 Authentication | PASS |
| 02 Workspace creation | PASS (after P0 fix) |
| 03 Team & RBAC | PASS |
| 04 Service catalog | PASS |
| 05 Appointment booking | PASS |
| 06 Event booking | PASS |
| 07 Project quotation | PASS (after P1 fix) |
| 08 Booking & payment | PASS |
| 09 Job operations | PASS |
| 10 Reschedule & cancellation | PASS (after P2 fix) |
| 11 Customer Hub | PASS |
| 12 Finance & reporting | PASS |
| 13 Workspace isolation | PASS |
| 14 Responsive | PASS |
| 15 Error handling | PASS |
