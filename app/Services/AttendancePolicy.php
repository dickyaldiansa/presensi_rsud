<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Shift;
use Carbon\CarbonInterface;

class AttendancePolicy
{
    public const MINUTES_PER_ABSENCE_DAY = 450;

    public function lateMinutes(CarbonInterface $checkIn, Shift $shift): int
    {
        $scheduled = $checkIn->copy()->startOfDay()->setTimeFromTimeString($shift->start_time);
        $lateThreshold = $scheduled->copy()->addMinutes($shift->late_tolerance_minutes);

        return $checkIn->gt($lateThreshold) ? max(0, $scheduled->diffInMinutes($checkIn, false)) : 0;
    }

    public function absenceDays(int $lateMinutes): int
    {
        return intdiv(max(0, $lateMinutes), self::MINUTES_PER_ABSENCE_DAY);
    }

    public function earlyLeaveMinutes(Attendance $attendance): ?int
    {
        if (! $attendance->check_out_at || ! $attendance->shift) {
            return null;
        }

        $start = $attendance->attendance_date->copy()->setTimeFromTimeString($attendance->shift->start_time);
        $end = $attendance->attendance_date->copy()->setTimeFromTimeString($attendance->shift->end_time);
        if ($end->lte($start)) {
            $end->addDay();
        }

        // Hitung hanya waktu dalam shift, tanpa menumpuk dengan waktu sebelum masuk.
        $from = $attendance->check_out_at->copy()->max($start)->max($attendance->check_in_at);

        return max(0, (int) $from->diffInMinutes($end, false));
    }

    public function remainingMinutes(int $lateMinutes): int
    {
        return max(0, $lateMinutes) % self::MINUTES_PER_ABSENCE_DAY;
    }
}
