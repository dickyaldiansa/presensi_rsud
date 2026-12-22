<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\Pegawai;
use App\Models\User;
use App\Services\LocalDatabaseBackup;
use App\Services\OfficialEmployeeSpreadsheet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ImportEmployeesFromXlsx extends Command
{
    protected $signature = 'employees:import-xlsx {path : Berkas resmi XLSX} {--dry-run : Periksa tanpa menulis} {--replace : Ganti semua pegawai lama setelah pencadangan}';

    protected $description = 'Impor sumber resmi pegawai lokal, username KTP dan password awal presensi';

    public function handle(OfficialEmployeeSpreadsheet $reader, LocalDatabaseBackup $backup): int
    {
        try {
            $employees = $reader->read((string) $this->argument('path'));
            $valid = collect($employees)->where('ktp_valid', true)->count();
            $this->info(count($employees).' pegawai; '.$valid.' KTP berformat valid; '.(count($employees) - $valid).' perlu koreksi data; NIK yang terisi tetap dapat digunakan untuk login.');
            foreach (collect($employees)->where('ktp_valid', false) as $employee) {
                $this->warn('Periksa baris '.$employee['data_sumber']['baris'].': '.$employee['nama'].' (panjang KTP '.strlen($employee['no_ktp'] ?? '').').');
            }
            $office = Office::where('is_active', true)->orderBy('id')->first();
            if (! $office) {
                throw new RuntimeException('Lokasi kerja aktif belum tersedia.');
            }
            $ids = collect($employees)->pluck('no_ktp')->filter();
            if (User::where('is_admin', true)->whereIn('employee_id', $ids)->exists()) {
                throw new RuntimeException('Identitas bertabrakan dengan administrator.');
            }
            if ($this->option('dry-run')) {
                return self::SUCCESS;
            }
            if (! $this->option('replace') && (Pegawai::exists() || User::where('is_admin', false)->exists())) {
                throw new RuntimeException('Data pegawai sudah ada. Gunakan --replace hanya untuk penggantian resmi.');
            }
            $sourcePath = 'imports/'.hash_file('sha256', (string) $this->argument('path')).'.xlsx';
            if (! Storage::disk('local')->put($sourcePath, file_get_contents((string) $this->argument('path')))) {
                throw new RuntimeException('Arsip sumber gagal disimpan.');
            }
            DB::transaction(function () use ($employees, $office, $reader, $backup) {
                $old = User::where('is_admin', false)->lockForUpdate()->get();
                if (DB::table('payroll_items')->whereIn('user_id', $old->modelKeys())->exists()) {
                    throw new RuntimeException('Ada slip gaji lama. Penggantian dibatalkan agar data penggajian tidak hilang.');
                }
                $backupPath = $backup->create();
                $this->info('Cadangan terverifikasi: '.$backupPath);
                DB::table('sessions')->whereIn('user_id', $old->modelKeys())->delete();
                DB::table('password_reset_tokens')->whereIn('email', $old->pluck('email'))->delete();
                User::whereIn('id', $old->modelKeys())->delete();
                Pegawai::query()->delete();
                foreach ($employees as $employee) {
                    $mapping = DB::table('jabatan_kelompok')->where('jabatan', $employee['jabatan'])->first();
                    if (! $mapping) {
                        $category = EmployeeCategory::firstOrCreate(['name' => $reader->category($employee['jabatan'])]);
                        DB::table('jabatan_kelompok')->insert(['jabatan' => $employee['jabatan'], 'employee_category_id' => $category->id, 'created_at' => now(), 'updated_at' => now()]);
                        $categoryId = $category->id;
                    } else {
                        $categoryId = $mapping->employee_category_id;
                    }
                    $pegawai = Pegawai::create($employee + ['employee_category_id' => $categoryId]);
                    $user = User::create([
                        'pegawai_id' => $pegawai->id, 'name' => $pegawai->nama,
                        'employee_id' => $pegawai->no_ktp,
                        'email' => 'pegawai-'.$pegawai->id.'@presensi.rsud.local',
                        'department' => $pegawai->keterangan ?: 'Belum ditentukan',
                        'position' => $pegawai->jabatan, 'employee_category_id' => $categoryId,
                        'office_id' => $office->id, 'shift_id' => null,
                        'password' => Hash::make('presensi'), 'uses_default_password' => true,
                        'account_status' => filled($pegawai->no_ktp) ? 'active' : 'needs_correction',
                        'is_admin' => false,
                    ]);
                    DB::table('payroll_profiles')->insert(['user_id' => $user->id, 'base_salary' => $pegawai->gaji, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                }
                AuditLog::record('employees.official_import', null, 'Sumber resmi pegawai diganti dari Excel.', ['total' => count($employees), 'backup' => basename($backupPath)]);
            });
            $this->info('Impor selesai. Administrator dan pengaturan dipertahankan. Password awal: presensi.');

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
