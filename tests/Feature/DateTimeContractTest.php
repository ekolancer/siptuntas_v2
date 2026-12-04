<?php

namespace Tests\Feature;

use App\Support\DateTime;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class DateTimeContractTest extends TestCase
{
    public function test_payload_serializes_instants_as_utc_without_changing_calendar_dates_or_years(): void
    {
        $payload = DateTime::payload(new LengthAwarePaginator([(object) [
            'created_at' => '2026-11-16 08:00:00',
            'reviewed_at' => '2026-11-16T01:00:00Z',
            'finalized_at' => '2026-11-16 08:00:00+07',
            'report_date' => '2020-11-19', 'cutoff_date' => '2026-11-16',
            'letter_date' => CarbonImmutable::parse('2026-11-16', 'Asia/Jakarta'),
            'finished_at' => '2026-11-16', 'audit_year' => 2020, 'uploaded_at' => null,
        ]], 1, 20));
        foreach (['created_at', 'reviewed_at', 'finalized_at'] as $field) {
            $this->assertSame('2026-11-16T01:00:00.000000Z', $payload['data'][0][$field]);
        }
        $this->assertSame('2020-11-19', $payload['data'][0]['report_date']);
        $this->assertSame('2026-11-16', $payload['data'][0]['cutoff_date']);
        $this->assertSame('2026-11-16', $payload['data'][0]['letter_date']);
        $this->assertSame('2026-11-16', $payload['data'][0]['finished_at']);
        $this->assertSame(2020, $payload['data'][0]['audit_year']);
        $this->assertNull($payload['data'][0]['uploaded_at']);
    }

    public function test_wib_day_and_cutoff_cover_the_whole_calendar_day(): void
    {
        $this->assertSame('2027-01-01', DateTime::day(CarbonImmutable::parse('2026-12-31T17:00:00Z'))->toDateString());
        $cutoff = DateTime::cutoff('2026-11-16');
        $this->assertSame('2026-11-16T16:59:59.999999Z', $cutoff->utc()->toISOString());
        $this->assertTrue(DateTime::instant('2026-11-16T23:59:59.999999+07:00')->lessThanOrEqualTo($cutoff));
        $this->assertTrue(DateTime::instant('2026-11-17T00:00:00+07:00')->greaterThan($cutoff));
        $this->assertSame('01/01/2027 00:00:00 WIB', DateTime::display('2026-12-31T17:00:00Z'));
    }
}
