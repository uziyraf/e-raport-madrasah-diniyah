<?php

namespace App\Actions;

use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImportStudentAction
{
    public const HEADERS = [
        'NIS',
        'Nama',
        'Nama Arab',
        'Jenis Kelamin',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Alamat',
        'Nama Ayah',
        'Nama Ibu',
        'Nama Wali',
        'No HP Wali',
        'Status',
    ];

    private const FIELD_ORDER = [
        'nis',
        'name',
        'arabic_name',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'father_name',
        'mother_name',
        'guardian_name',
        'guardian_phone',
        'status',
    ];

    public function templateExampleRows(): array
    {
        return [
            ['001', 'Ahmad Zainuddin', 'أحمد زين الدين', 'L', 'Kediri', '12/05/2012', 'Jl. Contoh No. 1', 'Abdullah', 'Siti Aminah', 'Abdullah', '081234567890', 'Aktif'],
            ['002', 'Siti Aisyah', 'سيتي عائشة', 'P', 'Malang', '03/08/2013', 'Jl. Contoh No. 2', 'Hasan', 'Fatimah', 'Hasan', '081298765432', 'Aktif'],
        ];
    }

    public function parse(UploadedFile $file): Collection
    {
        return $this->parsePath($file->getRealPath());
    }

    public function parsePath(string $path): Collection
    {
        $handle = fopen($path, 'r');

        if (!$handle) {
            return collect();
        }

        $delimiter = $this->detectDelimiter($handle);
        $items = collect();
        $headerMap = null;
        $lineNum = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNum++;

            if ($lineNum === 1) {
                $row[0] = $this->stripBom((string) ($row[0] ?? ''));
                $headerMap = $this->mapHeaders($row);
                continue;
            }

            if ($this->isEmptyRow($row)) {
                continue;
            }

            $items->push($this->validateRow($this->extractRow($row, $headerMap), $lineNum));
        }

        fclose($handle);

        return $this->markDuplicates($items);
    }

    public function execute(Collection $items): array
    {
        $importable = $items->filter(fn($item) => $item->can_import === true);
        $inserted = 0;
        $warnings = [];

        DB::transaction(function () use ($importable, &$inserted) {
            $nisList = $importable->pluck('data.nis')->filter()->unique()->values()->all();
            $existing = Student::whereIn('nis', $nisList)->pluck('nis')->all();
            $existingSet = array_flip($existing);

            foreach ($importable as $item) {
                $nis = $item->data['nis'];

                if (isset($existingSet[$nis])) {
                    continue;
                }

                Student::create($item->data);
                $existingSet[$nis] = true;
                $inserted++;
            }
        });

        foreach ($items as $item) {
            if (!$item->can_import) {
                $label = $item->data['name'] ?: ($item->data['nis'] ?: 'Baris ' . $item->line);
                $warnings[] = "Baris {$item->line} - {$label}: {$item->message}";
            }
        }

        return [
            'inserted' => $inserted,
            'skipped' => $items->count() - $inserted,
            'warnings' => $warnings,
        ];
    }

    private function detectDelimiter($handle): string
    {
        $line = fgets($handle);
        rewind($handle);

        if ($line === false) {
            return ',';
        }

        $counts = [
            ';' => substr_count($line, ';'),
            ',' => substr_count($line, ','),
            "\t" => substr_count($line, "\t"),
        ];

        arsort($counts);
        $delimiter = array_key_first($counts);

        return $counts[$delimiter] > 0 ? $delimiter : ',';
    }

    private function mapHeaders(array $row): array
    {
        $aliases = [
            'nis' => ['nis'],
            'name' => ['nama', 'nama santri', 'nama lengkap', 'name'],
            'arabic_name' => ['nama arab', 'arabic_name'],
            'gender' => ['jenis kelamin', 'jk', 'gender'],
            'birth_place' => ['tempat lahir', 'birth_place'],
            'birth_date' => ['tanggal lahir', 'tgl lahir', 'birth_date'],
            'address' => ['alamat', 'address'],
            'father_name' => ['nama ayah', 'ayah', 'father_name'],
            'mother_name' => ['nama ibu', 'ibu', 'mother_name'],
            'guardian_name' => ['nama wali', 'wali', 'guardian_name'],
            'guardian_phone' => ['no hp wali', 'no. hp wali', 'hp wali', 'telepon wali', 'guardian_phone'],
            'status' => ['status', 'status santri'],
        ];

        $map = [];

        foreach ($row as $index => $value) {
            $key = strtolower(trim($this->stripBom((string) $value)));

            foreach ($aliases as $field => $names) {
                if (in_array($key, $names, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        if (empty($map)) {
            foreach (self::FIELD_ORDER as $index => $field) {
                $map[$field] = $index;
            }
        }

        return $map;
    }

    private function extractRow(array $row, array $map): array
    {
        $get = fn(string $field) => isset($map[$field]) ? trim((string) ($row[$map[$field]] ?? '')) : '';

        return [
            'nis' => $get('nis'),
            'name' => $get('name'),
            'arabic_name' => $get('arabic_name'),
            'gender_raw' => $get('gender'),
            'birth_place' => $get('birth_place'),
            'birth_date_raw' => $get('birth_date'),
            'address' => $get('address'),
            'father_name' => $get('father_name'),
            'mother_name' => $get('mother_name'),
            'guardian_name' => $get('guardian_name'),
            'guardian_phone' => $get('guardian_phone'),
            'status_raw' => $get('status'),
        ];
    }

    private function validateRow(array $raw, int $line): object
    {
        $notes = [];

        $gender = $this->normalizeGender($raw['gender_raw']);
        if ($raw['gender_raw'] !== '' && $gender === null) {
            $notes[] = 'Jenis kelamin tidak dikenali, dikosongkan.';
        }

        $birthDate = $this->normalizeDate($raw['birth_date_raw']);
        if ($raw['birth_date_raw'] !== '' && $birthDate === null) {
            $notes[] = 'Tanggal lahir tidak valid, dikosongkan.';
        }

        $status = $this->normalizeStatus($raw['status_raw']);
        if ($raw['status_raw'] !== '' && $status === null) {
            $notes[] = 'Status tidak dikenali, default Aktif.';
            $status = 'active';
        }
        if ($status === null) {
            $status = 'active';
        }

        $data = [
            'nis' => $raw['nis'],
            'name' => $raw['name'],
            'arabic_name' => $raw['arabic_name'] ?: null,
            'gender' => $gender,
            'birth_place' => $raw['birth_place'] ?: null,
            'birth_date' => $birthDate,
            'address' => $raw['address'] ?: null,
            'father_name' => $raw['father_name'] ?: null,
            'mother_name' => $raw['mother_name'] ?: null,
            'guardian_name' => $raw['guardian_name'] ?: null,
            'guardian_phone' => $raw['guardian_phone'] ?: null,
            'status' => $status,
        ];

        $validator = Validator::make($data, $this->rules());

        if ($validator->fails()) {
            return $this->makeItem($line, $raw, $data, 'error', $validator->errors()->first(), false);
        }

        if (!empty($notes)) {
            return $this->makeItem($line, $raw, $data, 'warning', implode(' ', $notes), true);
        }

        return $this->makeItem($line, $raw, $data, 'valid', 'Siap diimpor.', true);
    }

    private function markDuplicates(Collection $items): Collection
    {
        $seen = [];

        $nisList = $items
            ->filter(fn($item) => $item->data['nis'] !== '')
            ->pluck('data.nis')
            ->unique()
            ->values()
            ->all();

        $existingSet = array_flip(
            $nisList === [] ? [] : Student::whereIn('nis', $nisList)->pluck('nis')->all()
        );

        return $items->map(function ($item) use (&$seen, $existingSet) {
            if (!$item->can_import || $item->data['nis'] === '') {
                return $item;
            }

            $nis = $item->data['nis'];

            if (isset($seen[$nis])) {
                $item->validation_status = 'warning';
                $item->message = 'NIS duplikat di dalam file (dilewati).';
                $item->can_import = false;
                return $item;
            }

            $seen[$nis] = true;

            if (isset($existingSet[$nis])) {
                $item->validation_status = 'warning';
                $item->message = 'NIS sudah terdaftar (dilewati).';
                $item->can_import = false;
            }

            return $item;
        });
    }

    private function rules(): array
    {
        return [
            'nis' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:255'],
            'arabic_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'in:male,female'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ];
    }

    private function normalizeGender(string $value): ?string
    {
        $value = strtolower(trim($value));

        if ($value === '') {
            return null;
        }

        if (in_array($value, ['l', 'lk', 'laki-laki', 'laki laki', 'male', 'm', 'pria'], true)) {
            return 'male';
        }

        if (in_array($value, ['p', 'pr', 'perempuan', 'female', 'f', 'wanita'], true)) {
            return 'female';
        }

        return null;
    }

    private function normalizeDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'd.m.Y'] as $format) {
            $date = \DateTime::createFromFormat('!' . $format, $value);

            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    private function normalizeStatus(string $value): ?string
    {
        $value = strtolower(trim($value));

        if ($value === '') {
            return 'active';
        }

        if (in_array($value, ['aktif', 'active', 'a'], true)) {
            return 'active';
        }

        if (in_array($value, ['nonaktif', 'non-aktif', 'tidak aktif', 'inactive'], true)) {
            return 'inactive';
        }

        return null;
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function stripBom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value);
    }

    private function makeItem(int $line, array $raw, array $data, string $status, string $message, bool $canImport): object
    {
        return (object) [
            'line' => $line,
            'nis' => $data['nis'] ?: ($raw['nis'] ?? ''),
            'name' => $data['name'] ?: ($raw['name'] ?? ''),
            'data' => $data,
            'validation_status' => $status,
            'message' => $message,
            'can_import' => $canImport,
        ];
    }
}
