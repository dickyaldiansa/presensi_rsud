<?php

namespace Database\Seeders;

use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $office = Office::where('is_active', true)->firstOrFail();
        $category = EmployeeCategory::orderBy('id')->firstOrFail();
        $shift = Shift::where('employee_category_id', $category->id)->orderBy('id')->firstOrFail();
        $shared = [
            'password' => 'demo12345',
            'office_id' => $office->id,
            'shift_id' => $shift->id,
            'employee_category_id' => $category->id,
            'account_status' => 'active',
            'email_verified_at' => now(),
        ];

        User::updateOrCreate(['email' => 'admin@demo.test'], $shared + [
            'name' => 'Administrator Demo',
            'employee_id' => 'DEMO-ADMIN',
            'department' => 'Manajemen',
            'position' => 'Administrator Demo',
            'is_admin' => true,
        ]);

        User::updateOrCreate(['email' => 'andi@demo.test'], $shared + [
            'name' => 'Andi Saputra',
            'employee_id' => 'DEMO-001',
            'department' => 'Pelayanan',
            'position' => 'Pegawai Demo',
            'is_admin' => false,
        ]);

        $this->command?->info('Akun demo admin@demo.test dan andi@demo.test siap digunakan.');
    }
}
