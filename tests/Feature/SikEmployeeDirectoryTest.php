<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SikEmployeeDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.sik_employee_directory' => true]);
        config(['database.connections.legacy' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('legacy');
        Schema::connection('legacy')->create('barcode', function (Blueprint $table) {
            $table->integer('id');
            $table->string('barcode');
        });
        Schema::connection('legacy')->create('pegawai', function (Blueprint $table) {
            $table->integer('id');
            foreach (['nik', 'nama', 'jbtn', 'departemen', 'stts_aktif'] as $column) {
                $table->string($column);
            }
        });
        Schema::connection('legacy')->create('departemen', function (Blueprint $table) {
            $table->string('dep_id');
            $table->string('nama');
        });
        DB::connection('legacy')->table('departemen')->insert(['dep_id' => 'IT', 'nama' => 'Teknologi Informasi']);
        foreach ([1 => 'AKTIF', 2 => 'AKTIF', 3 => 'KELUAR', 4 => 'AKTIF'] as $id => $status) {
            DB::connection('legacy')->table('pegawai')->insert([
                'id' => $id, 'nik' => 'SIK-'.$id, 'nama' => 'Pegawai SIK '.$id,
                'jbtn' => 'Staf', 'departemen' => 'IT', 'stts_aktif' => $status,
            ]);
        }
        DB::connection('legacy')->table('barcode')->insert([
            ['id' => 1, 'barcode' => 'kode-a'], ['id' => 1, 'barcode' => 'kode-b'],
            ['id' => 2, 'barcode' => 'kode-c'], ['id' => 3, 'barcode' => 'kode-d'],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('legacy');
        parent::tearDown();
    }

    public function test_directory_uses_all_barcode_employees_and_preserves_local_accounts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $account = User::factory()->create(['employee_id' => 'SIK-1', 'name' => 'Nama Lokal']);
        User::factory()->create(['employee_id' => 'LOCAL-1', 'name' => 'Pegawai Lokal Saja']);
        $original = $account->fresh()->getRawOriginal();

        $response = $this->actingAs($admin)->get('/admin/pegawai');
        $response->assertOk()->assertSee('Pegawai SIK 1')->assertSee('Pegawai SIK 2')
            ->assertSee('Pegawai SIK 3')->assertDontSee('Pegawai SIK 4')
            ->assertDontSee('Pegawai Lokal Saja')->assertSee('Belum memiliki akun presensi')
            ->assertSee(route('admin.employees.edit', $account));
        $this->assertSame(3, $response->viewData('employees')->total());
        $this->assertSame($original, $account->fresh()->getRawOriginal());
        $this->assertSame(3, User::count());
        $this->assertSame(4, DB::connection('legacy')->table('barcode')->count());

        $this->actingAs($admin)->get('/admin/pegawai?search=SIK-2')
            ->assertOk()->assertSee('Pegawai SIK 2')->assertDontSee('Pegawai SIK 1');
        $this->actingAs($admin)->get('/admin/pegawai?search=Teknologi')
            ->assertOk()->assertSee('Pegawai SIK 1')->assertSee('Pegawai SIK 2');
    }

    public function test_source_failure_is_visible_without_showing_local_data_as_sik_data(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        User::factory()->create(['name' => 'Pegawai Lokal Saja']);
        Schema::connection('legacy')->drop('barcode');

        $this->actingAs($admin)->get('/admin/pegawai')->assertOk()
            ->assertSee('Data pegawai SIK belum dapat dimuat')
            ->assertDontSee('Pegawai Lokal Saja');
    }

    public function test_rebuild_replaces_employees_and_deletes_photos_but_preserves_admin(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true, 'avatar' => 'face-requests/admin.jpg']);
        $old = User::factory()->create(['employee_id' => 'OLD', 'avatar' => 'face-requests/old.jpg']);
        $adminBefore = $admin->fresh()->getRawOriginal();
        foreach (['face-requests/admin.jpg', 'face-requests/old.jpg', 'face-requests/orphan.jpg', 'attendance/old.jpg', 'institution-logo/logo.png'] as $path) {
            Storage::disk('public')->put($path, 'image');
        }
        DB::table('face_photo_requests')->insert(['user_id' => $old->id, 'photo_path' => 'face-requests/old.jpg']);
        DB::table('payroll_profiles')->insert(['user_id' => $old->id]);
        $officeId = DB::table('offices')->insertGetId([
            'name' => 'Kantor', 'latitude' => 1.05, 'longitude' => 103.96,
        ]);
        DB::table('attendances')->insert([
            'user_id' => $old->id, 'office_id' => $officeId, 'attendance_date' => '2026-12-08',
            'check_in_at' => '2026-12-08 07:00:00', 'check_in_latitude' => 1.05,
            'check_in_longitude' => 103.96, 'check_in_distance' => 0, 'check_in_photo' => 'attendance/old.jpg',
        ]);
        DB::table('sessions')->insert([
            ['id' => 'old-session', 'user_id' => $old->id, 'payload' => 'test', 'last_activity' => time()],
            ['id' => 'admin-session', 'user_id' => $admin->id, 'payload' => 'test', 'last_activity' => time()],
        ]);
        DB::table('password_reset_tokens')->insert(['email' => $old->email, 'token' => 'old-token']);

        $this->artisan('employees:rebuild-from-sik')->assertSuccessful();
        $this->assertDatabaseHas('users', ['id' => $old->id]);
        Storage::disk('public')->assertExists('face-requests/old.jpg');

        $this->artisan('employees:rebuild-from-sik', ['--execute' => true, '--password' => 'NewPassword123!'])->assertSuccessful();
        $this->assertDatabaseMissing('users', ['id' => $old->id]);
        $this->assertSame(3, User::where('is_admin', false)->count());
        $this->assertSame($adminBefore, $admin->fresh()->getRawOriginal());
        $this->assertDatabaseMissing('face_photo_requests', ['user_id' => $old->id]);
        $this->assertDatabaseMissing('attendances', ['user_id' => $old->id]);
        $this->assertDatabaseMissing('payroll_profiles', ['user_id' => $old->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'admin-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $old->email]);
        Storage::disk('public')->assertMissing('face-requests/old.jpg');
        Storage::disk('public')->assertMissing('face-requests/orphan.jpg');
        Storage::disk('public')->assertMissing('attendance/old.jpg');
        Storage::disk('public')->assertExists('face-requests/admin.jpg');
        Storage::disk('public')->assertExists('institution-logo/logo.png');
        $new = User::where('employee_id', 'SIK-3')->firstOrFail();
        $this->assertTrue(Hash::check('NewPassword123!', $new->password));
        $this->assertNull($new->avatar);
        $this->assertNull($new->profile_photo_verified_at);
        $this->assertNull($new->shift_id);
        $this->assertSame(4, DB::connection('legacy')->table('barcode')->count());
        $this->assertSame(4, DB::connection('legacy')->table('pegawai')->count());
    }

    public function test_invalid_source_does_not_delete_local_employees_or_photos(): void
    {
        Storage::fake('public');
        $old = User::factory()->create(['avatar' => 'face-requests/old.jpg']);
        Storage::disk('public')->put('face-requests/old.jpg', 'image');
        DB::connection('legacy')->table('pegawai')->where('id', 2)->update(['nik' => 'SIK-1']);
        $this->artisan('employees:rebuild-from-sik', ['--execute' => true, '--password' => 'NewPassword123!'])->assertFailed();
        $this->assertDatabaseHas('users', ['id' => $old->id]);
        Storage::disk('public')->assertExists('face-requests/old.jpg');
    }
}
