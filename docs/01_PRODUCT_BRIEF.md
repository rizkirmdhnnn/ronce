# 01 — Product Brief

## 1. Product definition

**Service Business OS** is a multi-tenant SaaS platform that connects customer acquisition, booking, quotation, job execution, team coordination, payment tracking, and customer updates for service businesses.

It is horizontal by architecture, but the initial product language and templates are optimized for creative service teams such as photography studios, videography teams, production houses, and event-related creative vendors.

## 2. Product promise

**Run your service business in one place.**

From the first inquiry to the completed job and final payment, business information should flow through one connected workspace without repeated manual entry.

## 3. Target users

### Business users
- **Owner:** wants visibility into requests, bookings, active jobs, revenue, unpaid balances, team capacity, and workspace settings.
- **Admin / Operations:** processes inquiries, prepares quotations, confirms bookings, coordinates schedules, and keeps customer records current.
- **Manager:** oversees jobs, schedules, staff assignments, and progress.
- **Finance:** issues invoices, records payments, and tracks outstanding balances.
- **Staff / Freelancer:** sees only assigned work, relevant brief, location, schedule, and task updates.

### Customer users
- **Guest customer:** submits a request or booking without creating an account.
- **Platform customer:** optionally creates one global account to view bookings from multiple participating businesses.
- **Booker vs recipient:** the person making the booking may differ from the person receiving the service. The system must model both where relevant.

## 4. Core problem

Service businesses often coordinate a single customer journey across messaging apps, spreadsheets, calendars, invoice templates, file-sharing links, and verbal updates. Context gets fragmented, staff repeat data entry, payment status is unclear, and owners lack a reliable view of work in progress.

## 5. Product outcomes

1. A business can publish services and accept requests through a shareable public booking page.
2. Each service can use the appropriate booking model.
3. A request can become a quotation and/or a confirmed booking without re-entering customer data.
4. A confirmed booking can create a job with assignees, tasks, and timeline.
5. Payment schedules can contain a deposit, installments, and final payment.
6. A customer can access their own booking detail securely, with or without a global account.
7. An owner can see useful operational and financial summaries per workspace.

## 6. Product boundaries

### In scope
- Workspace-based multi-tenancy.
- Multiple workspaces per platform user.
- Role-based workspace access.
- Service catalog and package/add-on configuration.
- Appointment, event/date-based, and project/quote-based request modes.
- CRM/customer profile per workspace.
- Quotations, bookings, jobs, payment records, and invoices.
- Team assignment and basic task/checklist management.
- Public booking pages and optional Customer Hub.
- Basic operational and financial reporting.
- Subscription entitlement model per workspace.

### Out of scope for initial release
- Public marketplace, vendor discovery, ranking, or cross-vendor reviews.
- Full accounting, payroll, tax filing, procurement, or inventory ERP.
- Native iOS/Android applications.
- Internal high-volume photo/video hosting or delivery CDN.
- Fully generic no-code workflow builder.
- Cross-business customer data exchange or shared loyalty wallet.
- AI assistant, chatbot, or autonomous agent functionality.

## 7. Product principles

- Guest-first, account-enabled.
- Horizontal core, vertical templates.
- Booking model configured per service, not per workspace.
- Booking, job, and payment are separate domain objects and state machines.
- Tenant isolation is a security invariant, not a UI preference.
- Configuration before customization.
- Manual operation must remain possible when an integration is unavailable.
- Mobile-first customer surfaces; desktop-friendly business console.

## 8. Initial technical posture

Use a modular monolith unless the repository already has a justified alternative. Keep clear modules for Identity, Workspace, Catalog, Booking, CRM, Quotation, Job, Finance, Customer Hub, Subscription, Notifications, and Integrations. Exact framework and package versions are decided after repository inspection and recorded in an ADR.
