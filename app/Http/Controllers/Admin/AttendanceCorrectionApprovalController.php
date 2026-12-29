<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AttendanceCorrectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceCorrectionApprovalController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', 'in:pending,approved,rejected,cancelled']]);

        return view('admin.attendance-corrections.index', ['requests' => AttendanceCorrection::with(['user', 'shift', 'reviewer'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest()->paginate(15)->withQueryString()]);
    }

    public function approve(Request $request, AttendanceCorrection $correction, AttendanceCorrectionService $service)
    {
        DB::transaction(function () use ($request, $correction, $service) {
            User::whereKey($correction->user_id)->lockForUpdate()->firstOrFail();
            $locked = AttendanceCorrection::whereKey($correction->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($locked);
            $attendance = Attendance::where('user_id', $locked->user_id)->whereDate('attendance_date', $locked->attendance_date)->lockForUpdate()->first();
            $attendance = $service->apply($locked, $attendance);
            $locked->update([
                'status' => 'approved', 'attendance_id' => $attendance->id,
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
                'applied_values' => $service->snapshot($attendance),
            ]);
            AuditLog::record('attendance_correction.approved', $locked, 'Koreksi presensi disetujui.', [
                'before' => $locked->original_values, 'after' => $locked->applied_values,
            ]);
        });

        return back()->with('success', 'Koreksi disetujui dan rekap presensi diperbarui.');
    }

    public function reject(Request $request, AttendanceCorrection $correction)
    {
        $data = $request->validate(['review_notes' => ['required', 'string', 'max:500']]);
        DB::transaction(function () use ($request, $correction, $data) {
            User::whereKey($correction->user_id)->lockForUpdate()->firstOrFail();
            $locked = AttendanceCorrection::whereKey($correction->id)->lockForUpdate()->firstOrFail();
            $this->ensurePending($locked);
            $locked->update(array_merge($data, ['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]));
            AuditLog::record('attendance_correction.rejected', $locked, 'Koreksi presensi ditolak.', $data);
        });

        return back()->with('success', 'Pengajuan koreksi ditolak.');
    }

    private function ensurePending(AttendanceCorrection $correction): void
    {
        if ($correction->status !== 'pending') {
            throw ValidationException::withMessages(['correction' => 'Pengajuan ini sudah diproses atau dibatalkan.']);
        }
    }
}
