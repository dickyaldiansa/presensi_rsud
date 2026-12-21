<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $oldShifts = DB::table('shifts')->get();
        $definitions = [
            'Pagi' => ['start_time' => '07:00:00', 'end_time' => '14:00:00'],
            'Siang' => ['start_time' => '14:00:00', 'end_time' => '21:00:00'],
            'Malam' => ['start_time' => '21:00:00', 'end_time' => '07:00:00'],
        ];

        $canonical = [];
        foreach ($definitions as $name => $times) {
            $existing = DB::table('shifts')->where('name', $name)->first();
            if ($existing) {
                DB::table('shifts')->where('id', $existing->id)->update([...$times, 'late_tolerance_minutes' => 5, 'updated_at' => $now]);
                $canonical[$name] = $existing->id;
            } else {
                $canonical[$name] = DB::table('shifts')->insertGetId(['name' => $name, ...$times, 'late_tolerance_minutes' => 5, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        foreach ($oldShifts as $shift) {
            $name = strtolower($shift->name);
            $target = str_starts_with($name, 'malam') ? 'Malam' : (str_starts_with($name, 'siang') ? 'Siang' : 'Pagi');
            DB::table('users')->where('shift_id', $shift->id)->update(['shift_id' => $canonical[$target]]);
            DB::table('attendances')->where('shift_id', $shift->id)->update(['shift_id' => $canonical[$target]]);
        }

        DB::table('shifts')->whereNotIn('id', array_values($canonical))->delete();
    }

    public function down(): void
    {
        // Penggabungan data shift tidak dapat dikembalikan ke pembagian departemen lama secara akurat.
    }
};
