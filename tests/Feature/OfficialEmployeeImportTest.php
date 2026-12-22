<?php

namespace Tests\Feature;

use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\User;
use App\Services\LocalDatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class OfficialEmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['employees.official_only' => true]);
        Storage::fake('local');
        Office::create(['name' => 'RSUD', 'latitude' => 1, 'longitude' => 104]);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function source(bool $duplicate = false): string
    {
        $path = tempnam(sys_get_temp_dir(), 'official-');
        $this->files[] = $path;
        $rows = [
            ['D' => 'DAFTAR RESMI'],
            ['A' => 'NO', 'C' => 'NO.REG', 'D' => 'NAMA', 'E' => 'NIK', 'I' => 'JABATAN'],
            ['A' => '1', 'C' => '001', 'D' => 'Dokter Uji', 'E' => "'1234567890123456", 'G' => '15 November 1968', 'I' => 'Dokter Spesialis Kandungan dan Kebidanan', 'J' => '44834', 'K' => '25000000'],
            ['A' => '2', 'C' => '002', 'D' => 'Perawat Uji', 'E' => $duplicate ? '1234567890123456' : '123456789012345', 'I' => 'Perawat', 'K' => '4000000'],
            ['D' => 'TOTAL = 2'],
        ];
        $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($rows as $index => $row) {
            $number = $index + 1;
            $xml .= '<row r="'.$number.'">';
            foreach ($row as $column => $value) {
                $xml .= '<c r="'.$column.$number.'" t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1).'</t></is></c>';
            }
            $xml .= '</row>';
        }
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="PEGAWAI BLUD 2026" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="/xl/worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
        $zip->close();

        return $path;
    }

    public function test_replace_backs_up_old_data_preserves_admin_and_imports_official_identities(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $adminBefore = $admin->fresh()->getRawOriginal();
        $old = User::factory()->create();
        $path = $this->source();
        $this->artisan('employees:import-xlsx', ['path' => $path, '--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseHas('users', ['id' => $old->id]);
        $this->assertDatabaseCount('pegawai', 0);
        $this->artisan('employees:import-xlsx', ['path' => $path, '--replace' => true])->assertSuccessful();
        $this->assertDatabaseMissing('users', ['id' => $old->id]);
        $this->assertSame($adminBefore, $admin->fresh()->getRawOriginal());
        $this->assertDatabaseCount('pegawai', 2);
        $doctor = User::where('employee_id', '1234567890123456')->firstOrFail();
        $this->assertTrue(Hash::check('presensi', $doctor->password));
        $this->assertTrue($doctor->uses_default_password);
        $this->assertNull($doctor->shift_id);
        $this->assertSame('Dokter', $doctor->employeeCategory->name);
        $this->assertSame('001', $doctor->pegawai->no_reg);
        $this->assertSame('1968-11-15', $doctor->pegawai->tanggal_lahir->toDateString());
        $invalid = User::whereHas('pegawai', fn ($query) => $query->where('ktp_valid', false))->firstOrFail();
        $this->assertSame('123456789012345', $invalid->employee_id);
        $this->assertSame('active', $invalid->account_status);
        $this->assertFalse($invalid->pegawai->ktp_valid);
        $files = Storage::disk('local')->allFiles('backups');
        $this->assertCount(1, $files);
        $backup = json_decode(Storage::disk('local')->get($files[0]), true);
        $this->assertContains($old->id, array_column($backup['tables']['users']['rows'], 'id'));
        $this->actingAs($admin)->get('/admin/pegawai')->assertOk()->assertSee('Perawat Uji')->assertSee('KTP perlu dikoreksi');
        $this->actingAs($admin)->get('/admin/pengaturan-shift')->assertOk()->assertSee('Pemetaan jabatan');
    }

    public function test_duplicate_source_and_failed_backup_leave_old_accounts_untouched(): void
    {
        $old = User::factory()->create();
        $this->artisan('employees:import-xlsx', ['path' => $this->source(true), '--replace' => true])->assertFailed();
        $this->assertDatabaseHas('users', ['id' => $old->id]);
        $this->mock(LocalDatabaseBackup::class)->shouldReceive('create')->once()->andThrow(new \RuntimeException('Backup gagal'));
        $this->artisan('employees:import-xlsx', ['path' => $this->source(), '--replace' => true])->assertFailed();
        $this->assertDatabaseHas('users', ['id' => $old->id]);
        $this->assertDatabaseCount('pegawai', 0);
    }

    public function test_login_password_notice_and_change_work_without_forcing_password_change(): void
    {
        $this->artisan('employees:import-xlsx', ['path' => $this->source()])->assertSuccessful();
        $doctor = User::where('employee_id', '1234567890123456')->firstOrFail();
        $this->post('/login', ['login' => $doctor->employee_id, 'password' => 'presensi'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Anda masih menggunakan kata sandi awal');
        $this->put('/profil/password', ['current_password' => 'presensi', 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])->assertSessionHasNoErrors();
        $this->assertFalse($doctor->fresh()->uses_default_password);
        $this->assertTrue(Hash::check('Baru12345', $doctor->fresh()->password));
        $this->get('/dashboard')->assertDontSee('Anda masih menggunakan kata sandi awal');
        $this->put('/keamanan-akun/kredensial', ['employee_id' => '9999999999999999', 'current_password' => 'Baru12345'])->assertSessionHasErrors('employee_id');
    }

    public function test_admin_can_correct_invalid_ktp_and_update_job_mapping(): void
    {
        $this->artisan('employees:import-xlsx', ['path' => $this->source()])->assertSuccessful();
        $admin = User::factory()->create(['is_admin' => true]);
        $invalid = User::whereHas('pegawai', fn ($query) => $query->where('ktp_valid', false))->firstOrFail();
        $this->actingAs($admin)->put(route('admin.employees.update', $invalid), [
            'name' => $invalid->name, 'employee_id' => '2222222222222222', 'email' => $invalid->email,
            'position' => $invalid->position, 'department' => $invalid->department,
            'employee_category_id' => $invalid->employee_category_id, 'office_id' => $invalid->office_id,
            'shift_id' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame('active', $invalid->fresh()->account_status);
        $this->assertSame('2222222222222222', $invalid->fresh()->pegawai->no_ktp);
        $mapping = DB::table('jabatan_kelompok')->where('jabatan', 'Perawat')->first();
        $category = EmployeeCategory::create(['name' => 'Perawat Khusus']);
        $this->put(route('admin.shifts.mappings.update'), ['mappings' => [$mapping->id => $category->id]])->assertSessionHasNoErrors();
        $this->assertEquals($category->id, $invalid->fresh()->employee_category_id);
        $this->assertEquals($category->id, $invalid->fresh()->pegawai->employee_category_id);
    }

    public function test_nonstandard_ktp_can_login_while_remaining_flagged_for_admin_correction(): void
    {
        $this->artisan('employees:import-xlsx', ['path' => $this->source()])->assertSuccessful();
        $invalid = User::whereHas('pegawai', fn ($query) => $query->where('ktp_valid', false))->firstOrFail();
        foreach (['123456789012345', '12345678901234567'] as $username) {
            $invalid->pegawai->update(['no_ktp' => $username]);
            $invalid->update(['employee_id' => $username]);
            $this->post('/login', ['login' => $username, 'password' => 'presensi'])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($invalid);
            $this->get('/dashboard')->assertOk();
            $this->assertFalse($invalid->fresh()->pegawai->ktp_valid);
            $this->post('/logout')->assertRedirect('/');
        }
    }

    public function test_official_mode_blocks_self_registration_and_unlinked_accounts(): void
    {
        $this->get('/registrasi-pegawai')->assertForbidden();
        $this->post('/registrasi-pegawai', [])->assertForbidden();
        User::factory()->create(['employee_id' => 'OLD', 'password' => 'password']);
        $this->post('/login', ['login' => 'OLD', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
