# 13 — DevOps, Deployment, and Release Runbook

## 1. Environments

Minimum environments:
- **Local:** developer/agent workstation with seeded synthetic data.
- **Test/CI:** automated tests, migrations and static checks.
- **Staging:** production-like configuration with synthetic or anonymized data.
- **Production:** real customer data; access is restricted and audited.

Never copy production personal data into local/staging without a documented, authorized anonymization process.

## 2. Environment configuration

- Validate required environment variables at startup.
- Provide `.env.example` with names and safe placeholders only.
- Keep secrets in secret manager or deployment environment; never commit `.env` or real keys.
- Separate provider credentials by environment and workspace where applicable.
- Rotate secrets and revoke compromised credentials.

## 3. CI checks

Required pull-request checks:
- Formatting and lint.
- Type checking/static analysis.
- Unit and integration tests.
- Migration validation.
- Tenant isolation/security test suite.
- Dependency/security scan where available.
- Build check.

No agent or developer may bypass failing critical checks merely to mark a task complete.

## 4. Migration policy

- Migrations are versioned and reviewed.
- Avoid destructive schema changes without a staged migration and backup.
- Use expand/contract for changes that affect live traffic.
- Test migrations on a recent staging snapshot (anonymized as required).
- Define rollback or forward-fix approach for each risky migration.
- Do not edit historical migrations after they have been applied to shared environments unless the repository's migration policy explicitly allows it.

## 5. Release process

1. Verify PRD acceptance criteria and tests.
2. Review migration and data impact.
3. Deploy to staging.
4. Run smoke tests: auth, workspace switch, public request, quotation, booking, job, invoice, payment record, customer hub.
5. Verify worker/outbox and provider sandbox behavior.
6. Confirm backup freshness and rollback strategy.
7. Deploy with controlled rollout where possible.
8. Monitor error rate, queue backlog, latency and key conversion/activation events.
9. Announce release and known limitations.

## 6. Observability

Minimum signals:
- Application error rate and unhandled exceptions.
- API latency by route/class.
- Database connection/slow query signal.
- Queue depth and failed job count.
- Notification delivery attempts/failures.
- Payment webhook processing status.
- Booking conflict rate.
- Authentication/authorization denial spikes.
- Subscription/entitlement failures.

Logs should include request/correlation ID, safe workspace reference, actor reference where appropriate, and action. Do not log secrets, raw access tokens, OTPs, or full personal information unnecessarily.

## 7. Backup and restore

- Automated database backup with documented retention.
- Backup encryption and restricted access.
- Object storage backup/versioning if the platform hosts files.
- Restore test before paid launch and periodically thereafter.
- Document recovery point and recovery time objectives after hosting capability is known; do not promise an SLA without validation.

## 8. Incident response

Severity examples:
- **SEV-1:** cross-tenant data exposure, financial integrity compromise, widespread outage.
- **SEV-2:** core booking/payment/job operations unavailable for many customers.
- **SEV-3:** limited feature degradation with workaround.
- **SEV-4:** cosmetic or low-impact defect.

For each incident: contain, preserve evidence, assess affected tenants/data, communicate internally, follow applicable notification obligations with legal/privacy guidance, remediate, and complete a postmortem.

## 9. Rollback

- Revert application release when safe.
- Do not blindly roll back destructive data migrations.
- Prefer compatible code rollback or forward fix with backup.
- Disable faulty integration/feature through controlled configuration when possible.
- Verify domain data consistency after rollback.
