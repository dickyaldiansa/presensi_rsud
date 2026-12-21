<?php

namespace App\Console\Commands;

use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\PayrollProfile;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ImportEmployeesFromXlsx extends Command
{
    protected $signature = 'employees:import-xlsx {path : Lokasi berkas XLSX} {--dry-run : Validasi tanpa mengubah database}';

    protected $description = 'Impor akun pegawai dari XLSX dengan NIK sebagai ID pegawai dan kata sandi awal';

    public function handle(): int
    {
        $path = (string) $this->argument('path');
        if (! is_file($path)) {
            $this->components->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        try {
            $rows = $this->readFirstWorksheet($path);
            $employees = $this->normalizeRows($rows);
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $duplicateIds = collect($employees)->pluck('employee_id')->duplicates()->unique()->values();
        if ($duplicateIds->isNotEmpty()) {
            $this->components->error('NIK duplikat: '.$duplicateIds->implode(', '));

            return self::FAILURE;
        }

        $this->components->info('Data valid: '.count($employees).' pegawai.');
        if ($this->option('dry-run')) {
            $this->components->info('Dry run selesai; database tidak diubah.');

            return self::SUCCESS;
        }

        $office = Office::where('is_active', true)->orderBy('id')->first();
        if (! $office) {
            $this->components->error('Tidak ada kantor aktif untuk pegawai impor.');

            return self::FAILURE;
        }

        $categories = EmployeeCategory::all()->keyBy('name');
        foreach (['Dokter', 'Perawat', 'Bidan', 'Tenaga Kesehatan Lain', 'Non Medis'] as $name) {
            if (! $categories->has($name)) {
                $this->components->error("Kategori pegawai tidak ditemukan: {$name}");

                return self::FAILURE;
            }
        }

        $shifts = Shift::orderBy('id')->get()->groupBy('employee_category_id');
        $created = 0;
        $updated = 0;
        $generatedEmails = 0;

        DB::transaction(function () use ($employees, $office, $categories, $shifts, &$created, &$updated, &$generatedEmails): void {
            foreach ($employees as $employee) {
                $categoryName = $this->categoryFor($employee);
                $category = $categories->get($categoryName);
                $shift = $shifts->get($category->id)?->first();
                if (! $shift) {
                    throw new RuntimeException("Shift tidak tersedia untuk kategori {$categoryName}.");
                }

                $existing = User::withoutGlobalScopes()->where('employee_id', $employee['employee_id'])->first();
                $email = $this->availableEmail($employee['email'], $employee['employee_id'], $existing?->id);
                if ($email !== strtolower($employee['email'])) {
                    $generatedEmails++;
                }

                $user = $existing ?? new User;
                $user->fill([
                    'name' => $employee['name'],
                    'email' => $email,
                    'employee_id' => $employee['employee_id'],
                    'department' => $employee['department'],
                    'position' => $employee['position'],
                    'employee_category_id' => $category->id,
                    'office_id' => $office->id,
                    'shift_id' => $shift->id,
                    'is_admin' => false,
                    'account_status' => 'active',
                    'password' => Hash::make($employee['employee_id']),
                    'email_verified_at' => now(),
                ]);
                $user->save();

                PayrollProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    ['base_salary' => $employee['base_salary'], 'is_active' => true],
                );

                $existing ? $updated++ : $created++;
            }
        });

        $this->components->info("Impor selesai: {$created} dibuat, {$updated} diperbarui.");
        $this->components->info("Email internal dibuat untuk {$generatedEmails} pegawai.");
        $this->components->warn('ID pegawai dan kata sandi awal setiap akun adalah NIK masing-masing.');

        return self::SUCCESS;
    }

    /** @return array<int, array<string, string>> */
    private function normalizeRows(array $rows): array
    {
        if (count($rows) < 2) {
            throw new RuntimeException('Worksheet tidak berisi data pegawai.');
        }

        $headers = [];
        foreach ($rows[0] as $column => $value) {
            $headers[$this->normalizeHeader($value)] = $column;
        }

        foreach (['nama', 'nik_nomorktp', 'jabatanstatistik', 'bagian_unit', 'medis_nakes_non', 'nilai_upah_gaji'] as $required) {
            if (! isset($headers[$required])) {
                throw new RuntimeException("Kolom wajib tidak ditemukan: {$required}");
            }
        }

        $employees = [];
        foreach (array_slice($rows, 1) as $index => $row) {
            $name = trim($row[$headers['nama']] ?? '');
            $employeeId = ltrim(trim($row[$headers['nik_nomorktp']] ?? ''), "'");
            if ($name === '' && $employeeId === '') {
                continue;
            }
            if ($name === '' || $employeeId === '') {
                throw new RuntimeException('Nama/NIK kosong pada baris '.($index + 2).'.');
            }

            $employees[] = [
                'name' => $name,
                'employee_id' => $employeeId,
                'email' => trim($row[$headers['email'] ?? ''] ?? ''),
                'department' => trim($row[$headers['bagian_unit']] ?? '') ?: 'Belum ditentukan',
                'position' => trim($row[$headers['tugas_baru'] ?? ''] ?? '') ?: trim($row[$headers['jabatanstatistik']] ?? '') ?: 'Pegawai',
                'workforce_group' => trim($row[$headers['medis_nakes_non']] ?? ''),
                'base_salary' => max(0, (int) preg_replace('/\D/', '', $row[$headers['nilai_upah_gaji']] ?? '0')),
            ];
        }

        return $employees;
    }

    private function categoryFor(array $employee): string
    {
        $description = Str::lower($employee['position'].' '.$employee['name']);
        if (Str::contains($description, 'perawat')) {
            return 'Perawat';
        }
        if (Str::contains($description, 'bidan')) {
            return 'Bidan';
        }
        if (Str::lower($employee['workforce_group']) === 'medis') {
            return 'Dokter';
        }
        if (Str::contains(Str::lower($employee['workforce_group']), 'non')) {
            return 'Non Medis';
        }

        return 'Tenaga Kesehatan Lain';
    }

    private function availableEmail(string $sourceEmail, string $employeeId, ?int $currentUserId): string
    {
        $email = strtolower(trim($sourceEmail));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)
            && ! User::withoutGlobalScopes()->where('email', $email)->when($currentUserId, fn ($query) => $query->whereKeyNot($currentUserId))->exists()) {
            return $email;
        }

        $local = preg_replace('/[^a-z0-9._-]/i', '', $employeeId) ?: Str::random(16);
        $candidate = strtolower($local).'@pegawai.rsud.local';
        $suffix = 1;
        while (User::withoutGlobalScopes()->where('email', $candidate)->when($currentUserId, fn ($query) => $query->whereKeyNot($currentUserId))->exists()) {
            $candidate = strtolower($local).'-'.$suffix.'@pegawai.rsud.local';
            $suffix++;
        }

        return $candidate;
    }

    private function normalizeHeader(string $header): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', Str::lower($header)), '_');
    }

    /** @return array<int, array<string, string>> */
    private function readFirstWorksheet(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas XLSX tidak dapat dibuka.');
        }

        try {
            $sharedStrings = $this->sharedStrings($zip);
            $workbook = $this->xml($zip, 'xl/workbook.xml');
            $relationships = $this->xml($zip, 'xl/_rels/workbook.xml.rels');
            $targets = [];
            foreach ($relationships->Relationship as $relationship) {
                $targets[(string) $relationship['Id']] = 'xl/'.ltrim((string) $relationship['Target'], '/');
            }

            $sheet = $workbook->sheets->sheet[0] ?? null;
            if (! $sheet) {
                throw new RuntimeException('Worksheet tidak ditemukan.');
            }
            $relationAttributes = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $sheetPath = $targets[(string) $relationAttributes['id']] ?? null;
            if (! $sheetPath) {
                throw new RuntimeException('Relasi worksheet tidak valid.');
            }

            $sheetXml = $this->xml($zip, $sheetPath);
            $rows = [];
            foreach ($sheetXml->sheetData->row as $row) {
                $values = [];
                foreach ($row->c as $cell) {
                    $column = preg_replace('/\d+/', '', (string) $cell['r']);
                    $type = (string) $cell['t'];
                    if ($type === 'inlineStr') {
                        $parts = $cell->xpath('.//*[local-name()="t"]');
                        $value = implode('', array_map(static fn ($part) => (string) $part, $parts));
                    } else {
                        $value = (string) $cell->v;
                        if ($type === 's') {
                            $value = $sharedStrings[(int) $value] ?? '';
                        }
                    }
                    $values[$column] = $value;
                }
                $rows[] = $values;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /** @return array<int, string> */
    private function sharedStrings(ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $strings = [];
        foreach ($this->xml($zip, 'xl/sharedStrings.xml')->si as $item) {
            $parts = $item->xpath('.//*[local-name()="t"]');
            $strings[] = implode('', array_map(static fn ($part) => (string) $part, $parts));
        }

        return $strings;
    }

    private function xml(ZipArchive $zip, string $name): SimpleXMLElement
    {
        $content = $zip->getFromName($name);
        if ($content === false) {
            throw new RuntimeException("Bagian XLSX tidak ditemukan: {$name}");
        }
        $xml = simplexml_load_string($content);
        if ($xml === false) {
            throw new RuntimeException("XML XLSX tidak valid: {$name}");
        }

        return $xml;
    }
}
