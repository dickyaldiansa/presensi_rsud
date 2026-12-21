<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportLegacyAttendance extends Command
{
    protected $signature = 'attendance:import-legacy {--password=password : Kata sandi awal pegawai impor}';

    protected $description = 'Impor pegawai, shift, dan rekap presensi dari database SIK tanpa mengubah sumber';

    public function handle(): int
    {
        DB::connection('legacy')->getPdo();
        $setting = DB::connection('legacy')->table('setting')->first();
        $late = DB::connection('legacy')->table('set_keterlambatan')->first();

        $office = Office::updateOrCreate(['id' => 1], [
            'name' => $setting->nama_instansi ?: 'Nama Instansi',
            'address' => implode(', ', array_filter([$setting->alamat_instansi, $setting->kabupaten, $setting->propinsi])),
            // Titik lokasi bawaan dari data aplikasi lama.
            'latitude' => 1.0502670,
            'longitude' => 103.9664500,
            'radius_meters' => 250,
            'is_active' => true,
        ]);

        $employeeCategory = EmployeeCategory::firstOrCreate(['name' => 'Pegawai']);

        $legacyShifts = DB::connection('legacy')->table('jam_jaga')->get();
        $canonicalShifts = [
            'Pagi' => Shift::updateOrCreate(['employee_category_id' => $employeeCategory->id, 'name' => 'Pagi'], ['start_time' => '07:00', 'end_time' => '14:00', 'late_tolerance_minutes' => $late->toleransi ?? 5]),
            'Siang' => Shift::updateOrCreate(['employee_category_id' => $employeeCategory->id, 'name' => 'Siang'], ['start_time' => '14:00', 'end_time' => '21:00', 'late_tolerance_minutes' => $late->toleransi ?? 5]),
            'Malam' => Shift::updateOrCreate(['employee_category_id' => $employeeCategory->id, 'name' => 'Malam'], ['start_time' => '21:00', 'end_time' => '07:00', 'late_tolerance_minutes' => $late->toleransi ?? 5]),
        ];
        $shiftMap = [];
        foreach ($legacyShifts as $row) {
            $name = strtolower($row->shift);
            $category = str_starts_with($name, 'malam') ? 'Malam' : (str_starts_with($name, 'siang') ? 'Siang' : 'Pagi');
            $shiftMap[$row->dep_id.'|'.$row->shift] = $canonicalShifts[$category];
        }
        $fallbackShift = $canonicalShifts['Pagi'];

        $employees = DB::connection('legacy')->table('pegawai as p')
            ->leftJoin('departemen as d', 'd.dep_id', '=', 'p.departemen')
            ->where('p.stts_aktif', 'AKTIF')
            ->where('p.nama', '<>', '-')
            ->select('p.id', 'p.nik', 'p.nama', 'p.jbtn', 'p.departemen', 'p.photo', 'd.nama as nama_departemen')
            ->get();

        $usersByLegacyId = [];
        foreach ($employees as $employee) {
            $employeeId = trim($employee->nik) ?: 'SIK-'.$employee->id;
            $shift = collect($shiftMap)->first(fn ($value, $key) => Str::startsWith($key, $employee->departemen.'|')) ?: $fallbackShift;
            $emailLocal = preg_replace('/[^a-z0-9]+/', '.', strtolower($employeeId));
            $user = User::updateOrCreate(['employee_id' => $employeeId], [
                'name' => Str::title(strtolower($employee->nama)),
                'email' => trim($emailLocal, '.').'@instansi.local',
                'password' => Hash::make((string) $this->option('password')),
                'department' => $employee->nama_departemen ?: $employee->departemen,
                'position' => $employee->jbtn === '-' ? 'Pegawai' : $employee->jbtn,
                'employee_category_id' => $employeeCategory->id,
                'office_id' => $office->id,
                'shift_id' => $shift->id,
            ]);
            $usersByLegacyId[$employee->id] = ['user' => $user, 'department' => $employee->departemen];
        }

        $imported = 0;
        $records = DB::connection('legacy')->table('rekap_presensi')->orderBy('jam_datang')->get();
        foreach ($records as $record) {
            $mapped = $usersByLegacyId[$record->id] ?? null;
            if (! $mapped || ! $record->jam_datang) {
                continue;
            }
            $user = $mapped['user'];
            $legacyName = strtolower($record->shift);
            $category = str_starts_with($legacyName, 'malam') ? 'Malam' : (str_starts_with($legacyName, 'siang') ? 'Siang' : 'Pagi');
            $shift = $shiftMap[$mapped['department'].'|'.$record->shift] ?? $canonicalShifts[$category];
            $photoPath = $this->importPhoto($record->photo);
            Attendance::updateOrCreate(
                ['user_id' => $user->id, 'attendance_date' => substr($record->jam_datang, 0, 10)],
                [
                    'office_id' => $office->id, 'shift_id' => $shift->id,
                    'check_in_at' => $record->jam_datang, 'check_out_at' => $record->jam_pulang,
                    'check_in_latitude' => $office->latitude, 'check_in_longitude' => $office->longitude,
                    'check_in_accuracy' => null, 'check_in_distance' => 0, 'check_in_photo' => $photoPath,
                    'status' => Str::contains($record->status, 'Terlambat') ? 'late' : 'present',
                    'notes' => trim('Impor SIK. '.$record->status.'. '.$record->keterangan),
                ]
            );
            $imported++;
        }

        $this->components->info("Impor selesai: {$employees->count()} pegawai aktif, {$legacyShifts->count()} shift, {$imported} presensi.");
        $this->components->warn('Kata sandi awal seluruh pegawai impor: '.$this->option('password'));

        return self::SUCCESS;
    }

    private function importPhoto(?string $filename): string
    {
        $filename = basename((string) $filename);
        if ($filename && is_file(base_path('legacy/'.$filename))) {
            $path = 'attendance/legacy/'.$filename;
            Storage::disk('public')->put($path, file_get_contents(base_path('legacy/'.$filename)));

            return $path;
        }

        return 'attendance/legacy/tidak-tersedia.jpg';
    }
}
