<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AttendanceCorrectionService;
use App\Services\AttendanceSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AttendanceCorrectionController extends Controller
{
    public function index(Request $request, AttendanceSchedule $schedule)
    {
        return view('attendance-corrections.index', [
            'requests' => AttendanceCorrection::with(['shift', 'reviewer'])->where('user_id', $request->user()->id)->latest()->paginate(10),
            'shifts' => $schedule->availableShifts($request->user())->get(),
        ]);
    }

    public function store(Request $request, AttendanceSchedule $schedule, AttendanceCorrectionService $service)
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'type' => ['required', 'in:check_in,check_out,both'],
            'shift_id' => ['nullable', 'integer'],
            'requested_check_in_at' => ['exclude_unless:type,check_in,both', 'required', 'date_format:Y-m-d\TH:i'],
            'requested_check_out_at' => ['exclude_unless:type,check_out,both', 'required', 'date_format:Y-m-d\TH:i'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $path = null;
        try {
            DB::transaction(function () use ($request, $data, $schedule, $service, &$path) {
                $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                if (AttendanceCorrection::where('user_id', $user->id)->whereDate('attendance_date', $data['attendance_date'])->where('status', 'pending')->exists()) {
                    throw ValidationException::withMessages(['attendance_date' => 'Masih ada pengajuan menunggu pada tanggal ini.']);
                }
                $attendance = Attendance::where('user_id', $user->id)->whereDate('attendance_date', $data['attendance_date'])->lockForUpdate()->first();
                if ($data['type'] === 'check_out' && ! $attendance) {
                    throw ValidationException::withMessages(['type' => 'Belum ada absen masuk. Pilih lupa masuk atau lupa masuk dan pulang.']);
                }
                $shift = $attendance?->shift ?? $schedule->availableShifts($user)->find($data['shift_id'] ?? 0);
                if (! $shift || (! $attendance && ! $user->office_id)) {
                    throw ValidationException::withMessages(['shift_id' => 'Pilih shift sesuai kategori pegawai. Lokasi kerja juga harus sudah diatur.']);
                }
                $in = isset($data['requested_check_in_at']) ? Carbon::parse($data['requested_check_in_at']) : $attendance?->check_in_at;
                $out = isset($data['requested_check_out_at']) ? Carbon::parse($data['requested_check_out_at']) : $attendance?->check_out_at;
                $service->validateTimes($data['attendance_date'], $in, $out);
                $values = array_diff_key($data, array_flip(['attachment', 'shift_id']));
                if ($request->hasFile('attachment')) {
                    $path = $request->file('attachment')->store('attendance-corrections', 'local');
                    $values['attachment_path'] = $path;
                    $values['attachment_original_name'] = $request->file('attachment')->getClientOriginalName();
                }
                $correction = AttendanceCorrection::create(array_merge($values, [
                    'user_id' => $user->id, 'attendance_id' => $attendance?->id,
                    'office_id' => $attendance?->office_id ?? $user->office_id, 'shift_id' => $shift->id,
                    'original_values' => $service->snapshot($attendance),
                ]));
                AuditLog::record('attendance_correction.submitted', $correction, 'Pengajuan koreksi presensi dikirim.');
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return back()->with('success', 'Pengajuan koreksi dikirim. Presensi berubah setelah disetujui admin.');
    }

    public function destroy(Request $request, AttendanceCorrection $correction)
    {
        abort_unless($correction->user_id === $request->user()->id, 403);
        DB::transaction(function () use ($correction) {
            User::whereKey($correction->user_id)->lockForUpdate()->firstOrFail();
            $locked = AttendanceCorrection::whereKey($correction->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['correction' => 'Hanya pengajuan menunggu yang dapat dibatalkan.']);
            }
            $locked->update(['status' => 'cancelled']);
            AuditLog::record('attendance_correction.cancelled', $locked, 'Pengajuan koreksi presensi dibatalkan.');
        });

        return back()->with('success', 'Pengajuan koreksi dibatalkan.');
    }

    public function document(Request $request, AttendanceCorrection $correction)
    {
        abort_unless($request->user()->is_admin || $correction->user_id === $request->user()->id, 403);
        abort_unless($correction->attachment_path && Storage::disk('local')->exists($correction->attachment_path), 404);

        return Storage::disk('local')->download($correction->attachment_path, $correction->attachment_original_name);
    }
}
