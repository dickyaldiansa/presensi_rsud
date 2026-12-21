<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->unsignedInteger('late_minutes')->default(0)->after('status');
        });

        DB::table('attendances as a')->leftJoin('shifts as s', 's.id', '=', 'a.shift_id')
            ->where('a.status', 'late')->whereNotNull('s.start_time')
            ->select('a.id', 'a.attendance_date', 'a.check_in_at', 's.start_time')->orderBy('a.id')
            ->each(function ($item) {
                $scheduled = Carbon::parse($item->attendance_date.' '.$item->start_time);
                $checkIn = Carbon::parse($item->check_in_at);
                DB::table('attendances')->where('id', $item->id)->update([
                    'late_minutes' => max(0, $scheduled->diffInMinutes($checkIn, false)),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $table) => $table->dropColumn('late_minutes'));
    }
};
