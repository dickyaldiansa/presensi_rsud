<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\EmployeeCategory;
use App\Models\User;
use App\Services\AttendancePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceReportController extends Controller
{
    public function index(Request $request, AttendancePolicy $policy)
    {
        $this->validateFilters($request);
        $query = $this->query($request);
        $summary = [
            'total' => (clone $query)->count(),
            'present' => (clone $query)->where('status', 'present')->count(),
            'late' => (clone $query)->where('status', 'late')->count(),
            'incomplete' => (clone $query)->whereNull('check_out_at')->count(),
            'late_minutes' => (int) (clone $query)->sum('late_minutes'),
            'absence_days' => (clone $query)->reorder()->selectRaw('user_id, SUM(late_minutes) as total_late_minutes')->groupBy('user_id')->get()->sum(fn ($row) => $policy->absenceDays((int) $row->total_late_minutes)),
        ];

        return view('admin.reports.attendance', [
            'attendances' => $query->paginate(20)->withQueryString(),
            'summary' => $summary,
            'employees' => User::where('is_admin', false)->where('account_status', 'active')->orderBy('name')->get(['id', 'name', 'employee_id']),
            'departments' => User::where('account_status', 'active')->whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
            'categories' => EmployeeCategory::orderBy('name')->get(),
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $this->validateFilters($request);
        $records = $this->query($request)->get();
        $filename = 'laporan-presensi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($records) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Tanggal', 'NIK', 'Nama', 'Kategori Tenaga', 'Departemen', 'Kantor', 'Shift', 'Masuk', 'Pulang', 'Menit Terlambat', 'Sumber Lokasi', 'Status', 'Kemiripan Masuk', 'Jarak GPS Masuk (m)']);
            foreach ($records as $item) {
                fputcsv($output, [
                    $item->attendance_date->format('d-m-Y'), $this->safe($item->user->employee_id), $this->safe($item->user->name),
                    $this->safe($item->user->employeeCategory?->name), $this->safe($item->user->department), $this->safe($item->office->name), $this->safe($item->shift?->name),
                    $item->check_in_at->format('H:i:s'), $item->check_out_at?->format('H:i:s') ?? '-',
                    $item->late_minutes, $item->check_in_location_source === 'disabled' ? 'Tidak diverifikasi' : ($item->check_in_location_source === 'office_network' ? 'Jaringan Kantor' : 'GPS'), $item->status === 'late' ? 'Terlambat' : 'Tepat Waktu', $item->check_in_face_score ? $item->check_in_face_score.'%' : '-', $item->check_in_distance,
                ]);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request): Builder
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        return Attendance::query()->with(['user.employeeCategory', 'office', 'shift.employeeCategory'])
            ->whereBetween('attendance_date', [$from, $to])
            ->when($request->filled('user_id'), fn (Builder $q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('department'), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('department', $request->department)))
            ->when($request->filled('employee_category_id'), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('employee_category_id', $request->integer('employee_category_id'))))
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->status))
            ->latest('attendance_date')->latest('check_in_at');
    }

    private function safe(?string $value): string
    {
        $value ??= '';

        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }

    private function validateFilters(Request $request): void
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'department' => ['nullable', 'string', 'max:100'],
            'employee_category_id' => ['nullable', 'integer', Rule::exists('employee_categories', 'id')],
            'status' => ['nullable', 'in:present,late'],
        ]);
    }
}
