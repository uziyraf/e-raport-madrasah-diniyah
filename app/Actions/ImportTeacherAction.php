<?php

namespace App\Actions;

use App\Models\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImportTeacherAction
{
    public const HEADERS = [
        'Kode Guru',
        'Nama',
        'Nama Arab',
        'Jenis Kelamin',
        'Tempat Lahir',
        'Tanggal Lahir',
        'No HP',
        'Email',
        'Alamat',
        'Status',
    ];

    private const FIELD_ORDER = [
        'teacher_code',
        'name',
        'arabic_name',
        'gender',
        'birth_place',
        'birth_date',
        'phone',
        'email',
        'address',
        'status',
    ];

    public function templateExampleRows(): array
    {
        return [
            ['G001', 'Ustadz Ahmad Fauzi', 'أحمد فوزي', 'L', 'Kediri', '10/04/1990', '081234567890', 'ahmad@example.com', 'Jl. Contoh No. 1', 'Aktif'],
            ['G002', 'Ustadzah Siti Aminah', 'سيتي أمينة', 'P', 'Malang', '21/09/1992', '081298765432', 'siti@example.com', 'Jl. Contoh No. 2', 'Aktif'],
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

        DB::transaction(function () use ($importable, &$inserted) {
            $codes = $importable->pluck('data.teacher_code')->filter()->unique()->values()->all();
            $existing = $codes === [] ? [] : Teacher::whereIn('teacher_code', $codes)->pluck('teacher_code')->all();
            $existingSet = array_flip($existing);

            foreach ($importable as $item) {
                $code = $item->data['teacher_code'];

                if ($code !== null && $code !== '' && isset($existingSet[$code])) {
                    continue;
                }

                Teacher::create($item->data);

                if ($code !== null && $code !== '') {
                    $existingSet[$code] = true;
                }

                $inserted++;
            }
        });

        $warnings = [];

        foreach ($items as $item) {
            if (!$item->can_import) {
                $label = $item->data['name'] ?: ($item->data['teacher_code'] ?: 'Baris ' . $item->line);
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
            'teacher_code' => ['kode guru', 'kode', 'teacher_code'],
            'name' => ['nama', 'nama guru', 'nama lengkap', 'name'],
            'arabic_name' => ['nama arab', 'arabic_name'],
            'gender' => ['jenis kelamin', 'jk', 'gender'],
            'birth_place' => ['tempat lahir', 'birth_place'],
            'birth_date' => ['tanggal lahir', 'tgl lahir', 'birth_date'],
            'phone' => ['no hp', 'no. hp', 'hp', 'telepon', 'phone'],
            'email' => ['email', 'e-mail'],
            'address' => ['alamat', 'address'],
            'status' => ['status', 'status guru'],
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
            'teacher_code' => $get('teacher_code'),
            'name' => $get('name'),
            'arabic_name' => $get('arabic_name'),
            'gender_raw' => $get('gender'),
            'birth_place' => $get('birth_place'),
            'birth_date_raw' => $get('birth_date'),
            'phone' => $get('phone'),
            'email' => $get('email'),
            'address' => $get('address'),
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
            'teacher_code' => $raw['teacher_code'] ?: null,
            'name' => $raw['name'],
            'arabic_name' => $raw['arabic_name'] ?: null,
            'gender' => $gender,
            'birth_place' => $raw['birth_place'] ?: null,
            'birth_date' => $birthDate,
            'phone' => $raw['phone'] ?: null,
            'email' => $raw['email'] ?: null,
            'address' => $raw['address'] ?: null,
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

        $codes = $items
            ->filter(fn($item) => $item->can_import && !empty($item->data['teacher_code']))
            ->pluck('data.teacher_code')
            ->unique()
            ->values()
            ->all();

        $existing = $codes === [] ? [] : Teacher::whereIn('teacher_code', $codes)->pluck('teacher_code')->all();
        $existingSet = array_flip($existing);

        return $items->map(function ($item) use (&$seen, $existingSet) {
            if (!$item->can_import || empty($item->data['teacher_code'])) {
                return $item;
            }

            $code = $item->data['teacher_code'];

            if (isset($seen[$code])) {
                $item->validation_status = 'warning';
                $item->message = 'Kode guru duplikat di dalam file (dilewati).';
                $item->can_import = false;
                return $item;
            }

            $seen[$code] = true;

            if (isset($existingSet[$code])) {
                $item->validation_status = 'warning';
                $item->message = 'Kode guru sudah terdaftar (dilewati).';
                $item->can_import = false;
            }

            return $item;
        });
    }

    private function rules(): array
    {
        return [
            'teacher_code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'arabic_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'in:male,female'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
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
            'teacher_code' => $data['teacher_code'] ?: ($raw['teacher_code'] ?? ''),
            'name' => $data['name'] ?: ($raw['name'] ?? ''),
            'data' => $data,
            'validation_status' => $status,
            'message' => $message,
            'can_import' => $canImport,
        ];
    }
}
