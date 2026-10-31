<?php

namespace Tests\Unit;

use App\Jobs\BuildReportExport;
use App\Services\AuditService;
use PHPUnit\Framework\TestCase;

class AuditSanitizationTest extends TestCase
{
    public function test_nested_secrets_are_redacted_and_nonsecret_values_retained(): void
    {
        $actual = (new AuditService)->sanitize(['name' => 'Fixture', 'smtp' => ['password' => 'secret-fixture'], 'two_factor_secret' => 'otp-fixture']);
        $this->assertSame('Fixture', $actual['name']);
        $this->assertSame('[REDACTED]', $actual['smtp']['password']);
        $this->assertSame('[REDACTED]', $actual['two_factor_secret']);
        $this->assertStringNotContainsString('secret-fixture', json_encode($actual));
    }

    public function test_url_tokens_are_removed_from_audit_values(): void
    {
        $this->assertSame(['link' => 'https://example.test/file'], (new AuditService)->sanitize(['link' => 'https://example.test/file?token=private#secret']));
    }

    public function test_spreadsheet_formula_cells_are_neutralized(): void
    {
        $this->assertSame("'=1+1", BuildReportExport::csvCell('=1+1'));
        $this->assertSame("' @SUM(A1)", BuildReportExport::csvCell(' @SUM(A1)'));
        $this->assertSame('100.00', BuildReportExport::csvCell('100.00'));
        $this->assertSame('', BuildReportExport::csvCell(null));
    }
}
