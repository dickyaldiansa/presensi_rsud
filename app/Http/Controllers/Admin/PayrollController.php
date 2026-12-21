<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\PayrollProfile;
use App\Models\User;
use App\Services\PayrollCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $periods = PayrollPeriod::withCount('items')->latest('period_start')->get();
        $selectedPeriod = $request->filled('period_id')
            ? PayrollPeriod::with(['items.user', 'finalizer'])->findOrFail($request->integer('period_id'))
            : $periods->first()?->load(['items.user', 'finalizer']);

        return view('admin.payroll.index', [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'employees' => User::where('is_admin', false)->where('account_status', 'active')
                ->with('payrollProfile')->orderBy('name')->get(),
        ]);
    }

    public function saveProfiles(Request $request)
    {
        $data = $request->validate([
            'profiles' => ['required', 'array'],
            'profiles.*.user_id' => ['required', Rule::exists('users', 'id')->where('is_admin', false)],
            'profiles.*.base_salary' => ['required', 'integer', 'min:0'],
            'profiles.*.fixed_allowance' => ['required', 'integer', 'min:0'],
            'profiles.*.overtime_hourly_rate' => ['required', 'integer', 'min:0'],
            'profiles.*.pph21_rate' => ['required', 'numeric', 'between:0,100'],
            'profiles.*.bpjs_health_rate' => ['required', 'numeric', 'between:0,100'],
            'profiles.*.bpjs_employment_rate' => ['required', 'numeric', 'between:0,100'],
            'profiles.*.late_penalty_per_minute' => ['required', 'integer', 'min:0'],
            'profiles.*.recurring_deduction' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['profiles'] as $profile) {
                PayrollProfile::updateOrCreate(['user_id' => $profile['user_id']], $profile + ['is_active' => true]);
            }
        });
        AuditLog::record('payroll.profiles_updated', null, 'Konfigurasi payroll pegawai diperbarui.');

        return back()->with('success', 'Konfigurasi payroll berhasil disimpan.');
    }

    public function generate(Request $request, PayrollCalculator $calculator)
    {
        $data = $request->validate([
            'period_start' => ['required', 'date', Rule::unique('payroll_periods', 'period_start')],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = DB::transaction(function () use ($data, $request, $calculator) {
            $period = PayrollPeriod::create($data + ['created_by' => $request->user()->id]);
            $profiles = PayrollProfile::where('is_active', true)
                ->whereHas('user', fn ($query) => $query->where('is_admin', false)->where('account_status', 'active'))
                ->with('user')->get();
            $attendance = Attendance::whereBetween('attendance_date', [$data['period_start'], $data['period_end']])
                ->selectRaw('user_id, COUNT(*) as attendance_days, COALESCE(SUM(late_minutes), 0) as late_minutes')
                ->groupBy('user_id')->get()->keyBy('user_id');

            foreach ($profiles as $profile) {
                $user = $profile->user;
                $presence = $attendance->get($user->id);
                $values = [
                    'payroll_period_id' => $period->id,
                    'user_id' => $user->id,
                    'employee_name' => $user->name,
                    'employee_number' => $user->employee_id,
                    'department' => $user->department,
                    'position' => $user->position,
                    'attendance_days' => (int) ($presence?->attendance_days ?? 0),
                    'late_minutes' => (int) ($presence?->late_minutes ?? 0),
                    'overtime_hours' => 0,
                    'base_salary' => $profile->base_salary,
                    'fixed_allowance' => $profile->fixed_allowance,
                    'variable_allowance' => 0,
                    'overtime_hourly_rate' => $profile->overtime_hourly_rate,
                    'pph21_rate' => $profile->pph21_rate,
                    'bpjs_health_rate' => $profile->bpjs_health_rate,
                    'bpjs_employment_rate' => $profile->bpjs_employment_rate,
                    'late_penalty_per_minute' => $profile->late_penalty_per_minute,
                    'other_deduction' => $profile->recurring_deduction,
                ];
                PayrollItem::create($values + $calculator->calculate($values));
            }

            return $period;
        });
        AuditLog::record('payroll.generated', $period, 'Draft payroll dibuat untuk periode '.$period->period_start->format('d-m-Y').' s.d. '.$period->period_end->format('d-m-Y').'.');

        return redirect()->route('admin.payroll.index', ['period_id' => $period])->with('success', 'Draft payroll berhasil dibuat.');
    }

    public function updateItem(Request $request, PayrollItem $payrollItem, PayrollCalculator $calculator)
    {
        abort_if($payrollItem->period->status !== 'draft', 422, 'Payroll yang sudah difinalisasi tidak dapat diubah.');
        $data = $request->validate([
            'overtime_hours' => ['required', 'numeric', 'min:0', 'max:744'],
            'variable_allowance' => ['required', 'integer', 'min:0'],
            'other_deduction' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $payrollItem->update($data);
        $calculator->recalculate($payrollItem);

        return back()->with('success', 'Komponen gaji '.$payrollItem->employee_name.' berhasil dihitung ulang.');
    }

    public function finalize(Request $request, PayrollPeriod $payrollPeriod)
    {
        abort_if($payrollPeriod->status !== 'draft', 422, 'Payroll sudah difinalisasi.');
        abort_if($payrollPeriod->items()->doesntExist(), 422, 'Payroll kosong tidak dapat difinalisasi.');
        $payrollPeriod->update([
            'status' => 'finalized',
            'finalized_by' => $request->user()->id,
            'finalized_at' => now(),
        ]);
        AuditLog::record('payroll.finalized', $payrollPeriod, 'Payroll periode '.$payrollPeriod->period_start->format('d-m-Y').' difinalisasi.');

        return back()->with('success', 'Payroll telah difinalisasi dan slip gaji tersedia bagi pegawai.');
    }
}
