# Optimization review and verification checklist

**Review date:** 2026-11-23 · **Owner:** TBD · **Status:** source-reviewed, not certified.

This is a source-grounded review, not a new full security audit or benchmark. No tests, builds, database inspection, migration, browser session, deployment, or external service were run for this update. Historical measurements and test results below are records from prior dated runs only; they do not establish current status. Repository source is authority for current implementation; validate runtime behavior against the deployed commit before release.

## Current implementation map

| Area                 | Current source evidence                                                       | What source establishes                                                                                                                                                      |
| -------------------- | ----------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| PHP/runtime          | `composer.json`, `composer.lock`                                              | Composer constraint is PHP `^8.3`; lockfile is dependency resolution, not installed/runtime proof.                                                                           |
| Frontend             | `package.json`, `package-lock.json`                                           | `npm ci`; `npm run build` runs color-token checks then `vp build`; `npm run check`, `npm run types:check`, `npm run build:ssr` are defined.                                  |
| CI                   | `.github/workflows/tests.yml`                                                 | Push to `main` and PR use PHP 8.3, Node 22; runs `composer setup` then `composer ci:check`. Setup includes migrations, so this CI job is not a production deployment recipe. |
| Database/environment | `.env.example`, `config/database.php`, `config/queue.php`, `config/cache.php` | Template defaults to PostgreSQL, database queue, file cache, local filesystem, debug enabled and log mailer. Production values must be independently configured.             |
| HTTP                 | `routes/web.php`, `bootstrap/app.php`                                         | Business routes are inside `auth`; sensitive actions have route middleware. Route declarations do not prove complete authorization or deployed proxy/TLS configuration.      |
| Scheduling           | `routes/console.php`, `config/sip-tuntas.php`                                 | Health command every minute, SLA notifications daily at 08:00, retention daily at 02:00 only when retention execution is enabled. Retention env default is false.            |
| Queue                | `config/queue.php`, `app/Jobs/BuildReportExport.php`                          | Database queue default; `retry_after` default 90 seconds. Configure persistent worker and timeout below retry-after.                                                         |
| Tests                | `phpunit.xml`, `phpunit.postgres.xml`, `tests/Feature/*OptimizationTest.php`  | SQLite/default and explicit PostgreSQL configurations and focused optimization tests exist. Presence of tests does not mean they were run for this update.                   |

## Source-reviewed optimization areas

### Export and notifications

Prior report documented batching/streaming in `app/Jobs/BuildReportExport.php` and batched access resolution for notifications. Relevant regression files include `tests/Feature/ExportOptimizationTest.php` and `tests/Feature/NotificationOptimizationTest.php`. Re-run those tests on the target commit and compare query counts, recipient/scope behavior, CSV values, escaping, and download authorization before making a current performance claim. Streaming does not by itself establish constant total memory if metadata grows with export size.

### Dashboard and database

Prior report documented dashboard aggregation and a `finding_returns_latest_lookup` index migration. Verify current migration status and query plans on the target database engine before claiming an index is applied or beneficial. SQLite fixture plans are not PostgreSQL production plans. Never use `migrate:fresh` against data that must be retained.

### Cleanup and data retention

Prior report recorded removal of legacy UI branches and migrations for retired modules. Migration source only describes intended schema changes; it cannot establish the active database's migration history, external consumers, retention duties, or backup validity. No table should be dropped based on stale reports alone.

### Security boundary

This document does not repeat or extend a full security audit. Previous report recorded local fixes around export download authorization, historical-import payload redaction, and password-change audit logging. Confirm code/tests on current commit for those specific behaviors; do not treat those records as deployment verification or as evidence that all OWASP categories are clear. Server TLS/proxy, PHP-FPM, secret handling, malware scanning, alerting, and backup access need separate operational evidence.

## Verification checklist (not run for this update)

Record target commit, runtime versions, command, exit status, skipped tests, and environment before marking any item verified.

- [ ] `composer validate --strict`
- [ ] `composer ci:check` (includes frontend check, type check, Pint, PHPStan, and default Laravel tests through Composer scripts)
- [ ] `npm run build`; verify `public/build/manifest.json` and no stale `public/hot`
- [ ] `php artisan test --configuration=phpunit.postgres.xml` against an explicitly disposable PostgreSQL test database only. This suite can reset its configured database; verify the database name/connection first. Never point it at dev/production data.
- [ ] Focused export, notification, dashboard, and workflow regression tests; compare baseline and current measurements using same fixture, engine, hardware, warm-up, and process conditions.
- [ ] Inspect pending migrations and PostgreSQL `EXPLAIN` on a non-production clone; do not infer live schema state from migration files.
- [ ] Browser/UAT with approved test accounts for roles/scopes, uploads/downloads, export worker, errors, and mobile/desktop states.
- [ ] Deployment checks: HTTPS/proxy/cookie flags, Nginx public document root, persistent worker, scheduler heartbeat, SMTP if enabled, backup and a successful restore drill.

## Historical measurement and verification record (not current status)

Prior dated work recorded these local fixture query counts; they are not production measurements and have not been rerun for this review:

| Operation                                           |           Historical before |    Historical after |
| --------------------------------------------------- | --------------------------: | ------------------: |
| Finalized-finding export, 10 / 100 / 1,000 findings |     45 / 315 / 3,015 SELECT | 18 / 18 / 31 SELECT |
| Return notifications, 10 / 100 / 1,000 candidates   |     91 / 902 / 9,011 SELECT |   5 / 6 / 51 SELECT |
| Finding-event notifications                         |     82 / 892 / 9,001 SELECT |   5 / 5 / 50 SELECT |
| Management notifications                            | 111 / 1,102 / 11,011 SELECT |   5 / 6 / 51 SELECT |
| SLA notification command                            |    101 / 912 / 9,021 SELECT | 15 / 16 / 61 SELECT |

The prior report also recorded local dashboard SQLite measurements, test counts, static analysis, advisory-feed checks, and dependency updates. Those are deliberately not promoted to current pass claims: test runs are commit/dependency/environment-specific, advisory feeds change, and local timing is not a deployment benchmark. Refer to version history/CI evidence for the original run details if needed.

## Limits

No current test, lint, type check, build, benchmark, browser run, PostgreSQL access, migration, staging/production check, backup, or restore was performed while updating this document. Source inspection cannot establish deployed dependency versions, live schema, real query plans, latency, peak memory, security configuration, or restore readiness. Status remains **source-reviewed, not certified** until applicable checklist evidence is collected.
