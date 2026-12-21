<?php

namespace Database\Seeders;

use App\Models\EmployeeCategory;
use App\Models\InstitutionSetting;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        InstitutionSetting::current()->update([
            'name' => config('institution.name'),
            'address' => config('institution.address'),
        ]);
        $this->call(DemoHospitalShiftSeeder::class);
        $office = Office::first() ?? Office::create([
            'name' => config('institution.name'), 'address' => config('institution.address'),
            'latitude' => 1.0502670, 'longitude' => 103.9664500, 'radius_meters' => 200,
        ]);
        $category = EmployeeCategory::where('name', 'Pegawai')->first();
        $shift = Shift::where('employee_category_id', $category?->id)->where('name', 'Pagi')->firstOrFail();
        User::updateOrCreate(['email' => 'pegawai@hadirku.test'], [
            'name' => 'Budi Santoso', 'email' => 'pegawai@hadirku.test', 'password' => 'password',
            'employee_id' => 'PGW-001', 'department' => 'Teknologi Informasi', 'position' => 'Staf',
            'office_id' => $office->id, 'shift_id' => $shift->id,
            'employee_category_id' => $category?->id,
        ]);
        User::updateOrCreate(['email' => config('institution.admin_email')], [
            'name' => 'Administrator Instansi', 'password' => config('institution.admin_password'), 'employee_id' => 'ADMIN-001',
            'department' => 'Manajemen', 'position' => 'Administrator Sistem',
            'office_id' => $office->id, 'shift_id' => $shift->id, 'is_admin' => true,
            'employee_category_id' => $category?->id,
            'email_verified_at' => now(),
        ]);
    }
}
