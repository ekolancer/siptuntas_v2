<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('organizational_units')->restrictOnDelete();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('organization_level', 20);
            $t->string('classification', 30)->default('general');
            $t->boolean('is_active')->default(true);
            $t->timestampsTz();
        });
        Schema::create('file_assets', function (Blueprint $t) {
            $t->id();
            $t->string('storage_disk')->default('local');
            $t->string('storage_key')->unique();
            $t->string('original_name');
            $t->string('mime_type');
            $t->unsignedBigInteger('size_bytes');
            $t->string('checksum', 64);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('scan_status')->default('validated');
            $t->string('access_class')->default('private');
            $t->timestampsTz();
        });
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organizational_unit_id')->constrained()->restrictOnDelete();
            $t->string('employee_number')->nullable()->unique();
            $t->string('name');
            $t->string('position')->nullable();
            $t->string('grade')->nullable();
            $t->foreignId('photo_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $t->boolean('is_active')->default(true);
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('employee_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->string('username')->nullable()->unique();
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('auth_version')->default(0);
            $t->timestampTz('archived_at')->nullable();
        });
        Schema::create('employee_trainings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('organizer')->nullable();
            $t->integer('training_year')->nullable();
            $t->foreignId('certificate_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $t->date('completed_at')->nullable();
            $t->timestampsTz();
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('lock_version')->default(0);
            $t->timestampsTz();
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('module');
            $t->string('description');
            $t->string('resource_kind');
            $t->timestampsTz();
        });
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained()->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('created_at')->nullable();
            $t->primary(['role_id', 'permission_id']);
        });
        Schema::create('user_access_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->string('scope_type', 30);
            $t->foreignId('scope_unit_id')->nullable()->constrained('organizational_units')->restrictOnDelete();
            $t->timestampTz('valid_from');
            $t->timestampTz('revoked_at')->nullable();
            $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason');
            $t->timestampsTz();
        });
        Schema::create('audit_reports', function (Blueprint $t) {
            $t->id();
            $t->string('source', 10);
            $t->date('report_date');
            $t->string('title');
            $t->string('normalized_title');
            $t->string('report_number')->nullable();
            $t->string('issuer')->nullable();
            $t->integer('audit_year')->nullable();
            $t->text('report_link')->nullable();
            $t->text('assignment_link')->nullable();
            $t->string('lifecycle_status', 10)->default('open');
            $t->unsignedBigInteger('lock_version')->default(0);
            $t->timestampTz('archived_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampsTz();
            $t->unique(['source', 'report_date', 'normalized_title'], 'reports_business_identity');
            $t->index(['source', 'report_date']);
        });
        Schema::create('findings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_report_id')->constrained()->restrictOnDelete();
            $t->foreignId('audited_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $t->foreignId('handling_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->decimal('original_amount', 24, 2)->nullable();
            $t->decimal('initial_btl_amount', 24, 2)->nullable();
            $t->decimal('effective_baseline_amount', 24, 2)->nullable();
            $t->unsignedInteger('content_version')->default(1);
            $t->unsignedBigInteger('lock_version')->default(0);
            $t->string('business_status', 10)->default('BTL');
            $t->unsignedBigInteger('current_submission_id')->nullable();
            $t->unsignedBigInteger('current_review_id')->nullable();
            $t->unsignedBigInteger('current_finalization_id')->nullable();
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
            $t->index('handling_unit_id');
            $t->index('audited_unit_id');
        });
        Schema::create('recommendations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('sequence');
            $t->text('content');
            $t->string('kind', 20);
            $t->decimal('original_baseline_amount', 24, 2)->nullable();
            $t->decimal('effective_baseline_amount', 24, 2)->nullable();
            $t->unsignedInteger('content_version')->default(1);
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
        });
        Schema::create('finding_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->jsonb('snapshot');
            $t->text('reason');
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('created_at');
            $t->unique(['finding_id', 'version']);
        });
        Schema::create('recommendation_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recommendation_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->unsignedInteger('finding_content_version');
            $t->text('content');
            $t->string('kind', 20);
            $t->decimal('baseline_amount', 24, 2)->nullable();
            $t->text('reason');
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('created_at');
            $t->unique(['recommendation_id', 'version']);
        });
        Schema::create('finding_assignment_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->foreignId('old_handling_unit_id')->nullable()->constrained('organizational_units')->restrictOnDelete();
            $t->foreignId('new_handling_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason');
            $t->timestampTz('created_at');
        });
        Schema::create('evidence_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('revision_no');
            $t->unsignedInteger('finding_content_version');
            $t->string('status', 20)->default('submitted');
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('submitted_at');
            $t->text('general_description')->nullable();
            $t->foreignId('supersedes_id')->nullable()->constrained('evidence_submissions')->restrictOnDelete();
            $t->timestampsTz();
            $t->unique(['finding_id', 'revision_no']);
        });
        Schema::create('submission_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('submission_id')->constrained('evidence_submissions')->restrictOnDelete();
            $t->foreignId('recommendation_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('recommendation_version');
            $t->decimal('claimed_amount', 24, 2)->nullable();
            $t->text('followup_description');
            $t->unique(['submission_id', 'recommendation_id']);
        });
        Schema::create('submission_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('submission_id')->constrained('evidence_submissions')->restrictOnDelete();
            $t->string('kind', 10);
            $t->foreignId('file_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $t->text('external_url')->nullable();
            $t->text('description');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('created_at');
        });
        Schema::create('attachment_item_links', function (Blueprint $t) {
            $t->foreignId('attachment_id')->constrained('submission_attachments')->restrictOnDelete();
            $t->foreignId('submission_item_id')->constrained()->restrictOnDelete();
            $t->primary(['attachment_id', 'submission_item_id']);
        });
        Schema::create('review_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->foreignId('submission_id')->constrained('evidence_submissions')->restrictOnDelete();
            $t->unsignedInteger('finding_content_version');
            $t->unsignedInteger('revision_no');
            $t->string('status', 20)->default('submitted');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('reviewed_at');
            $t->foreignId('supersedes_id')->nullable()->constrained('review_batches')->restrictOnDelete();
            $t->timestampsTz();
            $t->unique(['finding_id', 'revision_no']);
        });
        Schema::create('review_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('review_batch_id')->constrained()->restrictOnDelete();
            $t->foreignId('recommendation_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('recommendation_version');
            $t->string('recommended_status', 10);
            $t->decimal('reviewed_amount', 24, 2)->nullable();
            $t->text('review_description');
            $t->unique(['review_batch_id', 'recommendation_id']);
        });
        Schema::create('finalization_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->foreignId('review_batch_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('finding_content_version');
            $t->unsignedInteger('revision_no');
            $t->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('finalized_at');
            $t->jsonb('assignment_snapshot');
            $t->uuid('request_id');
            $t->timestampsTz();
            $t->unique(['finding_id', 'revision_no']);
        });
        Schema::create('finalization_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finalization_batch_id')->constrained()->restrictOnDelete();
            $t->foreignId('review_item_id')->constrained()->restrictOnDelete();
            $t->foreignId('recommendation_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('recommendation_version');
            $t->string('final_status', 10);
            $t->decimal('recognized_amount', 24, 2)->nullable();
            $t->string('amount_source', 30);
            $t->text('verification_description');
            $t->unique(['finalization_batch_id', 'recommendation_id']);
        });
        Schema::create('assessment_invalidations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->foreignId('invalidated_review_id')->nullable()->constrained('review_batches')->restrictOnDelete();
            $t->foreignId('invalidated_finalization_id')->nullable()->constrained('finalization_batches')->restrictOnDelete();
            $t->string('cause_type');
            $t->unsignedBigInteger('cause_id')->nullable();
            $t->text('reason');
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('created_at');
        });
        Schema::table('findings', function (Blueprint $t) {
            $t->foreign('current_submission_id')->references('id')->on('evidence_submissions')->restrictOnDelete();
            $t->foreign('current_review_id')->references('id')->on('review_batches')->restrictOnDelete();
            $t->foreign('current_finalization_id')->references('id')->on('finalization_batches')->restrictOnDelete();
        });
        Schema::create('report_lifecycle_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('audit_report_id')->constrained()->restrictOnDelete();
            $t->string('action');
            $t->string('from_status');
            $t->string('to_status');
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason');
            $t->unsignedBigInteger('report_version');
            $t->uuid('request_id');
            $t->timestampTz('created_at');
        });
        Schema::create('report_event_findings', function (Blueprint $t) {
            $t->foreignId('event_id')->constrained('report_lifecycle_events')->restrictOnDelete();
            $t->foreignId('finding_id')->constrained()->restrictOnDelete();
            $t->foreignId('finalization_batch_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedInteger('content_version');
            $t->boolean('is_affected')->default(false);
            $t->jsonb('snapshot');
            $t->primary(['event_id', 'finding_id']);
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->timestampTz('occurred_at')->index();
            $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('actor_type')->default('user');
            $t->jsonb('actor_snapshot')->nullable();
            $t->foreignId('assignment_id')->nullable()->constrained('user_access_assignments')->nullOnDelete();
            $t->jsonb('authority_snapshot')->nullable();
            $t->string('module');
            $t->string('action');
            $t->string('result')->default('succeeded');
            $t->string('resource_type')->nullable();
            $t->unsignedBigInteger('resource_id')->nullable();
            $t->unsignedBigInteger('report_id')->nullable();
            $t->unsignedBigInteger('finding_id')->nullable();
            $t->unsignedBigInteger('handling_unit_id')->nullable();
            $t->uuid('request_id')->index();
            $t->string('route_name')->nullable();
            $t->string('http_method', 10)->nullable();
            $t->unsignedSmallInteger('response_status')->nullable();
            $t->jsonb('sanitized_changes')->nullable();
            $t->text('reason')->nullable();
            $t->jsonb('client_context')->nullable();
            $t->index(['resource_type', 'resource_id']);
            $t->index(['handling_unit_id', 'occurred_at']);
        });
        Schema::create('site_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->jsonb('value')->nullable();
            $t->text('encrypted_value')->nullable();
            $t->boolean('is_secret')->default(false);
            $t->unsignedInteger('schema_version')->default(1);
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampsTz();
        });
        Schema::create('security_policy_versions', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('version')->unique();
            $t->boolean('totp_required')->default(false);
            $t->timestampTz('effective_at');
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason');
            $t->timestampTz('created_at');
        });
        Schema::create('news_articles', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->text('body');
            $t->foreignId('cover_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('publication_status')->default('draft');
            $t->timestampTz('published_at')->nullable();
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->foreignId('file_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $t->text('external_url')->nullable();
            $t->string('visibility')->default('private');
            $t->string('publication_status')->default('draft');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
        });
        Schema::create('correspondence_items', function (Blueprint $t) {
            $t->id();
            $t->string('direction');
            $t->string('letter_number');
            $t->date('letter_date');
            $t->string('sender');
            $t->string('recipient');
            $t->text('subject');
            $t->foreignId('organizational_unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('file_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
        });
        Schema::create('correspondence_dispositions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('correspondence_item_id')->constrained()->restrictOnDelete();
            $t->foreignId('target_unit_id')->constrained('organizational_units')->restrictOnDelete();
            $t->text('instructions');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestampsTz();
        });
        Schema::create('export_jobs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('assignment_id')->constrained('user_access_assignments')->restrictOnDelete();
            $t->string('resource_kind');
            $t->jsonb('filters');
            $t->string('status')->default('pending');
            $t->foreignId('result_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $t->timestampTz('expires_at')->nullable();
            $t->uuid('request_id');
            $t->timestampsTz();
        });
        Schema::create('monitoring_checks', function (Blueprint $t) {
            $t->id();
            $t->string('check_code')->index();
            $t->string('status');
            $t->timestampTz('checked_at');
            $t->timestampTz('expires_at');
            $t->jsonb('sanitized_details')->nullable();
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX one_open_assignment_per_user ON user_access_assignments(user_id) WHERE revoked_at IS NULL');
            DB::statement("ALTER TABLE user_access_assignments ADD CONSTRAINT assignment_scope_valid CHECK ((scope_type = 'global' AND scope_unit_id IS NULL) OR (scope_type IN ('audited_eselon1','audited_eselon2','handling_inspectorate') AND scope_unit_id IS NOT NULL))");
            DB::statement("ALTER TABLE audit_reports ADD CONSTRAINT report_source_valid CHECK (source IN ('APIP','BPK','BPKP'))");
            DB::statement("ALTER TABLE audit_reports ADD CONSTRAINT report_lifecycle_valid CHECK (lifecycle_status IN ('open','closed'))");
            DB::statement("ALTER TABLE recommendations ADD CONSTRAINT recommendation_amount_valid CHECK ((original_baseline_amount IS NULL OR original_baseline_amount >= 0) AND ((kind='financial' AND effective_baseline_amount IS NOT NULL AND effective_baseline_amount >= 0) OR (kind='nonfinancial' AND effective_baseline_amount IS NULL)))");
            DB::statement("ALTER TABLE submission_attachments ADD CONSTRAINT attachment_kind_valid CHECK ((kind='file' AND file_asset_id IS NOT NULL AND external_url IS NULL) OR (kind='link' AND file_asset_id IS NULL AND external_url IS NOT NULL))");
            DB::statement("ALTER TABLE finalization_items ADD CONSTRAINT final_status_valid CHECK (final_status IN ('SS','BSS'))");
            DB::statement('ALTER TABLE finalization_items ADD CONSTRAINT recognized_nonnegative CHECK (recognized_amount IS NULL OR recognized_amount >= 0)');
            DB::statement("ALTER TABLE review_items ADD CONSTRAINT review_status_valid CHECK (recommended_status IN ('SS','BSS'))");
            DB::statement('ALTER TABLE review_items ADD CONSTRAINT reviewed_nonnegative CHECK (reviewed_amount IS NULL OR reviewed_amount >= 0)');
            DB::statement('ALTER TABLE submission_items ADD CONSTRAINT claimed_nonnegative CHECK (claimed_amount IS NULL OR claimed_amount >= 0)');
        }
    }

    public function down(): void
    {
        if (DB::table('report_lifecycle_events')->exists()) {
            throw new RuntimeException('Rollback ditolak: riwayat lifecycle telah tersedia. Gunakan prosedur restore yang direview.');
        }
        Schema::table('findings', function (Blueprint $t) {
            $t->dropForeign(['current_submission_id']);
            $t->dropForeign(['current_review_id']);
            $t->dropForeign(['current_finalization_id']);
        });
        foreach (['monitoring_checks', 'export_jobs', 'correspondence_dispositions', 'correspondence_items', 'documents', 'news_articles', 'security_policy_versions', 'site_settings', 'audit_logs', 'report_event_findings', 'report_lifecycle_events', 'assessment_invalidations', 'finalization_items', 'finalization_batches', 'review_items', 'review_batches', 'attachment_item_links', 'submission_attachments', 'submission_items', 'evidence_submissions', 'finding_assignment_histories', 'recommendation_versions', 'finding_versions', 'recommendations', 'findings', 'audit_reports', 'user_access_assignments', 'role_permissions', 'permissions', 'roles', 'employee_trainings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('employee_id');
            $t->dropColumn(['username', 'is_active', 'auth_version', 'archived_at']);
        });
        Schema::dropIfExists('employees');
        Schema::dropIfExists('file_assets');
        Schema::dropIfExists('organizational_units');
    }
};
