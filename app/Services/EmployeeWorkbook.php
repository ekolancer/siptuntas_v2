<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;
use ZipArchive;

class EmployeeWorkbook
{
    /** @return array{rows: array<string, array{employee_number: string, name: string, position: ?string, grade: ?string}>, invalid: list<int>, duplicate: list<int>} */
    public function read(string $path): array
    {
        $this->checkArchive($path);
        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        try {
            $reader->open($path);
            $sheet = $reader->getSheetIterator();
            $sheet->rewind();
            if (! $sheet->valid()) {
                throw ValidationException::withMessages(['file' => 'Workbook tidak memiliki lembar data.']);
            }

            $columns = [];
            $rows = $invalid = $duplicate = $seen = [];
            foreach ($sheet->current()->getRowIterator() as $line => $row) {
                if ($line > 5001) {
                    throw ValidationException::withMessages(['file' => 'Maksimal 5.000 baris pegawai per impor.']);
                }

                $values = $row->toArray();
                if ($line === 1) {
                    $columns = $this->columns($values);

                    continue;
                }

                if ($values === [] || ! array_filter($values, fn ($value) => $value !== null && $value !== '')) {
                    continue;
                }

                $nip = $values[$columns['employee_number']] ?? null;
                $nip = is_string($nip) ? trim($nip) : null;
                $name = $this->text($values[$columns['name']] ?? null);
                $position = $this->text(isset($columns['position']) ? ($values[$columns['position']] ?? null) : null);
                $grade = $this->text(isset($columns['grade']) ? ($values[$columns['grade']] ?? null) : null);
                if ($nip === null || ! preg_match('/^[0-9]{1,18}$/D', $nip) || $name === null
                    || mb_strlen($name) > 255 || mb_strlen($position ?? '') > 255 || mb_strlen($grade ?? '') > 100) {
                    $invalid[] = $line;

                    continue;
                }

                $key = 'nip:'.$nip;
                if (isset($seen[$key])) {
                    if (isset($rows[$key])) {
                        $duplicate[] = $seen[$key];
                        unset($rows[$key]);
                    }
                    $duplicate[] = $line;

                    continue;
                }

                $seen[$key] = $line;
                $rows[$key] = ['employee_number' => $nip, 'name' => $name, 'position' => $position, 'grade' => $grade];
            }

            return compact('rows', 'invalid', 'duplicate');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'File XLSX tidak dapat dibaca.']);
        } finally {
            $reader->close();
        }
    }

    /** @param array<mixed> $values
     * @return array<string, int>
     */
    private function columns(array $values): array
    {
        $columns = [];
        foreach ($values as $index => $value) {
            if (! is_string($value)) {
                continue;
            }
            $field = match (preg_replace('/[^a-z]/', '', strtolower($value))) {
                'nip' => 'employee_number',
                'nama', 'namalengkap', 'namapegawai' => 'name',
                'jabatan', 'namajabatan' => 'position',
                'pangkatgolongan', 'golongan', 'pangkat' => 'grade',
                default => null,
            };
            if ($field !== null) {
                $columns[$field] ??= $index;
            }
        }
        if (! isset($columns['employee_number'], $columns['name'])) {
            throw ValidationException::withMessages(['file' => 'Baris pertama harus memuat kolom NIP dan Nama Lengkap.']);
        }

        return $columns;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function checkArchive(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['file' => 'File XLSX tidak dapat dibaca.']);
        }

        try {
            $size = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $size += $zip->statIndex($index)['size'] ?? 0;
                if ($size > 30 * 1024 * 1024) {
                    throw ValidationException::withMessages(['file' => 'Isi workbook terlalu besar.']);
                }
            }
        } finally {
            $zip->close();
        }
    }
}
