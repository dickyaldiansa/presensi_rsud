<?php

namespace App\Http\Controllers;

use App\Models\InstitutionSetting;
use App\Models\User;
use App\Services\AttendanceSpreadsheet;
use App\Services\MonthlyAttendanceReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MonthlyAttendanceController extends Controller
{
    public function index(Request $request, MonthlyAttendanceReport $service)
    {
        $month = $this->month($request);
        $employees = $this->employees($request)->paginate(20)->withQueryString();

        return view('attendance.monthly-index', [
            'month' => $month, 'period' => $service->period($month), 'employees' => $employees,
            'reports' => $service->build($employees->getCollection(), $month),
            'choices' => User::where('is_admin', false)->orderBy('name')->get(['id', 'name', 'employee_id']),
            'departments' => User::where('is_admin', false)->whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
        ]);
    }

    public function show(Request $request, MonthlyAttendanceReport $service, ?User $employee = null)
    {
        $employee = $this->subject($request, $employee);
        $month = $this->month($request);

        return view('attendance.monthly-detail', ['report' => $service->forEmployee($employee, $month), 'month' => $month, 'isAdmin' => $request->user()->is_admin]);
    }

    public function excel(Request $request, MonthlyAttendanceReport $service, AttendanceSpreadsheet $spreadsheet)
    {
        $month = $this->month($request);
        $reports = $service->build($this->employees($request)->get(), $month);

        return $spreadsheet->download($this->exportRows('Rekap Presensi Bulanan', $service->period($month), $service->summaryTable($reports)), 'rekap-presensi-'.$month.'.xlsx');
    }

    public function detailExcel(Request $request, MonthlyAttendanceReport $service, AttendanceSpreadsheet $spreadsheet, ?User $employee = null)
    {
        $employee = $this->subject($request, $employee);
        $month = $this->month($request);
        $report = $service->forEmployee($employee, $month);

        return $spreadsheet->download($this->exportRows('Presensi '.$employee->name.' / '.($employee->employee_id ?? '-'), $report['period'], $service->detailTable($report)), 'presensi-pegawai-'.$employee->id.'-'.$month.'.xlsx');
    }

    public function print(Request $request, MonthlyAttendanceReport $service)
    {
        $month = $this->month($request);
        $reports = $service->build($this->employees($request)->get(), $month);

        return view('attendance.monthly-print', ['title' => 'Rekap Presensi Bulanan', 'period' => $service->period($month), 'table' => $service->summaryTable($reports), 'employee' => null]);
    }

    public function detailPrint(Request $request, MonthlyAttendanceReport $service, ?User $employee = null)
    {
        $employee = $this->subject($request, $employee);
        $month = $this->month($request);
        $report = $service->forEmployee($employee, $month);

        return view('attendance.monthly-print', ['title' => 'Detail Presensi Bulanan', 'period' => $report['period'], 'table' => $service->detailTable($report), 'employee' => $employee]);
    }

    private function subject(Request $request, ?User $employee): User
    {
        $employee ??= $request->user();
        abort_if($employee->is_admin, 404);
        abort_unless($request->user()->is_admin || $employee->id === $request->user()->id, 403);

        return $employee->loadMissing('employeeCategory');
    }

    private function month(Request $request): string
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        return $request->input('month') ?: now()->format('Y-m');
    }

    private function employees(Request $request)
    {
        $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_admin', 0)],
            'department' => ['nullable', 'string', 'max:100'],
        ]);

        return User::where('is_admin', false)->with('employeeCategory')
            ->when($request->filled('user_id'), fn ($query) => $query->whereKey($request->integer('user_id')))
            ->when($request->filled('department'), fn ($query) => $query->where('department', $request->input('department')))
            ->where(fn ($query) => $query->where('account_status', 'active')->orWhereHas('attendances')->orWhereHas('leaveRequests', fn ($query) => $query->where('status', 'approved')))
            ->orderBy('name')->orderBy('id');
    }

    private function exportRows(string $title, array $period, array $table): array
    {
        return array_merge([
            [$title], [InstitutionSetting::current()->name], ['Periode: '.$period['label']],
            ['Ringkasan sampai: '.$period['cutoff']->translatedFormat('d F Y')],
            ['Belum ada data bukan berarti absen. Cuti/izin dihitung per tanggal kalender yang sudah berlangsung; jadwal kerja harian belum tersedia.'],
            ['Akumulasi = menit terlambat datang + menit pulang cepat. Pulang cepat dihitung berdasarkan jadwal shift saat ini, termasuk shift lintas hari. Presensi tanpa jam pulang atau tanpa jadwal shift belum dihitung pulang cepat.'], [],
        ], $table);
    }
}
