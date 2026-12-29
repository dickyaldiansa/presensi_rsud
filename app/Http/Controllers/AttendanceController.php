<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\InstitutionSetting;
use App\Models\User;
use App\Services\AttendancePolicy;
use App\Services\AttendanceSchedule;
use App\Services\GeoService;
use App\Services\OfficeNetworkService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function create(Request $request, AttendanceSchedule $schedule)
    {
        $user = $request->user()->load(['office', 'shift']);
        $institution = InstitutionSetting::current();
        $attendance = $schedule->currentAttendance($user);
        if ($attendance?->check_out_at) {
            return redirect()->route('dashboard')->with('success', 'Presensi masuk dan pulang hari ini sudah lengkap.');
        }
        $shifts = $schedule->availableShifts($user)->get();
        $hasAvailableShift = $attendance ? (bool) $attendance->shift : $shifts->isNotEmpty();
        if (! $user->office || ! $hasAvailableShift) {
            $hasFaceReference = $user->avatar && $user->profile_photo_verified_at && Storage::disk('public')->exists($user->avatar);

            return view('attendance.setup', compact('user', 'institution', 'hasFaceReference', 'hasAvailableShift'));
        }
        if ($institution->verify_face && (! $user->avatar || ! $user->profile_photo_verified_at || ! Storage::disk('public')->exists($user->avatar))) {
            return redirect()->route('profile.edit')->withErrors(['photo' => 'Foto wajah belum disetujui administrator. Presensi belum dapat dilakukan.']);
        }

        return view('attendance.create', compact('user', 'attendance', 'institution', 'shifts'));
    }

    public function network(Request $request, OfficeNetworkService $network)
    {
        $user = $request->user()->load('office');
        $allowed = $user->office && $network->allowsRequest($request);

        return response()->json([
            'allowed' => $allowed,
            'message' => $allowed ? 'Jaringan kantor terverifikasi.' : 'Perangkat tidak berada pada jaringan kantor yang diizinkan.',
            'latitude' => $allowed ? $user->office->latitude : null,
            'longitude' => $allowed ? $user->office->longitude : null,
            'ip' => $request->ip(),
        ], $allowed ? 200 : 403);
    }

    public function store(Request $request, GeoService $geo, AttendancePolicy $policy, OfficeNetworkService $network, AttendanceSchedule $schedule)
    {
        return DB::transaction(function () use ($request, $geo, $policy, $network, $schedule) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            return $this->record($request, $geo, $policy, $network, $schedule);
        });
    }

    private function record(Request $request, GeoService $geo, AttendancePolicy $policy, OfficeNetworkService $network, AttendanceSchedule $schedule)
    {
        $settings = InstitutionSetting::current();
        $user = $request->user()->load(['office', 'shift']);
        $attendance = $schedule->currentAttendance($user);
        if ($attendance?->check_out_at) {
            throw ValidationException::withMessages(['attendance' => 'Presensi masuk dan pulang hari ini sudah lengkap.']);
        }
        if (! $user->office) {
            throw ValidationException::withMessages(['location' => 'Lokasi kerja Anda belum diatur oleh administrator.']);
        }
        $shifts = $schedule->availableShifts($user)->get();
        if ($attendance && ! $attendance->shift) {
            throw ValidationException::withMessages(['shift_id' => 'Shift presensi masuk tidak tersedia. Hubungi administrator.']);
        }
        $data = $request->validate([
            'shift_id' => $attendance
                ? ['sometimes', 'required', 'integer', Rule::in([$attendance->shift_id])]
                : ['required', 'integer', Rule::in($shifts->modelKeys())],
            'latitude' => $settings->verify_geolocation ? ['required', 'numeric', 'between:-90,90'] : ['exclude'],
            'longitude' => $settings->verify_geolocation ? ['required', 'numeric', 'between:-180,180'] : ['exclude'],
            'location_source' => $settings->verify_geolocation ? ['required', 'in:gps,office_network'] : ['exclude'],
            'accuracy' => $settings->verify_geolocation ? ['nullable', 'required_if:location_source,gps', 'numeric', 'min:0', 'max:150'] : ['exclude'],
            'photo' => $settings->verify_face ? ['required', 'string', 'max:7000000'] : ['exclude'],
            'face_distance' => $settings->verify_face ? ['required', 'numeric', 'between:0,0.52'] : ['exclude'],
            'face_score' => $settings->verify_face ? ['required', 'numeric', 'between:48,100'] : ['exclude'],
        ], [
            'shift_id.required' => 'Pilih shift kerja sebelum presensi masuk.',
            'shift_id.in' => $attendance ? 'Shift tidak dapat diganti setelah presensi masuk.' : 'Shift tidak tersedia untuk kategori pegawai Anda.',
            'accuracy.required' => 'Akurasi GPS belum tersedia. Aktifkan lokasi presisi tinggi dan coba lagi.',
            'accuracy.max' => 'Akurasi GPS harus 150 meter atau lebih baik. Aktifkan GPS presisi tinggi dan tunggu hingga lokasi stabil.',
            'face_distance.required' => 'Wajah belum diverifikasi. Ambil foto dan tunggu proses pencocokan selesai.',
            'face_distance.between' => 'Wajah tidak cocok dengan foto referensi yang telah disetujui.',
            'face_score.required' => 'Nilai kecocokan wajah belum tersedia.',
        ]);
        $shift = $attendance ? $attendance->shift : $shifts->firstWhere('id', (int) $data['shift_id']);
        if ($settings->verify_geolocation && $data['location_source'] === 'office_network') {
            if (! $network->allowsRequest($request)) {
                throw ValidationException::withMessages(['location' => 'Jaringan perangkat tidak termasuk jaringan kantor yang diizinkan.']);
            }
            $data['latitude'] = $user->office->latitude;
            $data['longitude'] = $user->office->longitude;
            $data['accuracy'] = 0;
        }
        if ($settings->verify_face && (! $user->avatar || ! $user->profile_photo_verified_at || ! Storage::disk('public')->exists($user->avatar))) {
            throw ValidationException::withMessages(['photo' => 'Foto wajah belum disetujui administrator.']);
        }

        $distance = $settings->verify_geolocation
            ? $geo->distanceInMeters($user->office->latitude, $user->office->longitude, $data['latitude'], $data['longitude']) : null;
        if ($settings->verify_geolocation && $distance > $user->office->radius_meters) {
            throw ValidationException::withMessages(['location' => "Anda berada {$distance} meter dari kantor. Batas presensi {$user->office->radius_meters} meter."]);
        }

        $photoPath = $settings->verify_face ? $this->savePhoto($data['photo'], $user->id) : null;
        $now = now();
        $common = [
            'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null,
            'accuracy' => $settings->verify_geolocation ? (int) ($data['accuracy'] ?? 0) : null,
            'distance' => $distance, 'photo' => $photoPath,
        ];
        $locationSource = $settings->verify_geolocation ? $data['location_source'] : 'disabled';

        if (! $attendance) {
            $shiftStart = Carbon::parse(today()->format('Y-m-d').' '.$shift->start_time)->addMinutes($shift->late_tolerance_minutes);
            $lateMinutes = $policy->lateMinutes($now, $shift);
            Attendance::create([
                'user_id' => $user->id, 'office_id' => $user->office_id, 'shift_id' => $shift->id,
                'attendance_date' => today(), 'check_in_at' => $now,
                'check_in_latitude' => $common['latitude'], 'check_in_longitude' => $common['longitude'],
                'check_in_accuracy' => $common['accuracy'], 'check_in_distance' => $distance, 'check_in_location_source' => $locationSource,
                'check_in_photo' => $photoPath, 'status' => $now->gt($shiftStart) ? 'late' : 'present', 'late_minutes' => $lateMinutes,
                'check_in_face_distance' => $data['face_distance'] ?? null, 'check_in_face_score' => $data['face_score'] ?? null,
            ]);

            return redirect()->route('dashboard')->with('success', 'Presensi masuk berhasil direkam. Selamat bekerja!');
        }

        $attendance->update([
            'check_out_at' => $now, 'check_out_latitude' => $common['latitude'], 'check_out_longitude' => $common['longitude'],
            'check_out_accuracy' => $common['accuracy'], 'check_out_distance' => $distance, 'check_out_location_source' => $locationSource, 'check_out_photo' => $photoPath,
            'check_out_face_distance' => $data['face_distance'] ?? null, 'check_out_face_score' => $data['face_score'] ?? null,
        ]);

        return redirect()->route('dashboard')->with('success', 'Presensi pulang berhasil direkam. Hati-hati di perjalanan!');
    }

    private function savePhoto(string $dataUrl, int $userId): string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,/', $dataUrl, $matches)) {
            throw ValidationException::withMessages(['photo' => 'Format foto kamera tidak valid.']);
        }
        $binary = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak valid atau lebih dari 5 MB.']);
        }
        $extension = $matches[1] === 'png' ? 'png' : 'jpg';
        $path = 'attendance/'.now()->format('Y/m').'/'.$userId.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.'.$extension;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
