<?php

namespace App\Services;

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

    public function remainingMinutes(int $lateMinutes): int
    {
        return max(0, $lateMinutes) % self::MINUTES_PER_ABSENCE_DAY;
    }
}
