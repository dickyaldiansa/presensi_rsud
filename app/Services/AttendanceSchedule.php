<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AttendanceSchedule
{
    public function availableShifts(User $user): Builder
    {
        // Akun lama yang belum berkategori mengikuti kategori shift penetapan admin.
        $categoryId = $user->employee_category_id ?? $user->shift?->employee_category_id;

        return Shift::query()->when($categoryId !== null,
            fn ($query) => $query->where('employee_category_id', $categoryId),
            fn ($query) => $query->whereRaw('1 = 0'))
            ->orderBy('start_time')->orderBy('name');
    }

    public function currentAttendance(User $user): ?Attendance
    {
        // Shift malam yang melewati tengah malam tetap memakai presensi masuknya.
        $open = $user->attendances()->with('shift')->whereNull('check_out_at')
            ->where(fn ($query) => $query->whereDate('attendance_date', today())
                ->orWhere(fn ($query) => $query->whereDate('attendance_date', today()->subDay())
                    ->whereHas('shift', fn ($query) => $query->whereColumn('end_time', '<=', 'start_time'))))
            ->latest('check_in_at')->first();

        return $open ?? $user->attendances()->with('shift')->whereDate('attendance_date', today())->first();
    }
}
