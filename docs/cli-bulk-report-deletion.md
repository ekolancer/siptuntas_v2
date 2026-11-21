# Scoped report deletion CLI

Command: `php artisan sip-tuntas:reports-delete`.

Preview is default. Execution is permanent, restricted to `local` or `testing`, and requires an explicit operator, reason (5–2000 characters), and typed `HAPUS`. There is no automatic operator selection or `--force` bypass. Never use this command against main/production data, including by changing `APP_ENV` to bypass the restriction. Back up disposable development data before execution.

## Preview

```bash
php artisan sip-tuntas:reports-delete --actor=42 --source=APIP --year=2026
php artisan sip-tuntas:reports-delete --actor=42 --unit=12
php artisan sip-tuntas:reports-delete --actor=42 --id=101 --id=102
```

IDs above are examples; replace with verified local IDs. At least one of `--source`, `--year`, `--unit`, or repeatable `--id` is mandatory. Multiple filters intersect, not union.

- `--source`: exactly `APIP`, `BPK`, or `BPKP`.
- `--year`: four digits, 1900–2200.
- `--unit`: existing positive organizational unit ID. Selects only reports with findings, all belonging to that exact audited unit. Mixed-unit reports are excluded, not partially deleted.
- `--id`: positive integer report ID. Duplicates, missing IDs, or IDs outside other supplied filters reject the batch.
- `--actor`: positive user ID with active, valid assignment granting `reports.delete`. AccessService checks permission and full report coverage for preview and execution. Inaccessible targets reject the entire selection.

Preview lists report IDs, sources, titles, years, lifecycle status, and aggregate report/finding/recommendation/submission-attachment/completion-statement counts. Attachment counts include external links; completion statements are counted separately. Counts describe database rows, not unique physical files. Closed reports are shown but reject the operation. Reopen through the normal authorized lifecycle workflow first; this command never reopens automatically.

## Execute

```bash
php artisan sip-tuntas:reports-delete --actor=42 --id=101 --id=102 --execute --reason="Remove disposable imported fixtures"
```

Check the preview printed by this invocation, then enter exactly `HAPUS` at the prompt. `yes`, empty input, and `--no-interaction` do not authorize deletion. Cancellation returns a nonzero exit code. Empty selections change nothing.

Execution locks and rechecks scoped report IDs, report versions, findings, recommendations, attachments and completion statements against the in-process preview snapshot. Scope/data drift, revoked access, stale versions, closed reports, or any deletion failure roll back the whole batch, including deletion audit entries. Rerun preview after resolving drift. Locks follow the existing parent-report locking convention used by workflow writes; SQLite testing does not prove production database concurrency behavior.

Existing audit logs remain. Successful deletion adds one `reports.deleted` audit per report under the explicit actor, including reason and authority snapshot. Historical import recommendation mappings are removed with their findings; batch provenance records remain. Finding and available recommendation workflow pointers are cleared before child rows are removed.

Asset cleanup is scheduled only after the outer transaction commits. Still-referenced/shared assets remain protected by `UnusedAssetCleanup`; storage failures are logged and may require operator cleanup. A successful database deletion does not guarantee every physical file was removed. No audit log purge or import-batch purge is performed.

## Isolated validation

```bash
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL='' vendor/bin/phpunit tests/Feature/PermanentDeletionTest.php tests/Feature/BulkDeleteReportsCommandTest.php tests/Feature/UnusedAssetCleanupTest.php
```

This uses disposable in-memory SQLite, not application data. Do not run destructive commands against the normal development database to validate this feature.
