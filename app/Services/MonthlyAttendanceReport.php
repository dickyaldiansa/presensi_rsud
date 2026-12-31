<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class MonthlyAttendanceReport
{
    public function period(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $end = $start->endOfMonth()->startOfDay();

        return ['start' => $start, 'end' => $end, 'cutoff' => $end->min(CarbonImmutable::today()), 'label' => $start->translatedFormat('F Y')];
    }

    public function build(Collection $employees, string $month): Collection
    {
        $period = $this->period($month);
        $ids = $employees->pluck('id');
        $attendance = Attendance::with('shift')->whereIn('user_id', $ids)
            ->whereDate('attendance_date', '>=', $period['start'])->whereDate('attendance_date', '<=', $period['end'])
            ->get()->groupBy('user_id');
        $leave = LeaveRequest::whereIn('user_id', $ids)->where('status', 'approved')
            ->whereDate('start_date', '<=', $period['end'])->whereDate('end_date', '>=', $period['start'])
            ->orderBy('id')->get()->groupBy('user_id');

        return $employees->map(function (User $employee) use ($period, $attendance, $leave) {
            $records = $attendance->get($employee->id, collect())->keyBy(fn ($record) => $record->attendance_date->toDateString());
            $requests = $leave->get($employee->id, collect());
            $summary = array_fill_keys(['present', 'late_count', 'late_minutes', 'early_leave_count', 'early_leave_minutes', 'total_minutes', 'leave', 'permission', 'incomplete', 'no_data'], 0);
            $days = collect();
            for ($date = $period['start']; $date->lte($period['end']); $date = $date->addDay()) {
                $record = $records->get($date->toDateString());
                $approved = $requests->filter(fn ($request) => $request->start_date->toDateString() <= $date->toDateString() && $request->end_date->toDateString() >= $date->toDateString());
                $request = $approved->firstWhere('type', 'leave') ?? $approved->first();
                $future = $date->gt($period['cutoff']);
                $row = ['date' => $date, 'shift' => null, 'check_in' => null, 'check_out' => null, 'late_minutes' => null, 'early_leave_minutes' => null, 'total_minutes' => null, 'status_key' => 'no_data', 'status' => 'Belum ada data', 'notes' => ''];
                if ($future) {
                    $row['status_key'] = 'future';
                    $row['status'] = 'Belum berlangsung';
                    $row['notes'] = $request ? $request->category_label.' terjadwal (disetujui)' : '';
                } elseif ($record) {
                    $late = $record->status === 'late' || $record->late_minutes > 0;
                    $earlyMinutes = app(AttendancePolicy::class)->earlyLeaveMinutes($record);
                    $totalMinutes = (int) $record->late_minutes + ($earlyMinutes ?? 0);
                    $summary['present']++;
                    $summary['late_count'] += $late ? 1 : 0;
                    $summary['late_minutes'] += (int) $record->late_minutes;
                    $summary['early_leave_count'] += $earlyMinutes > 0 ? 1 : 0;
                    $summary['early_leave_minutes'] += $earlyMinutes ?? 0;
                    $summary['total_minutes'] += $totalMinutes;
                    $summary['incomplete'] += $record->check_out_at ? 0 : 1;
                    $row = array_replace($row, [
                        'shift' => $record->shift?->name, 'check_in' => $record->check_in_at, 'check_out' => $record->check_out_at,
                        'late_minutes' => (int) $record->late_minutes, 'early_leave_minutes' => $earlyMinutes, 'total_minutes' => $totalMinutes,
                        'status_key' => $late ? 'late' : ($earlyMinutes > 0 ? 'early_leave' : 'present'),
                        'status' => ($late ? 'Terlambat' : 'Hadir').($earlyMinutes > 0 ? ' · Pulang cepat' : ''),
                        'notes' => implode(' ', array_filter([$record->notes, $record->check_out_at ? null : 'Belum presensi pulang.', ! $record->shift ? 'Jadwal shift tidak tersedia; pulang cepat belum dapat dihitung.' : null, $request ? 'Ada cuti/izin disetujui pada tanggal yang sama; perlu diperiksa.' : null])),
                    ]);
                } elseif ($request) {
                    $key = $request->type === 'leave' ? 'leave' : 'permission';
                    $summary[$key]++;
                    $row['status_key'] = $key;
                    $row['status'] = $key === 'leave' ? 'Cuti' : 'Izin';
                    $row['notes'] = $request->category_label.' (disetujui)';
                } else {
                    $summary['no_data']++;
                }
                $days->push($row);
            }

            return ['employee' => $employee, 'summary' => $summary, 'days' => $days, 'period' => $period];
        });
    }

    public function forEmployee(User $employee, string $month): array
    {
        return $this->build(collect([$employee->loadMissing('employeeCategory')]), $month)->first();
    }

    public function months(User $employee): Collection
    {
        $first = min(now()->toDateString(), $employee->attendances()->min('attendance_date') ?? now()->toDateString(), $employee->leaveRequests()->where('status', 'approved')->min('start_date') ?? now()->toDateString());
        $last = max(now()->toDateString(), $employee->attendances()->max('attendance_date') ?? now()->toDateString(), $employee->leaveRequests()->where('status', 'approved')->max('end_date') ?? now()->toDateString());
        $months = collect();
        for ($date = CarbonImmutable::parse($last)->startOfMonth(); $date->gte(CarbonImmutable::parse($first)->startOfMonth()); $date = $date->subMonth()) {
            $months->push(['value' => $date->format('Y-m'), 'label' => $date->translatedFormat('F Y'), 'days' => $date->daysInMonth]);
        }

        return $months;
    }

    public function summaryTable(Collection $reports): array
    {
        $rows = [['NIK', 'Nama', 'Unit', 'Kategori', 'Hadir (hari)', 'Terlambat datang (kali)', 'Terlambat datang (menit)', 'Pulang cepat (kali)', 'Pulang cepat (menit)', 'Akumulasi (menit)', 'Cuti disetujui (hari)', 'Izin disetujui (hari)', 'Belum presensi pulang (hari)']];
        foreach ($reports as $report) {
            $employee = $report['employee'];
            $s = $report['summary'];
            $rows[] = [(string) $employee->employee_id, $employee->name, $employee->department, $employee->employeeCategory?->name, $s['present'], $s['late_count'], $s['late_minutes'], $s['early_leave_count'], $s['early_leave_minutes'], $s['total_minutes'], $s['leave'], $s['permission'], $s['incomplete']];
        }

        return $rows;
    }

    public function detailTable(array $report): array
    {
        $rows = [['Tanggal', 'Hari', 'Shift', 'Masuk', 'Pulang', 'Status', 'Terlambat datang (menit)', 'Pulang cepat (menit)', 'Akumulasi (menit)', 'Catatan']];
        foreach ($report['days'] as $day) {
            $rows[] = [$day['date']->format('d-m-Y'), $day['date']->translatedFormat('l'), $day['shift'],
                $this->timeLabel($day['check_in'], $day['date']), $this->timeLabel($day['check_out'], $day['date']), $day['status'], $day['late_minutes'], $day['early_leave_minutes'], $day['total_minutes'], $day['notes']];
        }

        $s = $report['summary'];
        $rows[] = ['Total', '', '', '', '', '', $s['late_minutes'], $s['early_leave_minutes'], $s['total_minutes'], ''];

        return $rows;
    }

    public function timeLabel($time, CarbonImmutable $date): string
    {
        return $time ? $time->format($time->toDateString() === $date->toDateString() ? 'H:i' : 'd/m H:i') : '';
    }
}
