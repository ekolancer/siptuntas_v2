<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;
use ZipArchive;

class HistoricalFindingWorkbook
{
    private const REPORT_HEADERS = ['ID laporan sumber', 'Sumber audit', 'Nomor laporan', 'Tanggal laporan', 'Tahun audit', 'Judul laporan', 'Penerbit', 'Tautan LHP', 'Tautan penugasan', 'Status laporan asal', 'Catatan'];

    private const FINDING_HEADERS = ['ID laporan sumber', 'ID temuan asal', 'ID saran sumber', 'Kode unit diperiksa', 'Kode inspektorat', 'Judul temuan', 'Uraian temuan', 'Isi saran', 'Jenis saran', 'Nilai acuan (Rp)', 'Status per cutoff', 'Nilai tindak lanjut (Rp)', 'Tautan bukti', 'Catatan'];

    /** @return array<string, mixed> */
    public function preview(string $path, string $cutoff): array
    {
        $this->checkArchive($path);
        $sheets = $this->readSheets($path);
        foreach (['Laporan', 'Temuan dan Saran'] as $name) {
            if (! isset($sheets[$name])) {
                $this->error('file', "Sheet '{$name}' tidak ditemukan. Gunakan format template impor temuan.");
            }
        }
        $reports = $this->records($sheets['Laporan'], self::REPORT_HEADERS, 'Laporan');
        $recommendations = $this->records($sheets['Temuan dan Saran'], self::FINDING_HEADERS, 'Temuan dan Saran');
        if (count($reports) > 500 || count($recommendations) > 5000) {
            $this->error('file', 'Batas impor adalah 500 laporan dan 5.000 rekomendasi per berkas.');
        }

        $issues = [];
        $add = function (string $sheet, int $row, string $column, string $message) use (&$issues): void {
            if ($column === 'Status per cutoff') {
                $column = 'Status per tanggal acuan data';
            }
            $issues[] = compact('sheet', 'row', 'column', 'message');
        };
        $reportMap = [];
        $reportRowNumbers = [];
        foreach ($reports as $row => $r) {
            $id = $r['ID laporan sumber'];
            if ($id === '') {
                $add('Laporan', $row, 'ID laporan sumber', 'Isi ID unik untuk menghubungkan temuan ke laporan.');

                continue;
            }
            if (isset($reportMap[$id])) {
                $add('Laporan', $row, 'ID laporan sumber', 'ID laporan sumber duplikat.');

                continue;
            }
            $reportRowNumbers[$id] = $row;
            $reportMap[$id] = $r + ['_row' => $row];
            foreach (['Sumber audit', 'Nomor laporan', 'Tanggal laporan', 'Tahun audit', 'Judul laporan'] as $field) {
                if ($r[$field] === '') {
                    $add('Laporan', $row, $field, 'Kolom ini wajib diisi.');
                }
            }
            if (! in_array($r['Sumber audit'], ['APIP', 'BPK', 'BPKP'], true)) {
                $add('Laporan', $row, 'Sumber audit', 'Gunakan APIP, BPK, atau BPKP.');
            }
            if (! $this->validDate($r['Tanggal laporan'])) {
                $add('Laporan', $row, 'Tanggal laporan', 'Gunakan tanggal Excel atau format YYYY-MM-DD.');
            }
            if (! preg_match('/^(19|20|21|22)\d{2}$/', $r['Tahun audit'])) {
                $add('Laporan', $row, 'Tahun audit', 'Masukkan tahun antara 1900 dan 2299.');
            }
            if (! in_array($r['Status laporan asal'], ['Terbuka', 'Ditutup'], true)) {
                $add('Laporan', $row, 'Status laporan asal', 'Gunakan Terbuka atau Ditutup.');
            }
            foreach (['Tautan LHP', 'Tautan penugasan'] as $field) {
                if ($r[$field] !== '' && ! $this->validUrl($r[$field])) {
                    $add('Laporan', $row, $field, 'Gunakan tautan lengkap yang diawali http:// atau https://.');
                }
            }
        }

        $sourceFindings = [];
        $sourceRecs = [];
        $reportStatus = [];
        $units = DB::table('organizational_units')->where('is_active', true)->get()->keyBy('code');
        $findingCount = [];
        foreach ($recommendations as $row => $r) {
            foreach (['ID laporan sumber', 'ID temuan asal', 'ID saran sumber', 'Kode unit diperiksa', 'Kode inspektorat', 'Judul temuan', 'Isi saran', 'Jenis saran', 'Status per cutoff'] as $field) {
                if ($r[$field] === '') {
                    $add('Temuan dan Saran', $row, $field, 'Kolom ini wajib diisi.');
                }
            }
            $reportId = $r['ID laporan sumber'];
            if (! isset($reportMap[$reportId])) {
                $add('Temuan dan Saran', $row, 'ID laporan sumber', 'ID ini tidak ditemukan pada sheet Laporan.');
            }
            $findingId = $r['ID temuan asal'];
            $recId = $r['ID saran sumber'];
            if ($findingId !== '') {
                $key = json_encode([$reportId, $findingId]);
                if (isset($sourceFindings[$key])) {
                    foreach (['Kode unit diperiksa', 'Kode inspektorat', 'Judul temuan', 'Uraian temuan'] as $field) {
                        if ($sourceFindings[$key]['source'][$field] !== $r[$field]) {
                            $add('Temuan dan Saran', $row, $field, 'Data temuan harus sama untuk ID temuan sumber yang sama.');
                        }
                    }
                    $sourceFindings[$key]['count']++;
                    if ($sourceFindings[$key]['count'] > 200) {
                        $add('Temuan dan Saran', $row, 'ID temuan asal', 'Maksimal 200 saran aktif per temuan.');
                    }
                } else {
                    $sourceFindings[$key] = ['source' => $r, 'count' => 1];
                }
            }
            if ($recId !== '') {
                $key = json_encode([$reportId, $findingId, $recId]);
                if (isset($sourceRecs[$key])) {
                    $add('Temuan dan Saran', $row, 'ID saran sumber', 'ID saran sumber berulang.');
                } $sourceRecs[$key] = $row;
            }
            if (! isset($units[$r['Kode unit diperiksa']]) || $units[$r['Kode unit diperiksa']]->organization_level !== 'eselon2') {
                $add('Temuan dan Saran', $row, 'Kode unit diperiksa', 'Kode unit tidak ditemukan atau bukan unit Eselon II aktif. Periksa kode di menu Unit Kerja.');
            }
            $inspectorate = $units[$r['Kode inspektorat']] ?? null;
            if (! $inspectorate || $inspectorate->organization_level !== 'eselon2' || $inspectorate->classification !== 'inspectorate') {
                $add('Temuan dan Saran', $row, 'Kode inspektorat', 'Kode inspektorat tidak ditemukan atau tidak aktif. Periksa kode di menu Unit Kerja.');
            }
            if (! in_array($r['Jenis saran'], ['Keuangan', 'Nonkeuangan', 'financial', 'nonfinancial'], true)) {
                $add('Temuan dan Saran', $row, 'Jenis saran', 'Gunakan Keuangan atau Nonkeuangan.');
            }
            $financial = in_array($r['Jenis saran'], ['Keuangan', 'financial'], true);
            if ($financial && ! $this->validAmount($r['Nilai acuan (Rp)'])) {
                $add('Temuan dan Saran', $row, 'Nilai acuan (Rp)', 'Isi nominal nonnegatif maksimal 22 digit dan 2 desimal.');
            }
            if (! $financial && $r['Nilai acuan (Rp)'] !== '') {
                $add('Temuan dan Saran', $row, 'Nilai acuan (Rp)', 'Kosongkan nominal untuk saran nonkeuangan.');
            }
            if ($r['Nilai tindak lanjut (Rp)'] !== '' && ! $this->validAmount($r['Nilai tindak lanjut (Rp)'])) {
                $add('Temuan dan Saran', $row, 'Nilai tindak lanjut (Rp)', 'Isi nominal nonnegatif maksimal 22 digit dan 2 desimal.');
            }
            if (! in_array($r['Status per cutoff'], ['SS', 'BSS', 'BTL'], true)) {
                $add('Temuan dan Saran', $row, 'Status per cutoff', 'Gunakan SS, BSS, atau BTL.');
            }
            if ($r['Tautan bukti'] !== '' && ! $this->validUrl($r['Tautan bukti'])) {
                $add('Temuan dan Saran', $row, 'Tautan bukti', 'Gunakan tautan lengkap yang diawali http:// atau https://.');
            }
            if ($reportId !== '') {
                $findingCount[$reportId] = ($findingCount[$reportId] ?? 0) + 1;
                $reportStatus[$reportId][] = $r['Status per cutoff'];
            }
        }
        $totals = [];
        foreach ($recommendations as $row => $r) {
            if (in_array($r['Jenis saran'], ['Keuangan', 'financial'], true) && $this->validAmount($r['Nilai acuan (Rp)'])) {
                $key = json_encode([$r['ID laporan sumber'], $r['ID temuan asal']]);
                $totals[$key] = bcadd($totals[$key] ?? '0.00', FindingWorkflow::amount($r['Nilai acuan (Rp)']), 2);
                if (bccomp($totals[$key], '9999999999999999999999.99', 2) > 0) {
                    $add('Temuan dan Saran', $row, 'Nilai acuan (Rp)', 'Total nilai acuan temuan melebihi 22 digit dan 2 desimal.');
                }
            }
        }
        foreach ($reportMap as $id => $report) {
            if (! ($findingCount[$id] ?? 0)) {
                $add('Laporan', $reportRowNumbers[$id], 'ID laporan sumber', 'Laporan ini belum memiliki temuan dan saran.');
            }
            $allSs = count($reportStatus[$id] ?? []) > 0 && ! array_diff($reportStatus[$id], ['SS']);
            $expected = $allSs ? 'Ditutup' : 'Terbuka';
            if ($report['Status laporan asal'] !== $expected) {
                $add('Laporan', $reportRowNumbers[$id], 'Status laporan asal', "Status tidak sesuai: seluruh saran SS berarti Ditutup; jika masih ada BSS/BTL berarti Terbuka (seharusnya {$expected}).");
            }
        }
        $digest = hash_file('sha256', $path);
        $existing = DB::table('historical_import_batches')->where('digest', $digest)->where('cutoff_date', $cutoff)->exists();
        if ($existing) {
            $add('File', 0, 'Berkas', 'Berkas yang sama dengan tanggal acuan data ini sudah pernah diimpor. Impor ulang akan membuat data ganda.');
        }
        $importedIdentities = DB::table('historical_import_recommendations')
            ->whereIn('source_report_id', array_keys($reportMap))
            ->get(['source_namespace', 'source_report_id', 'source_finding_id', 'source_recommendation_id'])
            ->mapWithKeys(fn ($r) => [json_encode([$r->source_namespace, $r->source_report_id, $r->source_finding_id, $r->source_recommendation_id]) => true]);
        foreach ($recommendations as $row => $r) {
            $sourceReport = $reportMap[$r['ID laporan sumber']] ?? null;
            $source = $sourceReport['Sumber audit'] ?? null;
            if ($source && $importedIdentities->has(json_encode([$source, $r['ID laporan sumber'], $r['ID temuan asal'], $r['ID saran sumber']], JSON_THROW_ON_ERROR))) {
                $add('Temuan dan Saran', $row, 'ID saran sumber', 'Identitas sumber ini sudah pernah diimpor. Periksa riwayat impor sebelum mengubah isi.');
            }
            foreach ([['Judul temuan', 512], ['Uraian temuan', 20000], ['Isi saran', 20000], ['Tautan bukti', 2048], ['Catatan', 20000]] as [$field, $limit]) {
                if (mb_strlen($r[$field]) > $limit) {
                    $add('Temuan dan Saran', $row, $field, "Maksimal {$limit} karakter.");
                }
            }
        }
        foreach ($reports as $row => $r) {
            foreach ([['Judul laporan', 512], ['Nomor laporan', 255], ['Penerbit', 255], ['Tautan LHP', 2048], ['Tautan penugasan', 2048], ['Catatan', 20000]] as [$field, $limit]) {
                if (mb_strlen($r[$field]) > $limit) {
                    $add('Laporan', $row, $field, "Maksimal {$limit} karakter.");
                }
            }
        }

        return ['digest' => $digest, 'cutoff_date' => $cutoff, 'reports' => array_values($reportMap), 'recommendations' => $recommendations, 'units' => $units->map(fn ($unit) => (int) $unit->id)->all(), 'issues' => $issues, 'summary' => ['reports' => count($reportMap), 'findings' => count($sourceFindings), 'recommendations' => count($recommendations), 'closed_reports' => count(array_filter($reportMap, fn ($r) => $r['Status laporan asal'] === 'Ditutup')), 'open_reports' => count(array_filter($reportMap, fn ($r) => $r['Status laporan asal'] === 'Terbuka'))], 'already_imported' => $existing];
    }

    /** @return array<string, list<list<string>>> */
    private function readSheets(string $path): array
    {
        $options = new Options;
        $reader = new Reader($options);
        try {
            $reader->open($path);
            $sheets = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(fn ($value) => $this->value($value), $row->toArray());
                }
                $sheets[$sheet->getName()] = $rows;
            }

            return $sheets;
        } catch (Throwable) {
            $this->error('file', 'File XLSX tidak dapat dibaca. Simpan ulang dengan Microsoft Excel atau LibreOffice.');
        } finally {
            $reader->close();
        }
    }

    /**
     * @param  list<list<string>>  $rows
     * @param  list<string>  $required
     * @return array<int, array<string, string>>
     */
    private function records(array $rows, array $required, string $sheet): array
    {
        $headerRow = null;
        $columns = [];
        foreach ($rows as $index => $row) {
            $normalized = array_map(fn ($value) => $this->normalize($value), $row);
            $normalized = array_map(fn ($name) => $name === $this->normalize('Status per tanggal acuan data')
                ? $this->normalize('Status per cutoff') : $name, $normalized);
            $found = [];
            foreach ($normalized as $i => $name) {
                if ($name !== '') {
                    $found[$name] = $i;
                }
            }
            if (count(array_intersect(array_map(fn ($h) => $this->normalize($h), $required), array_keys($found))) >= count($required) - 1) {
                $headerRow = $index;
                $columns = $found;
                break;
            }
        }
        if ($headerRow === null) {
            $this->error('file', "Header kolom pada sheet '{$sheet}' tidak sesuai template.");
        }
        $missing = array_values(array_filter($required, fn ($header) => ! isset($columns[$this->normalize($header)]) && ! isset($columns[$this->normalize($header.' *')])));
        if ($missing) {
            $this->error('file', "Sheet '{$sheet}' kehilangan kolom: ".implode(', ', $missing).'.');
        }
        $out = [];
        foreach (array_slice($rows, $headerRow + 1, null, true) as $index => $row) {
            $record = [];
            foreach ($required as $header) {
                $column = $columns[$this->normalize($header)] ?? $columns[$this->normalize($header.' *')] ?? null;
                $record[$header] = $this->value($column === null ? null : ($row[$column] ?? null));
            }
            if (implode('', $record) !== '') {
                $out[$index + 1] = $record;
            }
        }

        return $out;
    }

    private function value(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(preg_replace('/[^\pL\pN]/u', '', trim($value)));
    }

    private function validDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
    }

    private function validAmount(string $value): bool
    {
        return preg_match('/^\d{1,22}(?:\.\d{1,2})?$/D', $value) === 1;
    }

    private function validUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true);
    }

    private function error(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }

    private function checkArchive(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->error('file', 'File XLSX tidak dapat dibaca.');
        }
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'] ?? 0;
                if ($size > 40 * 1024 * 1024) {
                    $this->error('file', 'Isi workbook terlalu besar. Batasnya 40 MiB.');
                }
            }
        } finally {
            $zip->close();
        }
    }
}
