<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\FacePhotoRequest;
use App\Models\LeaveRequest;
use App\Models\LkhReport;
use App\Models\User;
use App\Services\AttendancePolicy;

class DashboardController extends Controller
{
    public function __invoke(AttendancePolicy $policy)
    {
        $employees = User::where('is_admin', false)->where('account_status', 'active');
        $today = Attendance::whereDate('attendance_date', today());
        $presentUserIds = (clone $today)->distinct()->pluck('user_id');
        $approvedLeaveUserIds = LeaveRequest::where('status', 'approved')->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->distinct()->pluck('user_id');
        $days = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = today()->subDays($daysAgo);

            return [
                'label' => $date->translatedFormat('D'),
                'date' => $date->format('d M'),
                'present' => Attendance::whereDate('attendance_date', $date)->where('status', 'present')->count(),
                'late' => Attendance::whereDate('attendance_date', $date)->where('status', 'late')->count(),
            ];
        });
        $maxChart = max(1, $days->max(fn ($day) => $day['present'] + $day['late']));
        $departments = User::where('is_admin', false)->where('account_status', 'active')->whereNotNull('department')
            ->selectRaw('department, COUNT(*) as total')->groupBy('department')->orderByDesc('total')->limit(6)->get();
        $monthlyLate = Attendance::whereMonth('attendance_date', now()->month)->whereYear('attendance_date', now()->year)
            ->selectRaw('user_id, SUM(late_minutes) as total_late_minutes')->groupBy('user_id')->get();

        return view('admin.dashboard', [
            'totalEmployees' => (clone $employees)->count(),
            'presentToday' => (clone $today)->count(),
            'lateToday' => (clone $today)->where('status', 'late')->count(),
            'lateMinutesThisMonth' => (int) $monthlyLate->sum('total_late_minutes'),
            'absenceDaysThisMonth' => $monthlyLate->sum(fn ($row) => $policy->absenceDays((int) $row->total_late_minutes)),
            'absentToday' => max(0, (clone $employees)->count() - $presentUserIds->merge($approvedLeaveUserIds)->unique()->count()),
            'approvedLeaveToday' => $approvedLeaveUserIds->count(),
            'pendingLeaveRequests' => LeaveRequest::where('status', 'pending')->count(),
            'pendingFacePhotos' => FacePhotoRequest::where('status', 'pending')->count(),
            'pendingLeaveOnly' => LeaveRequest::where('status', 'pending')->where('type', 'leave')->count(),
            'pendingPermissionOnly' => LeaveRequest::where('status', 'pending')->where('type', 'permission')->count(),
            'pendingLkhReports' => LkhReport::where('status', 'pending')->count(),
            'days' => $days, 'maxChart' => $maxChart, 'departments' => $departments,
            'recent' => Attendance::with('user')->latest('check_in_at')->limit(6)->get(),
        ]);
    }
}
