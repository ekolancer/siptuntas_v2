<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BnpbOrganizationSeeder extends Seeder
{
    public function run(): void
    {
        // Kode merupakan identitas internal aplikasi, bukan kode unit resmi BNPB.
        $units = [
            ['BNPB', 'KEPALA BNPB', null, 'eselon1', 'general'],
            ['IRTAMA', 'INSPEKTORAT UTAMA', 'BNPB', 'eselon1', 'inspectorate'],
            ['IR-I', 'INSPEKTORAT I', 'IRTAMA', 'eselon2', 'inspectorate'],
            ['IR-II', 'INSPEKTORAT II', 'IRTAMA', 'eselon2', 'inspectorate'],
            ['IR-III', 'INSPEKTORAT III', 'IRTAMA', 'eselon2', 'inspectorate'],
            ['SETTAMA', 'SEKRETARIAT UTAMA', 'BNPB', 'eselon1', 'general'],
            ['ROREN', 'BIRO PERENCANAAN', 'SETTAMA', 'eselon2', 'general'],
            ['ROKEU', 'BIRO KEUANGAN', 'SETTAMA', 'eselon2', 'general'],
            ['ROHOK', 'BIRO HUKUM, ORGANISASI, DAN KERJA SAMA', 'SETTAMA', 'eselon2', 'general'],
            ['ROSDMUM', 'BIRO SUMBER DAYA MANUSIA DAN UMUM', 'SETTAMA', 'eselon2', 'general'],
            ['DEP-SS', 'DEPUTI BIDANG SISTEM DAN STRATEGI', 'BNPB', 'eselon1', 'general'],
            ['DIT-PERB', 'DIREKTORAT PEMETAAN DAN EVALUASI RISIKO BENCANA', 'DEP-SS', 'eselon2', 'general'],
            ['DIT-PSPB', 'DIREKTORAT PENGEMBANGAN STRATEGI PENANGGULANGAN BENCANA', 'DEP-SS', 'eselon2', 'general'],
            ['DIT-SPB', 'DIREKTORAT SISTEM PENANGGULANGAN BENCANA', 'DEP-SS', 'eselon2', 'general'],
            ['DEP-PENCEGAHAN', 'DEPUTI BIDANG PENCEGAHAN', 'BNPB', 'eselon1', 'general'],
            ['DIT-MITIGASI', 'DIREKTORAT MITIGASI BENCANA', 'DEP-PENCEGAHAN', 'eselon2', 'general'],
            ['DIT-SIAGA', 'DIREKTORAT KESIAPSIAGAAN', 'DEP-PENCEGAHAN', 'eselon2', 'general'],
            ['DIT-PERINGATAN', 'DIREKTORAT PERINGATAN DINI', 'DEP-PENCEGAHAN', 'eselon2', 'general'],
            ['DEP-DARURAT', 'DEPUTI BIDANG PENANGANAN DARURAT', 'BNPB', 'eselon1', 'general'],
            ['DIT-KPOD', 'DIREKTORAT KOORDINASI PENGENDALIAN OPERASI DARURAT', 'DEP-DARURAT', 'eselon2', 'general'],
            ['DIT-PDW-I', 'DIREKTORAT PENANGANAN DARURAT WILAYAH I', 'DEP-DARURAT', 'eselon2', 'general'],
            ['DIT-PDW-II', 'DIREKTORAT PENANGANAN DARURAT WILAYAH II', 'DEP-DARURAT', 'eselon2', 'general'],
            ['DIT-PDW-III', 'DIREKTORAT PENANGANAN DARURAT WILAYAH III', 'DEP-DARURAT', 'eselon2', 'general'],
            ['DEP-RR', 'DEPUTI BIDANG REHABILITASI DAN REKONSTRUKSI', 'BNPB', 'eselon1', 'general'],
            ['DIT-RR-PERUMAHAN', 'DIREKTORAT REHABILITASI DAN REKONSTRUKSI PERUMAHAN', 'DEP-RR', 'eselon2', 'general'],
            ['DIT-RR-INFRA', 'DIREKTORAT REHABILITASI DAN REKONSTRUKSI INFRASTRUKTUR', 'DEP-RR', 'eselon2', 'general'],
            ['DIT-RR-SOSEKLH', 'DIREKTORAT REHABILITASI DAN REKONSTRUKSI SOSIAL, EKONOMI, DAN LINGKUNGAN HIDUP', 'DEP-RR', 'eselon2', 'general'],
            ['DEP-LOGPAL', 'DEPUTI BIDANG LOGISTIK DAN PERALATAN', 'BNPB', 'eselon1', 'general'],
            ['DIT-PLP', 'DIREKTORAT PENGELOLAAN LOGISTIK DAN PERALATAN', 'DEP-LOGPAL', 'eselon2', 'general'],
            ['DIT-OJLP', 'DIREKTORAT OPTIMASI JARINGAN LOGISTIK DAN PERALATAN', 'DEP-LOGPAL', 'eselon2', 'general'],
            ['PUSDIKLAT-PB', 'PUSAT PENDIDIKAN DAN PELATIHAN PENANGGULANGAN BENCANA', 'BNPB', 'eselon2', 'general'],
            ['PUSDATINKOM', 'PUSAT DATA, INFORMASI, DAN KOMUNIKASI KEBENCANAAN', 'BNPB', 'eselon2', 'general'],
            ['PUSBIN-JF', 'PUSAT PEMBINAAN JABATAN FUNGSIONAL KEBENCANAAN', 'BNPB', 'eselon2', 'general'],
        ];

        DB::transaction(function () use ($units): void {
            $ids = [];
            $timestamp = now();

            foreach ($units as [$code, $name, $parentCode, $level, $classification]) {
                $existing = DB::table('organizational_units')->where('code', $code)->first();
                $attributes = [
                    'name' => $name,
                    'parent_id' => $parentCode === null ? null : ($this->parentId($ids, $parentCode)),
                    'organization_level' => $level,
                    'classification' => $classification,
                    'updated_at' => $timestamp,
                ];

                if ($existing !== null) {
                    $ids[$code] = $existing->id;
                } else {
                    $ids[$code] = DB::table('organizational_units')->insertGetId([
                        'code' => $code,
                        ...$attributes,
                        'is_active' => true,
                        'created_at' => $timestamp,
                    ]);
                }
            }
        });
    }

    /** @param array<string, int> $ids */
    private function parentId(array $ids, string $code): int
    {
        return $ids[$code] ?? throw new \LogicException('Parent unit must be seeded before its child.');
    }
}
