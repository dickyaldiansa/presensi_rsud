<?php

namespace Tests\Feature;

use App\Models\EmployeeCategory;
use App\Models\FacePhotoRequest;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available(): void
    {
        config(['app.demo_mode' => false]);

        $this->get('/')->assertOk()->assertSee('Lupa kata sandi?')->assertDontSee('demo12345');
    }

    public function test_demo_accounts_are_displayed_when_demo_mode_is_enabled(): void
    {
        config(['app.demo_mode' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Akun Demo Payroll & Presensi', false)
            ->assertSee('admin@demo.test')
            ->assertSee('andi@demo.test')
            ->assertSee('demo12345');
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/lupa-kata-sandi', ['email' => $user->email])->assertSessionHas('success');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_employee_must_login_to_open_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/');
    }

    public function test_employee_can_login_with_nik(): void
    {
        $user = User::factory()->create(['employee_id' => 'D0000002', 'password' => 'password']);
        $this->post('/login', ['login' => 'D0000002', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_only_administrator_can_open_attendance_report(): void
    {
        $employee = User::factory()->create(['is_admin' => false]);
        $this->actingAs($employee)->get('/admin/laporan-presensi')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Tren kehadiran')->assertDontSee('Ambil Presensi');
        $this->actingAs($admin)->get('/presensi')->assertForbidden();
        $this->actingAs($admin)->get('/admin/laporan-presensi')->assertOk()->assertSee('Filter laporan');
        $this->actingAs($admin)->get('/admin/laporan-presensi/csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_administrator_can_update_employee_data(): void
    {
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
        $shift = Shift::where('name', 'Pagi')->first();
        $category = EmployeeCategory::where('name', 'Pegawai')->firstOrFail();
        $admin = User::factory()->create(['is_admin' => true]);
        $employee = User::factory()->create(['is_admin' => false, 'employee_id' => 'PGW-EDIT', 'employee_category_id' => $category->id, 'office_id' => $office->id, 'shift_id' => $shift->id]);

        $this->actingAs($admin)->put('/admin/pegawai/'.$employee->id, [
            'name' => 'Nama Diperbarui', 'employee_id' => $employee->employee_id, 'email' => $employee->email,
            'department' => 'Keuangan', 'position' => 'Staf Senior', 'employee_category_id' => $category->id, 'office_id' => $office->id, 'shift_id' => $shift->id,
            'password' => '', 'password_confirmation' => '',
        ])->assertRedirect('/admin/pegawai');
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'name' => 'Nama Diperbarui', 'department' => 'Keuangan']);
    }

    public function test_administrator_can_update_gps_coordinates_and_radius(): void
    {
        $office = Office::create(['name' => 'Lokasi Lama', 'address' => 'Alamat lama', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
        $admin = User::factory()->create(['is_admin' => true]);
        $employee = User::factory()->create(['is_admin' => false]);

        $this->actingAs($employee)->get('/admin/pengaturan-lokasi')->assertForbidden();
        $this->actingAs($admin)->get('/admin/pengaturan-lokasi')->assertOk()->assertSee('Koordinat dan radius lokasi kerja');
        $this->actingAs($admin)->get('/uji-perangkat')->assertOk()->assertSee('Uji kamera dan GPS');
        $this->actingAs($admin)->put('/admin/pengaturan-lokasi/'.$office->id, [
            'name' => 'Kantor Utama', 'address' => 'Batam', 'latitude' => 1.04398,
            'longitude' => 103.97982, 'radius_meters' => 250, 'is_active' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('offices', ['id' => $office->id, 'name' => 'Kantor Utama', 'radius_meters' => 250]);
    }

    public function test_administrator_can_update_shift_hours(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $shifts = Shift::whereIn('name', ['Pagi', 'Siang', 'Malam'])->get();
        $payload = $shifts->mapWithKeys(fn ($shift) => [$shift->id => [
            'name' => $shift->name,
            'employee_category_id' => $shift->employee_category_id,
            'start_time' => $shift->name === 'Pagi' ? '06:30' : substr($shift->start_time, 0, 5),
            'end_time' => substr($shift->end_time, 0, 5), 'late_tolerance_minutes' => 10,
        ]])->all();

        $this->actingAs($admin)->get('/admin/pengaturan-shift')->assertOk()->assertSee('Kelola shift dan jam kerja');
        $this->actingAs($admin)->put('/admin/pengaturan-shift', ['shifts' => $payload])
            ->assertRedirect('/admin/pengaturan-shift');
        $this->assertDatabaseHas('shifts', ['name' => 'Pagi', 'start_time' => '06:30', 'late_tolerance_minutes' => 10]);
    }

    public function test_administrator_can_add_and_rename_unused_shift(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = EmployeeCategory::where('name', 'Perawat')->firstOrFail();
        $this->actingAs($admin)->post('/admin/pengaturan-shift', [
            'employee_category_id' => $category->id, 'name' => 'Tengah', 'start_time' => '10:00', 'end_time' => '18:00', 'late_tolerance_minutes' => 7,
        ])->assertRedirect('/admin/pengaturan-shift');
        $shift = Shift::where('name', 'Tengah')->firstOrFail();

        $payload = Shift::all()->mapWithKeys(fn ($item) => [$item->id => [
            'name' => $item->id === $shift->id ? 'Middle' : $item->name,
            'employee_category_id' => $item->employee_category_id,
            'start_time' => substr($item->start_time, 0, 5), 'end_time' => substr($item->end_time, 0, 5),
            'late_tolerance_minutes' => $item->late_tolerance_minutes,
        ]])->all();
        $this->actingAs($admin)->put('/admin/pengaturan-shift', ['shifts' => $payload])->assertRedirect('/admin/pengaturan-shift');
        $this->assertDatabaseHas('shifts', ['id' => $shift->id, 'name' => 'Middle']);
        $this->actingAs($admin)->delete('/admin/pengaturan-shift/'.$shift->id)->assertRedirect('/admin/pengaturan-shift');
        $this->assertDatabaseMissing('shifts', ['id' => $shift->id]);
    }

    public function test_same_shift_name_is_allowed_for_different_employee_categories(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $nurseCategory = EmployeeCategory::where('name', 'Perawat')->firstOrFail();

        $this->actingAs($admin)->post('/admin/pengaturan-shift', [
            'employee_category_id' => $nurseCategory->id, 'name' => 'Pagi',
            'start_time' => '07:30', 'end_time' => '14:30', 'late_tolerance_minutes' => 5,
        ])->assertRedirect('/admin/pengaturan-shift');

        $this->assertDatabaseHas('shifts', ['employee_category_id' => $nurseCategory->id, 'name' => 'Pagi']);
        $this->assertSame(2, Shift::where('name', 'Pagi')->count());
    }

    public function test_authenticated_employee_can_open_attendance_page(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/test.jpg', 'profile-photo');
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $user = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'avatar' => 'profiles/test.jpg', 'profile_photo_verified_at' => now()]);
        $this->actingAs($user)->get('/presensi')->assertOk()->assertSee('Ambil foto langsung')->assertSee('Buka Kamera HP');
        $this->actingAs($user)->get('/uji-perangkat')->assertOk()->assertSee('Uji kamera dan GPS')->assertSee('Insecure origins treated as secure');
    }

    public function test_employee_without_profile_photo_is_sent_to_profile_page(): void
    {
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $user = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'avatar' => null]);

        $this->actingAs($user)->get('/presensi')->assertRedirect('/profil');
        $this->actingAs($user)->get('/profil')->assertOk()->assertSee('Pengajuan foto wajah')->assertSee('Buka Kamera HP');
    }

    public function test_employee_can_check_in_inside_office_radius(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/test.jpg', 'profile-photo');
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 150]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $user = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'avatar' => 'profiles/test.jpg', 'profile_photo_verified_at' => now()]);
        $photo = 'data:image/jpeg;base64,'.base64_encode('fake-jpeg-content');

        $this->actingAs($user)->post('/presensi', [
            'shift_id' => $user->shift_id,
            'latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 10, 'location_source' => 'gps', 'photo' => $photo, 'face_distance' => .31, 'face_score' => 69,
        ])->assertRedirect('/dashboard')->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', ['user_id' => $user->id, 'check_in_distance' => 0]);
    }

    public function test_employee_cannot_check_in_outside_office_radius(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/test.jpg', 'profile-photo');
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $user = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'avatar' => 'profiles/test.jpg', 'profile_photo_verified_at' => now()]);

        $this->actingAs($user)->from('/presensi')->post('/presensi', [
            'shift_id' => $user->shift_id,
            'latitude' => -6.25, 'longitude' => 106.85, 'accuracy' => 10, 'location_source' => 'gps',
            'photo' => 'data:image/jpeg;base64,'.base64_encode('fake-jpeg-content'),
            'face_distance' => .31, 'face_score' => 69,
        ])->assertRedirect('/presensi')->assertSessionHasErrors('location');
    }

    public function test_employee_cannot_submit_inaccurate_gps_position(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/test.jpg', 'profile-photo');
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 250]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $user = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'avatar' => 'profiles/test.jpg', 'profile_photo_verified_at' => now()]);

        $this->actingAs($user)->post('/presensi', [
            'shift_id' => $user->shift_id,
            'latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 50000, 'location_source' => 'gps',
            'photo' => 'data:image/jpeg;base64,'.base64_encode('fake-jpeg-content'),
            'face_distance' => .31, 'face_score' => 69,
        ])->assertSessionHasErrors(['accuracy' => 'Akurasi GPS harus 150 meter atau lebih baik. Aktifkan GPS presisi tinggi dan tunggu hingga lokasi stabil.']);
    }

    public function test_http_office_network_can_be_used_as_location_fallback(): void
    {
        config(['attendance.allow_http_office_network' => true, 'attendance.office_networks' => ['192.168.4.0/24']]);
        Storage::fake('public');
        Storage::disk('public')->put('profiles/test.jpg', 'profile-photo');
        $office = Office::create(['name' => 'Kantor', 'latitude' => 1.050267, 'longitude' => 103.96645, 'radius_meters' => 300]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $user = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'avatar' => 'profiles/test.jpg', 'profile_photo_verified_at' => now()]);

        $this->actingAs($user)->withServerVariables(['REMOTE_ADDR' => '192.168.4.25'])
            ->get('/presensi/verifikasi-jaringan')->assertOk()->assertJson(['allowed' => true]);
        $this->actingAs($user)->withServerVariables(['REMOTE_ADDR' => '192.168.4.25'])->post('/presensi', [
            'shift_id' => $user->shift_id,
            'latitude' => 0, 'longitude' => 0, 'location_source' => 'office_network',
            'photo' => 'data:image/jpeg;base64,'.base64_encode('fake-jpeg-content'),
            'face_distance' => .31, 'face_score' => 69,
        ])->assertRedirect('/dashboard')->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', ['user_id' => $user->id, 'check_in_location_source' => 'office_network', 'check_in_distance' => 0]);
    }

    public function test_administrator_can_approve_face_photo_request(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('face-requests/new.jpg', 'new-photo');
        $employee = User::factory()->create(['is_admin' => false, 'avatar' => null, 'profile_photo_verified_at' => null]);
        $admin = User::factory()->create(['is_admin' => true]);
        $photoRequest = FacePhotoRequest::create(['user_id' => $employee->id, 'photo_path' => 'face-requests/new.jpg', 'status' => 'pending']);

        $this->actingAs($admin)->put('/admin/foto-wajah/'.$photoRequest->id.'/setujui')
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('face_photo_requests', ['id' => $photoRequest->id, 'status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'avatar' => 'face-requests/new.jpg']);
        $this->assertNotNull($employee->fresh()->profile_photo_verified_at);
    }

    public function test_pending_face_photo_cannot_be_used_for_attendance(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('face-requests/pending.jpg', 'pending-photo');
        $office = Office::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $employee = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'avatar' => null, 'profile_photo_verified_at' => null]);
        FacePhotoRequest::create(['user_id' => $employee->id, 'photo_path' => 'face-requests/pending.jpg', 'status' => 'pending']);

        $this->actingAs($employee)->get('/presensi')->assertRedirect('/profil')->assertSessionHasErrors('photo');
    }

    public function test_employee_can_submit_leave_and_administrator_can_approve_it(): void
    {
        $employee = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($employee)->post('/cuti-izin', [
            'type' => 'leave', 'leave_category' => 'annual', 'start_date' => '2026-07-20', 'end_date' => '2026-07-22',
            'reason' => 'Keperluan keluarga yang sudah direncanakan.',
            'contact_phone' => '081234567890', 'address_during_leave' => 'Batam',
        ])->assertRedirect()->assertSessionHas('success');

        $leaveRequest = LeaveRequest::where('user_id', $employee->id)->firstOrFail();
        $this->assertSame('pending', $leaveRequest->status);
        $this->actingAs($admin)->get('/admin/cuti-izin')->assertOk()->assertSee($employee->name);
        $this->actingAs($admin)->put('/admin/cuti-izin/'.$leaveRequest->id.'/setujui')->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('leave_requests', ['id' => $leaveRequest->id, 'status' => 'approved', 'reviewed_by' => $admin->id]);
    }

    public function test_permission_request_requires_supporting_document(): void
    {
        $employee = User::factory()->create(['is_admin' => false]);

        $this->actingAs($employee)->post('/cuti-izin', [
            'type' => 'permission', 'start_date' => '2026-07-20', 'end_date' => '2026-07-20',
            'reason' => 'Tidak dapat masuk karena pemeriksaan kesehatan.',
            'contact_phone' => '081234567890',
        ])->assertSessionHasErrors('attachment');
    }

    public function test_employee_and_administrator_can_exchange_messages(): void
    {
        $employee = User::factory()->create(['is_admin' => false, 'name' => 'Pegawai Pesan']);
        $admin = User::factory()->create(['is_admin' => true, 'name' => 'Administrator Pesan']);

        $this->actingAs($employee)->post('/pesan', [
            'subject' => 'Pertanyaan jadwal',
            'body' => 'Mohon konfirmasi jadwal kerja saya.',
        ])->assertRedirect()->assertSessionHas('success');

        $message = Message::where('sender_id', $employee->id)->firstOrFail();
        $this->assertSame($admin->id, $message->recipient_id);
        $this->assertNull($message->read_at);

        $this->actingAs($admin)->get('/pesan')
            ->assertOk()
            ->assertSee('Pertanyaan jadwal')
            ->assertSee('Mohon konfirmasi jadwal kerja saya.');
        $this->assertNotNull($message->fresh()->read_at);

        $this->actingAs($admin)->post('/pesan', [
            'recipient_id' => $employee->id,
            'subject' => 'Konfirmasi jadwal',
            'body' => 'Jadwal kerja sudah dikonfirmasi.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($employee)->get('/pesan')
            ->assertOk()
            ->assertSee('Konfirmasi jadwal')
            ->assertSee('Jadwal kerja sudah dikonfirmasi.');
    }

    public function test_administrator_dashboard_shows_pending_update_notifications(): void
    {
        $employee = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);
        FacePhotoRequest::create([
            'user_id' => $employee->id,
            'photo_path' => 'face-requests/pending.jpg',
            'status' => 'pending',
        ]);
        LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => 'leave',
            'start_date' => '2026-07-20',
            'end_date' => '2026-07-21',
            'reason' => 'Keperluan keluarga.',
            'status' => 'pending',
        ]);
        LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => 'permission',
            'start_date' => '2026-07-22',
            'end_date' => '2026-07-22',
            'reason' => 'Pemeriksaan kesehatan.',
            'attachment_path' => 'permissions/surat.pdf',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Foto wajah menunggu')
            ->assertSee('1 pengajuan')
            ->assertSee('Pengajuan cuti')
            ->assertSee('Surat izin');
    }

    public function test_administrator_can_search_recipients_and_send_message_to_all_employees(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $firstEmployee = User::factory()->create([
            'is_admin' => false,
            'name' => 'Budi Perawat',
            'employee_id' => 'PRW-101',
            'department' => 'Rawat Inap',
        ]);
        $secondEmployee = User::factory()->create([
            'is_admin' => false,
            'name' => 'Siti Farmasi',
            'employee_id' => 'FRM-202',
            'department' => 'Farmasi',
        ]);

        $this->actingAs($admin)->get('/pesan')
            ->assertOk()
            ->assertSee('Ketik nama, NIK, unit, atau jabatan')
            ->assertSee('Semua pegawai')
            ->assertSee('2 orang akan menerima pesan')
            ->assertSee('Budi Perawat')
            ->assertSee('Siti Farmasi');

        $this->actingAs($admin)->post('/pesan', [
            'recipient_id' => 'all',
            'subject' => 'Pengumuman instansi',
            'body' => 'Harap membaca pengumuman terbaru.',
        ])->assertRedirect()->assertSessionHas('success', 'Pesan berhasil dikirim ke 2 pegawai.');

        $this->assertDatabaseHas('messages', [
            'sender_id' => $admin->id,
            'recipient_id' => $firstEmployee->id,
            'subject' => 'Pengumuman instansi',
        ]);
        $this->assertDatabaseHas('messages', [
            'sender_id' => $admin->id,
            'recipient_id' => $secondEmployee->id,
            'subject' => 'Pengumuman instansi',
        ]);
        $this->assertSame(2, Message::where('subject', 'Pengumuman instansi')->count());
    }

    public function test_employee_can_change_password_from_profile(): void
    {
        $employee = User::factory()->create(['password' => 'password123']);

        $this->actingAs($employee)->put('/profil/password', [
            'current_password' => 'password123',
            'password' => 'password456',
            'password_confirmation' => 'password456',
        ])->assertRedirect('/profil')->assertSessionHas('success', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('password456', $employee->fresh()->password));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_employee_must_provide_correct_current_password(): void
    {
        $employee = User::factory()->create(['password' => 'password123']);

        $this->actingAs($employee)->put('/profil/password', [
            'current_password' => 'salah123',
            'password' => 'password456',
            'password_confirmation' => 'password456',
        ])->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);

        $this->assertTrue(Hash::check('password123', $employee->fresh()->password));
    }

    public function test_employee_can_change_login_id_and_password_from_security_page(): void
    {
        $employee = User::factory()->create([
            'employee_id' => 'NIK-LAMA',
            'password' => 'password123',
        ]);

        $this->actingAs($employee)->put('/keamanan-akun/kredensial', [
            'employee_id' => 'NIK-BARU',
            'current_password' => 'password123',
            'password' => 'rahasia456',
            'password_confirmation' => 'rahasia456',
        ])->assertRedirect()->assertSessionHas('success', 'ID pegawai dan kata sandi berhasil diperbarui.');

        $employee->refresh();
        $this->assertSame('NIK-BARU', $employee->employee_id);
        $this->assertTrue(Hash::check('rahasia456', $employee->password));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_employee_can_change_only_login_id(): void
    {
        $employee = User::factory()->create([
            'employee_id' => 'NIK-LAMA',
            'password' => 'password123',
        ]);

        $this->actingAs($employee)->put('/keamanan-akun/kredensial', [
            'employee_id' => 'NIK-BARU',
            'current_password' => 'password123',
            'password' => null,
            'password_confirmation' => null,
        ])->assertRedirect()->assertSessionHas('success', 'ID pegawai berhasil diperbarui.');

        $employee->refresh();
        $this->assertSame('NIK-BARU', $employee->employee_id);
        $this->assertTrue(Hash::check('password123', $employee->password));
    }

    public function test_credentials_update_requires_current_password_and_unique_employee_id(): void
    {
        User::factory()->create(['employee_id' => 'SUDAH-DIPAKAI']);
        $employee = User::factory()->create([
            'employee_id' => 'NIK-LAMA',
            'password' => 'password123',
        ]);

        $this->actingAs($employee)->put('/keamanan-akun/kredensial', [
            'employee_id' => 'SUDAH-DIPAKAI',
            'current_password' => 'salah123',
        ])->assertSessionHasErrors(['employee_id', 'current_password']);

        $this->assertSame('NIK-LAMA', $employee->fresh()->employee_id);
    }
}
