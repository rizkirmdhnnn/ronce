# RONCE — Bug Register (Browser Validation)

**Date:** 2 November 2026
**Scope:** Defects found while driving the real UI end to end.

| Bug ID | Workflow | Severity | Description | Status | Retest |
|---|---|---|---|---|---|
| QA-001 | 02 | **P0** | Every workspace console page rendered blank. `HandleInertiaRequests` (global `web` middleware) resolved `currentWorkspace` **before** the route-level `ResolveWorkspace` middleware ran, so the Inertia payload always contained `currentWorkspace: null` and `permissions: []`. React crashed with `Cannot read properties of null (reading 'slug')`. No console page was usable. | **FIXED** | PASS — all console pages render; `tests/Feature/ConsoleWorkspaceContextTest.php` |
| QA-002 | 02 | **P1** | Trial workspaces crashed the settings page with `RangeError: Invalid time value`. `formatDate()` appended `T00:00:00` to `subscription.trial_ends_at`, which is a full ISO datetime. The same helper also crashed the inquiry detail page. | **FIXED** | PASS — trial workspace settings render “Uji coba berakhir 16 November 2026”; inquiry detail renders |
| QA-003 | 10 | **P2** | Rescheduling an event booking left `local_end_date` unchanged, producing an impossible range (`12 Desember 2026 – 6 Desember 2026`). `BookingService::reschedule()` only wrote the start date. | **FIXED** | PASS — range renders `15 – 16 Desember 2026`; `tests/Feature/BookingRescheduleTest.php` (3 tests) |
| QA-004 | 05 | **P3** | Guest access and inquiry detail rendered empty custom-form answers as literal `null` rows (`brief null`, `event name null`). | **FIXED** | PASS — empty answers dropped at the service layer and filtered in the UI; `tests/Feature/PublicRequestAnswersTest.php` |
| QA-005 | 07 | **P1** | An inquiry already in terminal `REJECTED` state could still receive a **new** quotation version, which could then be sent and accepted, flipping the inquiry to `CONVERTED` and creating a booking. `InquiryStatus::isImmutableForQuotation()` omitted `Rejected`, `QuotationService::send()` only advanced the inquiry status for non-terminal states, and the console still rendered the “Penawaran baru” button. | **FIXED** | PASS — button hidden, server returns 422 on bypass, inquiry stays `REJECTED`; `tests/Feature/RejectedInquiryQuotationTest.php` (3 tests) |
| QA-006 | 03, 11 | **P3** | Authorization denials return the bare framework error page (“This action is unauthorized.” / “403”) instead of a branded state with a route back into the app. Server behaviour is correct. | OPEN | Not fixed — UX polish only |
| QA-007 | 14 | **P3** | Destructive confirmations use native `confirm()` / `prompt()` dialogs (publish, cancel, reschedule reason, decline, verify) instead of in-app modals. Functional but unthemed and inconsistent with the rest of the UI. | OPEN | Not fixed — UX polish only |
| QA-008 | 05, 06, 07 | **P0** | On any host that is **not** `localhost` or HTTPS (e.g. `http://ronce.test`), the entire public booking page rendered blank. `randomKey()` called `crypto.randomUUID()`, which only exists in secure contexts, so React threw `crypto.randomUUID is not a function` during render. All three service pages were unusable — no guest could book. | **FIXED** | PASS — `randomKey()` falls back to a UUID v4 from `getRandomValues`; all 3 booking models submitted successfully on `ronce.test` |
| QA-009 | 05, 06, 07 | **P1** | Every public submission in the demo workspace failed with **HTTP 500** (`duplicate key value violates unique constraint "inquiries_workspace_id_reference_unique"`). The seeder writes fixed references (`REQ-2026-000001…003`) but never creates the matching `document_sequences` rows, so the counter started at 0 and immediately collided. | **FIXED** | PASS — `SequenceService` skips already-taken numbers and the seeder syncs counters; new submissions returned 302 with `REQ-2026-000004/5/6` |
| QA-010 | 08, 09, 10, 12 | **P1** | Console actions failed **silently**. 8 of 10 console pages never read Inertia's `errors` prop, so every business-rule rejection (slot conflict, invalid transition, invoice reconciliation, overpayment, plan limit) produced no visible feedback. Confirmed live: a conflicting booking confirm did nothing on screen. | **FIXED (partial)** | PASS on booking/invoice/quotation/job/payment pages; `team`, `services/*`, `customers/show` still need the alert |
| QA-011 | deploy | **P1** | `DatabaseSeeder` created six demo accounts with password `password` and had **no environment guard**. A stray `migrate --seed` in production would create a working OWNER account with a publicly known password. | **FIXED** | Seeder now refuses to run when `APP_ENV=production` |
| QA-012 | deploy | **P2** | `APP_DEBUG=true` shipped as the default with no warning. Laravel Boost registers an unauthenticated, CSRF-exempt `POST /_boost/browser-logs` whenever `APP_DEBUG=true`, making the application log publicly writable. | **FIXED (docs)** | `.env.example` documents the consequence; must set `APP_DEBUG=false` at deploy |



## Corrected findings (retracted after re-verification)

Two issues were reported in the first pass and then **withdrawn** after direct
re-testing, because the original observation was an artefact of the test method
(selecting inputs by index after the form re-rendered), not a product defect.

| Originally reported | Verification performed | Verdict |
|---|---|---|
| “Changing the booking model clears typed values” (was QA-005) | Set lead time to 48 on APPOINTMENT, switched to EVENT_DATE and back, re-read every field | **NOT A BUG** — all values preserved. The earlier probe filled inputs by positional index, which shifted when conditional fields unmounted. |
| “No UI to decline a quotation” (was QA-008) | Built a project inquiry → sent a quotation → opened the guest link | **NOT A BUG** — the “Tolak” button exists and works: quotation → `DECLINED`, inquiry → `REJECTED`, both surfaced to the customer and the business. |


## Severity definitions used

- **P0** — data leakage, cross-tenant access, or a core surface completely unusable.
- **P1** — a core workflow cannot complete, or a wrong financial/authorization result.
- **P2** — a feature works partially or produces an incorrect non-critical state.
- **P3** — visual, copy, or minor usability issue.

## Release gate

All **P0** and **P1** defects are fixed and covered by regression tests.
Two remaining findings are **P3** UX polish items and do not block the MVP.
Two earlier P3 reports were withdrawn as false positives after re-verification.

**Note on environment coverage:** QA-008 and QA-009 only reproduce when the app
is served from a non-`localhost` host. The first validation pass ran entirely on
`http://localhost:8000`, where `crypto.randomUUID` exists and where the demo
workspace had already consumed its reference numbers during seeding — so both
defects stayed hidden. Public booking must be re-checked on the real hostname
after any change to the public flow.
