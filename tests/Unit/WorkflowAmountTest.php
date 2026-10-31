<?php

namespace Tests\Unit;

use App\Services\FindingWorkflow;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkflowAmountTest extends TestCase
{
    public function test_rupiah_keeps_all_digits_and_two_decimal_places(): void
    {
        $this->assertSame('9999999999999999999999.99', FindingWorkflow::amount('9999999999999999999999.99'));
        $this->assertSame('75000000.00', FindingWorkflow::amount('75000000'));
        $this->assertSame('0.00', FindingWorkflow::amount('0'));
        $this->assertSame('1.20', FindingWorkflow::amount('0001.2'));
    }

    #[DataProvider('invalidAmounts')]
    public function test_ambiguous_negative_or_excess_precision_values_are_rejected(mixed $amount): void
    {
        $this->expectException(ValidationException::class);
        FindingWorkflow::amount($amount);
    }

    public static function invalidAmounts(): array
    {
        return [['-1'], ['1,000'], ['100.001'], ['1e6'], ['1.000,00'], ['10000000000000000000000'], [null], [[]]];
    }

    public function test_business_identity_normalizes_case_and_whitespace(): void
    {
        $this->assertSame('laporan pemeriksaan unit a', FindingWorkflow::normalizedTitle("  Laporan  PEMERIKSAAN\tUnit A  "));
    }
}
