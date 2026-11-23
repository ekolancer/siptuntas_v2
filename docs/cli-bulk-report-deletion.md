# Scoped report deletion CLI

> **Updated:** 2026-11-23
> **Status:** Operator guide derived from current command/service source; not a test or production-approval record.
> **Owner:** TBD
> **Sources:** [command](../app/Console/Commands/SipTuntasBulkDeleteReports.php), [service](../app/Services/PermanentDeletionService.php), [feature tests](../tests/Feature/BulkDeleteReportsCommandTest.php), [deletion tests](../tests/Feature/PermanentDeletionTest.php).

Command: `php artisan sip-tuntas:reports-delete`.

**Destructive action.** Preview is default. Execution permanently deletes matching report and workflow rows. Allowed only when Laravel environment is `local` or `testing`; never change `APP_ENV` to bypass this check. Do not use against production or primary data. No automatic actor and no `--force` bypass. Use only explicitly disposable, authorized data.

## Preview and scope

```bash
php artisan sip-tuntas:reports-delete --actor=42 --source=APIP --year=2026
php artisan sip-tuntas:reports-delete --actor=42 --unit=12
php artisan sip-tuntas:reports-delete --actor=42 --id=101 --id=102
```

IDs are examples; substitute verified local IDs. At least one of `--source`, `--year`, `--unit`, or repeatable `--id` is required. Multiple filters intersect.

- `--source`: exact `APIP`, `BPK`, or `BPKP`.
- `--year`: four digits, 1900–2200.
- `--unit`: existing positive organizational unit ID. Selects reports with findings, all of which belong to that exact audited unit. Mixed-unit reports are excluded, not partially deleted.
- `--id`: positive report IDs. Duplicate IDs, missing IDs, or IDs not matching other supplied filters reject the batch.
- `--actor`: positive active user ID with valid assignment granting `reports.delete`. Access is checked for preview and execution; actor must cover every report. Inaccessible targets reject the entire selection.

Preview lists matching IDs, source, title, year, lifecycle, and aggregate counts for reports/findings/recommendations/attachments/completion statements. Attachment count includes external links and counts database rows, not unique physical files. Closed reports appear in preview but reject the operation. Reopen via normal authorized lifecycle workflow first; command never reopens automatically.

## Execution requirements

```bash
php artisan sip-tuntas:reports-delete --actor=42 --id=101 --id=102 --execute --reason="Remove disposable imported fixtures"
```

Review preview printed by this invocation. Command then requires interactive input exactly `HAPUS`. `yes`, blank input, and `--no-interaction` do not authorize deletion. Cancellation exits nonzero. Reason must contain 5–2000 characters. Empty match changes nothing.

Execution locks and rechecks selected IDs, versions, report snapshot, scope and authorization against preview. Scope/data drift, revoked access, stale versions, closed reports, or any deletion failure roll back entire batch, including deletion audit records. Rerun preview after resolving drift. Locks follow existing parent-report locking convention; SQLite tests do not prove production DB concurrency behavior.

## Deleted and retained data

Report and finding workflow children are removed transactionally, including recommendations, submissions/items/attachments, reviews, finalizations, returns, invalidations, lifecycle events/statements, related historical import recommendation mappings, and finding notifications. Historical import batch provenance remains. Existing audit logs remain; each successful report deletion records `reports.deleted` under explicit actor, reason, and authority snapshot. No audit-log or import-batch purge occurs.

Asset cleanup is scheduled only after outer transaction commits. Still-referenced/shared assets remain protected by `UnusedAssetCleanup`. Storage failures are logged and may need operator cleanup; successful DB deletion does not guarantee physical file removal.

## Isolated validation

Use disposable in-memory SQLite only; never substitute normal application DB settings:

```bash
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL='' vendor/bin/phpunit tests/Feature/PermanentDeletionTest.php tests/Feature/BulkDeleteReportsCommandTest.php tests/Feature/UnusedAssetCleanupTest.php
```

Tests are documented as available checks, not as executed for this documentation update. No deletion or migration was run while updating this guide.
