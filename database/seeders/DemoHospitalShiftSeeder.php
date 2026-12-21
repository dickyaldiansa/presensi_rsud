<?php

namespace Database\Seeders;

use App\Models\EmployeeCategory;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class DemoHospitalShiftSeeder extends Seeder
{
    public function run(): void
    {
        $schedules = [
            'Pegawai' => [
                ['Pagi', '07:00', '14:00', 5],
                ['Pagi Umum', '07:30', '16:00', 5],
                ['Siang', '14:00', '21:00', 5],
                ['Malam', '21:00', '07:00', 5],
            ],
            'Perawat' => [
                ['Pagi', '07:00', '14:00', 10],
                ['Siang', '14:00', '21:00', 10],
                ['Malam', '21:00', '07:00', 10],
            ],
            'Dokter' => [
                ['Poli Pagi', '08:00', '14:00', 10],
                ['Jaga Siang', '14:00', '20:00', 10],
                ['Jaga Malam', '20:00', '08:00', 10],
                ['On Call', '00:00', '23:59', 0],
            ],
            'Bidan' => [
                ['Pagi', '07:00', '14:00', 10],
                ['Siang', '14:00', '21:00', 10],
                ['Malam', '21:00', '07:00', 10],
            ],
            'Tenaga Kesehatan Lain' => [
                ['Pagi', '07:00', '14:00', 10],
                ['Siang', '14:00', '21:00', 10],
                ['Malam', '21:00', '07:00', 10],
            ],
            'Non Medis' => [
                ['Pagi', '08:00', '16:00', 10],
                ['Sore', '16:00', '22:00', 10],
                ['Malam', '22:00', '06:00', 10],
            ],
        ];

        $total = 0;
        foreach ($schedules as $categoryName => $items) {
            $category = EmployeeCategory::firstOrCreate(
                ['name' => $categoryName],
            );
            foreach ($items as [$name, $start, $end, $tolerance]) {
                Shift::updateOrCreate(
                    ['employee_category_id' => $category->id, 'name' => $name],
                    ['start_time' => $start, 'end_time' => $end, 'late_tolerance_minutes' => $tolerance],
                );
                $total++;
            }
        }

        $this->command?->info("{$total} shift demo instansi siap digunakan.");
    }
}
