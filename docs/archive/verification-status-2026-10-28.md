# Verification status — archive record (28 October 2026)

**Current document status (23 November 2026): source-reviewed, not certified. Owner: TBD.** This archive records an earlier package snapshot. Historical test totals, runtime versions, browser observations and pass statements below are not evidence for current source, dependencies, deployment, or release readiness. No test/build/browser/database check was run while updating this document.

## Current source verification checklist — not run

Record commit, runtime, environment, command, exit code, and skipped tests before marking any item complete.

- [ ] `composer validate --strict`
- [ ] `composer ci:check` (CI currently uses PHP 8.3 and Node 22; Composer scripts run frontend checks, types, Pint, PHPStan and default Laravel tests.)
- [ ] `npm run build`; verify `public/build/manifest.json` and no stale `public/hot`.
- [ ] Run `php artisan test --configuration=phpunit.postgres.xml` only against an explicitly disposable PostgreSQL test database. Confirm the target first: the suite may reset its configured database. Never use dev/production data.
- [ ] Browser/UAT for role/scope, keyboard and mobile/desktop states, uploads/downloads, TOTP, errors and empty states using authorized test accounts.
- [ ] Validate worker, scheduler, SMTP if enabled, HTTPS/proxy/cookie configuration, backup and successful restore on the target environment.

Source references: `composer.json`, `package.json`, `.github/workflows/tests.yml`, `phpunit.xml`, `phpunit.postgres.xml`, `routes/console.php`, and `docs/deployment-dev.md`. Their presence does not prove commands or operations succeeded on the current revision.

## Historical snapshot (28 October 2026; not revalidated)

The archived package report recorded: PHPUnit 51 tests / 225 assertions with 16 skipped; PHPStan level 7 reported 0 errors; Vue typecheck, lint/format, Pint, frontend build (3,459 modules), and Composer validation passed. Runtime reported PHP 8.3.6, Laravel 13.39.0, Node 24.22.1. PostgreSQL suite was not run. These are dated package-specific observations only and should not be compared as current status without rerunning on a named commit and environment.

Historical coverage notes included report-to-finding workflow, exact monetary values, access scope, TOTP policy, administration, private exports, CSV, and audit sanitization. The report itself cautioned that tests covered only scenarios executed. It also listed outstanding PostgreSQL concurrency, browser/mobile, SMTP, worker/scheduler, retention, load, security review, and backup/restore checks. Those gaps are not represented as completed now.

The October record mentioned destructive behavior in the PostgreSQL test configuration, migration/seed/bootstrap setup, and migration-driven removal of legacy modules. These remain operational hazards: verify target DB and pending migrations; never point reset/fresh operations at data to retain; back up and test restoration before changes that can delete data. Deployment guidance now lives in `docs/deployment-dev.md`.

## Evidence limits

No claim here certifies production readiness, current test health, security, performance, browser compatibility, active schema, or backup recoverability. Keep this file as historical context; enter fresh results only with reproducible evidence tied to a specific commit and environment.
