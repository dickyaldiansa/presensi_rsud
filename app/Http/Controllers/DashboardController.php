<?php

namespace App\Http\Controllers;

use App\Services\AttendancePolicy;
use App\Services\AttendanceSchedule;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AttendancePolicy $policy, AttendanceSchedule $schedule)
    {
        if ($request->user()->is_admin) {
            return redirect()->route('admin.dashboard');
        }
        $user = $request->user()->load(['office', 'shift', 'pendingFacePhotoRequest']);
        $today = $schedule->currentAttendance($user);
        $canAttend = $user->office && ($today ? (bool) $today->shift : $schedule->availableShifts($user)->exists());
        $recent = $user->attendances()->latest('attendance_date')->limit(5)->get();
        $monthly = $user->attendances()->whereMonth('attendance_date', now()->month)->whereYear('attendance_date', now()->year);
        $lateMinutes = (int) (clone $monthly)->sum('late_minutes');

        return view('dashboard', [
            'user' => $user,
            'today' => $today,
            'canAttend' => $canAttend,
            'recent' => $recent,
            'presentCount' => (clone $monthly)->count(),
            'lateCount' => (clone $monthly)->where('status', 'late')->count(),
            'lateMinutes' => $lateMinutes,
            'absenceDays' => $policy->absenceDays($lateMinutes),
            'remainingLateMinutes' => $policy->remainingMinutes($lateMinutes),
        ]);
    }
}
