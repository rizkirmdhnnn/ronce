# Contributing to RONCE

Thanks for taking the time to contribute. This document explains how to get set
up, what we expect from a change, and how to get it merged.

## Getting started

1. Read the [README](README.md) and get the app running locally.
2. Make sure the test suite passes on a clean checkout:

    ```bash
    php artisan test --compact
    ```

If that fails before you have changed anything, open an issue — it is a
environment problem worth fixing for everyone.

## Ways to contribute

- **Bug reports** — include versions, reproduction steps, expected vs actual.
- **Documentation** — typos, unclear setup steps and missing examples are all
  valuable.
- **Features** — open an issue first so we can agree on scope before you build.
- **Tests** — extra coverage for edge cases is always welcome.

## Development workflow

```bash
git checkout -b feat/short-description
# ... work ...
composer ci:check          # lint, static analysis, tests, frontend checks
git commit -m "feat: describe the change"
```

### Commit messages

We loosely follow [Conventional Commits](https://www.conventionalcommits.org):

```
feat: add per-resource appointment scheduling
fix: prevent duplicate reference on public submission
docs: clarify PostgreSQL requirement
refactor: extract invoice total calculation
test: cover quotation supersession
chore: bump dependencies
```

Write the subject in the imperative mood, keep it under ~72 characters, and use
the body to explain **why** the change was needed.

## What we look for in a pull request

- **Scope.** One logical change per PR. Unrelated refactors make review slow.
- **Tests.** Behaviour changes need tests. Copy and styling changes do not.
- **Server-side authorization.** Any new route must resolve the workspace and
  check a capability. Hiding a button is not a guard.
- **Money safety.** Amounts stay as integer minor units. Never introduce floats.
- **No silent failures.** If an action can be rejected, the UI must show why.
- **Conventions.** Match the surrounding code. Sibling files are the reference.

## Code conventions

### PHP

- PSR-12, enforced by Pint (`vendor/bin/pint --dirty`).
- Explicit parameter and return types.
- Constructor property promotion for dependencies.
- PHPDoc for array shapes; inline comments only for non-obvious logic.
- Domain logic belongs in `app/Services`, not controllers or models.

### TypeScript / React

- Functional components, hooks, no class components.
- Inertia's `useForm` for forms; `router` for programmatic visits.
- No business rules in components — call a Laravel endpoint.
- Types live in `resources/js/types`.

### Database

- New migrations only; never edit an applied migration in a shared environment.
- Every tenant-owned table carries `workspace_id` and is queried through the
  workspace relationship.
- Add an index for any column you filter or sort on in a list view.

## Testing

Tests run against PostgreSQL, because the schema depends on `btree_gist` and an
exclusion constraint that SQLite cannot emulate.

```bash
php artisan test --compact
vendor/bin/pest tests/Feature/PublicBookingTest.php
php artisan test --compact --filter="two confirmed appointments"
```

When adding tests:

- Prefer feature tests over unit tests — most behaviour crosses HTTP.
- Use factories rather than hand-building models.
- Test the failure mode, not only the happy path. Authorization and validation
  regressions are the expensive ones.

## Reporting a security issue

Please **do not** open a public issue for a vulnerability. Contact the maintainers
privately with details and a reproduction, and allow time for a fix before
disclosure.

## Code of conduct

Be respectful and assume good intent. Harassment, discrimination and personal
attacks are not welcome. Maintainers may remove comments or contributions that
violate this.

## License

By contributing you agree that your contribution is licensed under the
[MIT License](LICENSE) that covers this project.
