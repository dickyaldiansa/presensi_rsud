<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\EmployeeCategory;
use App\Models\FacePhotoRequest;
use App\Models\InstitutionSetting;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceVerificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function employee(bool $withReference = false): User
    {
        Storage::fake('public');
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        if ($withReference) {
            Storage::disk('public')->put('profiles/reference.jpg', 'reference');
        }

        return User::factory()->create([
            'office_id' => $office->id, 'shift_id' => $shift->id, 'employee_category_id' => $shift->employee_category_id,
            'avatar' => $withReference ? 'profiles/reference.jpg' : null,
            'profile_photo_verified_at' => $withReference ? now() : null,
        ]);
    }

    private function photo(): string
    {
        return 'data:image/jpeg;base64,'.base64_encode('photo-evidence');
    }

    private function noVerification(): void
    {
        InstitutionSetting::current()->update(['verify_face' => false, 'verify_geolocation' => false]);
    }

    public function test_only_admin_can_change_flags_and_omitted_flags_preserve_existing_settings(): void
    {
        $settings = InstitutionSetting::current()->fresh();
        $this->assertTrue($settings->verify_face);
        $this->assertTrue($settings->verify_geolocation);
        $data = ['name' => 'RSUD', 'verify_face' => '0', 'verify_geolocation' => '1'];
        $this->actingAs(User::factory()->create())->put('/admin/profil-instansi', $data)->assertForbidden();
        $this->assertTrue($settings->fresh()->verify_face);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/profil-instansi')->assertOk()
            ->assertSee('Metode verifikasi')->assertSee('role="switch"', false);
        $this->actingAs($admin)->put('/admin/profil-instansi', $data)->assertSessionHasNoErrors();
        $this->assertFalse($settings->fresh()->verify_face);
        $this->assertTrue($settings->fresh()->verify_geolocation);
        $this->actingAs($admin)->put('/admin/profil-instansi', ['name' => 'RSUD Baru'])->assertSessionHasNoErrors();
        $this->assertFalse($settings->fresh()->verify_face);
        $this->actingAs($admin)->put('/admin/profil-instansi', ['name' => 'RSUD', 'verify_face' => 'invalid'])->assertSessionHasErrors('verify_face');
    }

    public function test_employee_without_assigned_shift_can_select_a_shift_without_a_camera(): void
    {
        $this->noVerification();
        $user = $this->employee();
        $shift = $user->shift;
        $user->update(['shift_id' => null]);
        $other = EmployeeCategory::create(['name' => 'Kategori lain']);
        $foreignShift = Shift::create(['name' => 'Shift Terlarang', 'start_time' => '09:00', 'end_time' => '17:00', 'employee_category_id' => $other->id]);
        $this->actingAs($user)->get('/presensi')->assertOk()->assertViewIs('attendance.create')
            ->assertSee('Pilih shift kerja')->assertSee($shift->name)->assertDontSee($foreignShift->name)
            ->assertDontSee('id="camera"', false)->assertDontSee('Buka Kamera HP')
            ->assertDontSee('js/face-api.min.js')->assertDontSee('name="photo"', false)
            ->assertDontSee('face-status-card')->assertDontSee('location-card');
        $this->actingAs($user)->post('/presensi', ['shift_id' => $shift->id])->assertRedirect('/dashboard');
        $attendance = Attendance::firstOrFail();
        $this->assertSame($shift->id, $attendance->shift_id);
        $this->assertNull($attendance->check_in_photo);
        $this->assertNull($attendance->check_in_face_score);
        $this->assertNull($user->fresh()->shift_id);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_face_off_hides_photo_prompts_and_enrollment_including_pending_requests(): void
    {
        $this->noVerification();
        $user = $this->employee();
        FacePhotoRequest::create(['user_id' => $user->id, 'photo_path' => 'face-requests/old.jpg', 'status' => 'pending']);
        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertDontSee('Ajukan foto wajah')->assertDontSee('Foto wajah menunggu validasi');
        $this->actingAs($user)->get('/profil')->assertOk()
            ->assertDontSee('Pengajuan foto wajah')->assertDontSee('Menunggu validasi administrator')
            ->assertDontSee('id="profile-camera"', false)->assertDontSee('js/face-api.min.js')
            ->assertSee('Ganti kata sandi');
        $this->actingAs($user)->put('/profil/foto', ['photo' => $this->photo()])->assertRedirect('/profil');
        $this->assertDatabaseCount('face_photo_requests', 1);
    }

    public function test_face_off_does_not_require_or_store_photo_but_location_remains_required(): void
    {
        InstitutionSetting::current()->update(['verify_face' => false]);
        $user = $this->employee();
        $data = ['shift_id' => $user->shift_id, 'latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 10, 'location_source' => 'gps'];
        $this->actingAs($user)->post('/presensi', ['shift_id' => $user->shift_id])->assertSessionHasErrors(['latitude', 'longitude']);
        $this->actingAs($user)->post('/presensi', array_replace($data, ['latitude' => 0]))->assertSessionHasErrors('location');
        $this->actingAs($user)->post('/presensi', $data + ['photo' => $this->photo(), 'face_score' => 100, 'face_distance' => 0])->assertRedirect('/dashboard');
        $attendance = Attendance::firstOrFail();
        $this->assertNull($attendance->check_in_photo);
        $this->assertNull($attendance->check_in_face_score);
        $this->assertNull($attendance->check_in_face_distance);
        $this->assertSame('gps', $attendance->check_in_location_source);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_location_off_still_enforces_face_verification_and_approved_reference(): void
    {
        InstitutionSetting::current()->update(['verify_geolocation' => false]);
        $user = $this->employee(true);
        $this->actingAs($user)->post('/presensi', ['shift_id' => $user->shift_id])->assertSessionHasErrors(['photo', 'face_distance', 'face_score']);
        $this->actingAs($user)->post('/presensi', [
            'shift_id' => $user->shift_id, 'photo' => $this->photo(), 'face_distance' => .8, 'face_score' => 20,
        ])->assertSessionHasErrors(['face_distance', 'face_score']);
        $this->actingAs($user)->post('/presensi', [
            'shift_id' => $user->shift_id, 'photo' => $this->photo(), 'face_distance' => .3, 'face_score' => 70,
            'latitude' => 80, 'longitude' => 80, 'location_source' => 'gps',
        ])->assertRedirect('/dashboard');
        $attendance = Attendance::firstOrFail();
        $this->assertSame('disabled', $attendance->check_in_location_source);
        $this->assertNull($attendance->check_in_latitude);
        $this->assertNull($attendance->check_in_longitude);
        $this->assertNull($attendance->check_in_distance);
        $this->assertEquals(70, $attendance->check_in_face_score);
        Storage::disk('public')->assertExists($attendance->check_in_photo);
    }

    public function test_shift_choice_is_required_and_restricted_to_employee_category(): void
    {
        $this->noVerification();
        $user = $this->employee();
        $category = EmployeeCategory::create(['name' => 'Kategori lain']);
        $foreign = Shift::create(['name' => 'Lain', 'start_time' => '09:00', 'end_time' => '17:00', 'employee_category_id' => $category->id]);
        foreach ([[], ['shift_id' => $foreign->id], ['shift_id' => 999999]] as $data) {
            $this->actingAs($user)->post('/presensi', $data)->assertSessionHasErrors('shift_id');
        }
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_selected_shift_controls_lateness_and_is_locked_until_checkout(): void
    {
        $this->noVerification();
        $this->travelTo(now()->setTime(10, 12));
        $user = $this->employee();
        $original = $user->shift_id;
        $selected = Shift::create(['name' => 'Pilihan', 'start_time' => '10:00:00', 'end_time' => '18:00:00', 'late_tolerance_minutes' => 5, 'employee_category_id' => $user->employee_category_id]);
        $this->actingAs($user)->post('/presensi', ['shift_id' => $selected->id])->assertRedirect('/dashboard');
        $attendance = Attendance::firstOrFail();
        $this->assertSame($selected->id, $attendance->shift_id);
        $this->assertSame(12, $attendance->late_minutes);
        $this->assertSame('late', $attendance->status);
        $this->assertSame($original, $user->fresh()->shift_id);
        $this->actingAs($user)->get('/presensi')->assertOk()->assertSee('Dikunci sejak presensi masuk')
            ->assertDontSee('id="attendance-shift"', false)->assertSee($selected->name);
        $this->actingAs($user)->post('/presensi', ['shift_id' => $original])->assertSessionHasErrors('shift_id');
        $this->assertNull($attendance->fresh()->check_out_at);
        $user->update(['employee_category_id' => null, 'shift_id' => null]);
        $this->actingAs($user)->post('/presensi', [])->assertRedirect('/dashboard');
        $this->assertNotNull($attendance->fresh()->check_out_at);
        $this->assertSame($selected->id, $attendance->fresh()->shift_id);
        $this->assertNull($attendance->fresh()->check_out_photo);
        $this->actingAs($user)->get('/presensi')->assertRedirect('/dashboard');
    }

    public function test_overnight_checkout_uses_the_original_shift_and_attendance_date(): void
    {
        $this->noVerification();
        $this->travelTo(now()->setTime(21, 0));
        $user = $this->employee();
        $night = Shift::where('name', 'Malam')->firstOrFail();
        $this->actingAs($user)->post('/presensi', ['shift_id' => $night->id])->assertRedirect('/dashboard');
        $attendance = Attendance::firstOrFail();
        $this->travelTo(now()->addDay()->setTime(7, 0));
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Presensi Pulang')->assertSee('Malam');
        $this->actingAs($user)->get('/presensi')->assertOk()->assertSee('Dikunci sejak presensi masuk')->assertSee('Malam');
        $this->actingAs($user)->post('/presensi', [])->assertRedirect('/dashboard');
        $this->assertDatabaseCount('attendances', 1);
        $this->assertNotNull($attendance->fresh()->check_out_at);
        $this->assertSame($night->id, $attendance->fresh()->shift_id);
    }

    public function test_missing_office_or_available_shifts_shows_clear_setup_guidance(): void
    {
        $this->noVerification();
        $user = $this->employee();
        $user->update(['office_id' => null]);
        $this->actingAs($user)->get('/presensi')->assertOk()->assertViewIs('attendance.setup')
            ->assertSee('Lokasi kerja Anda belum ditetapkan.')->assertDontSee('Foto referensi wajah');
        $this->actingAs($user)->post('/presensi', ['shift_id' => $user->shift_id])->assertSessionHasErrors('location');
        $category = EmployeeCategory::create(['name' => 'Tanpa shift']);
        $user->update(['office_id' => Office::firstOrFail()->id, 'employee_category_id' => $category->id, 'shift_id' => null]);
        $this->actingAs($user)->get('/presensi')->assertOk()->assertViewIs('attendance.setup')
            ->assertSee('Belum ada pilihan shift yang sesuai');
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Periksa pengaturan presensi');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_reenabled_verification_cannot_be_disabled_by_client_flags(): void
    {
        $this->noVerification();
        $user = $this->employee();
        $this->actingAs($user)->get('/presensi')->assertOk();
        InstitutionSetting::current()->update(['verify_face' => true, 'verify_geolocation' => true]);
        $this->actingAs($user)->post('/presensi', ['shift_id' => $user->shift_id, 'verify_face' => false, 'verify_geolocation' => false])
            ->assertSessionHasErrors(['photo', 'face_distance', 'face_score', 'latitude', 'longitude']);
        $this->actingAs($user)->get('/presensi')->assertRedirect('/profil');
        $this->assertDatabaseCount('attendances', 0);
    }
}
