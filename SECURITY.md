# Security Policy

## Supported versions

This project is under active development. Security fixes land on the latest
release only.

| Version       | Supported |
| ------------- | --------- |
| Latest `main` | ✅        |
| Older tags    | ❌        |

## Reporting a vulnerability

**Please do not open a public issue for a security problem.**

Report it privately to the maintainers with:

- a description of the issue and its impact;
- steps to reproduce, or a proof of concept;
- the version or commit you tested;
- any suggested fix, if you have one.

You can expect an acknowledgement within a few days. We will keep you informed
while a fix is prepared and credit you in the release notes unless you ask us not
to.

## Scope

In scope:

- authentication and session handling (staff and customer guards);
- cross-tenant access — reading or mutating another workspace's data;
- privilege escalation between roles;
- guest access token leakage or reuse;
- injection (SQL, template, header);
- exposure of internal notes, costs or private links to customers;
- payment or invoice state manipulation.

Out of scope:

- issues that require a compromised server, database or mail account;
- missing hardening headers with no demonstrated impact;
- rate-limit tuning without a demonstrated denial of service;
- social engineering;
- vulnerabilities in dependencies that are already publicly disclosed and
  tracked by Dependabot.

## Deployment hardening

If you are running this in production, verify at minimum:

- `APP_ENV=production` and `APP_DEBUG=false` — debug mode exposes stack traces
  and env values;
- `APP_KEY` is generated and secret;
- HTTPS with `SESSION_SECURE_COOKIE=true` and `SESSION_ENCRYPT=true`;
- a real mail provider instead of `MAIL_MAILER=log`;
- automated database backups with a restore that has actually been tested;
- the scheduler and queue worker are running, so the notification outbox drains.

See the "Security notes" and "Production deployment" sections of the
[README](README.md) for the full list.
