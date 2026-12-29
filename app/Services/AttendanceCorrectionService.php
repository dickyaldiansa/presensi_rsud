<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceCorrectionService
{
    public function snapshot(?Attendance $attendance): ?array
    {
        return $attendance?->getAttributes();
    }

    public function validateTimes(string $date, ?Carbon $in, ?Carbon $out): void
    {
        if (! $in || $in->toDateString() !== $date || $in->isFuture()) {
            throw ValidationException::withMessages(['requested_check_in_at' => 'Jam masuk wajib sesuai tanggal presensi dan tidak boleh di masa depan.']);
        }
        if ($out && ($out->lte($in) || $out->isFuture() || $out->gt($in->copy()->addDay()))) {
            throw ValidationException::withMessages(['requested_check_out_at' => 'Jam pulang harus setelah jam masuk, maksimal 24 jam setelah masuk, dan tidak boleh di masa depan.']);
        }
    }

    public function apply(AttendanceCorrection $correction, ?Attendance $attendance): Attendance
    {
        // Waktu yang berubah selama proses pemeriksaan tidak boleh tertimpa diam-diam.
        $current = json_decode(json_encode($this->snapshot($attendance)), true);
        if ($current != $correction->original_values) {
            throw ValidationException::withMessages(['correction' => 'Data presensi telah berubah sejak pengajuan. Tolak pengajuan ini dan minta pegawai mengajukan ulang.']);
        }
        $in = $correction->requested_check_in_at ?? $attendance?->check_in_at;
        $out = $correction->requested_check_out_at ?? $attendance?->check_out_at;
        $this->validateTimes($correction->attendance_date->toDateString(), $in, $out);
        $late = app(AttendancePolicy::class)->lateMinutes($in, $correction->shift);
        $values = ['check_in_at' => $in, 'check_out_at' => $out, 'late_minutes' => $late, 'status' => $late > 0 ? 'late' : 'present'];
        foreach (['check_in', 'check_out'] as $part) {
            if ($correction->{'requested_'.$part.'_at'}) {
                // Koreksi manual tidak menyatakan waktu/lokasi/foto telah diverifikasi.
                foreach (['latitude', 'longitude', 'accuracy', 'distance', 'photo', 'face_distance', 'face_score'] as $field) {
                    $values[$part.'_'.$field] = null;
                }
                $values[$part.'_location_source'] = 'correction';
            }
        }
        $values['notes'] = trim(($attendance?->notes ? $attendance->notes.' ' : '').'Koreksi presensi #'.$correction->id.' disetujui.');
        if ($attendance) {
            $attendance->update($values);
        } else {
            $attendance = Attendance::create(array_merge($values, [
                'user_id' => $correction->user_id, 'office_id' => $correction->office_id,
                'shift_id' => $correction->shift_id, 'attendance_date' => $correction->attendance_date,
            ]));
        }

        return $attendance->fresh();
    }
}
