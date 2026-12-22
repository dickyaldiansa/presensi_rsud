<?php

namespace Tests\Feature;

use App\Models\EmployeeCategory;
use App\Models\EmployeeDocument;
use App\Models\Office;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BiodataTest extends TestCase
{
    use RefreshDatabase;

    private array $fixtureFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function employee(): User
    {
        $user = User::factory()->create(['position' => 'Perawat', 'department' => 'Keperawatan']);
        $pegawai = Pegawai::create([
            'nama' => $user->name, 'no_ktp' => str_pad((string) $user->id, 16, '1', STR_PAD_LEFT),
            'ktp_valid' => true, 'tempat_lahir' => 'Batam', 'tanggal_lahir' => '1995-01-15',
            'pendidikan' => 'S1 Keperawatan', 'jabatan' => 'Perawat', 'alamat' => 'Alamat awal Batam',
            'no_hp' => '081234567890', 'email' => 'kontak@example.test',
        ]);
        $user->update(['pegawai_id' => $pegawai->id, 'employee_id' => $pegawai->no_ktp]);

        return $user->fresh();
    }

    private function file(string $name = 'ktp.pdf', ?string $content = null): UploadedFile
    {
        $file = UploadedFile::fake()->createWithContent($name, $content ?? "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
        $this->fixtureFiles[] = $file;

        return new UploadedFile($file->getPathname(), $name, null, UPLOAD_ERR_OK, true);
    }

    private function upload(User $user, string $type = 'ktp', string $title = 'KTP Pegawai'): EmployeeDocument
    {
        $this->actingAs($user)->post(route('biodata.documents.store'), [
            'type' => $type, 'title' => $title, 'document' => $this->file(),
            'user_id' => 999999, 'reviewed_by' => 999999, 'status' => 'pending',
        ])->assertSessionHasNoErrors()->assertRedirect(route('biodata.edit', ['tab' => 'berkas']));

        return $user->employeeDocuments()->latest('id')->firstOrFail();
    }

    public function test_biodata_uses_existing_directory_and_contact_updates_do_not_change_identity_or_login(): void
    {
        $user = $this->employee();
        $before = $user->fresh()->getRawOriginal();
        $this->actingAs($user)->get('/biodata')->assertOk()->assertSee('S1 Keperawatan')->assertSee('Batam');
        $this->put('/biodata', [
            'alamat' => 'Alamat baru di Batam', 'no_hp' => '+62 812-3456-7890', 'email' => 'baru@example.test',
            'nama' => 'Nama Tidak Diizinkan', 'no_ktp' => '9999999999999999', 'tanggal_lahir' => '2000-01-01',
            'employee_id' => 'BERUBAH', 'is_admin' => true, 'pegawai_id' => 999999,
        ])->assertSessionHasNoErrors();
        $pegawai = $user->fresh()->pegawai;
        $this->assertSame('Alamat baru di Batam', $pegawai->alamat);
        $this->assertSame('+62 812-3456-7890', $pegawai->no_hp);
        $this->assertSame('baru@example.test', $pegawai->email);
        $this->assertSame($user->name, $pegawai->nama);
        $this->assertSame('1995-01-15', $pegawai->tanggal_lahir->toDateString());
        $this->assertSame($before, $user->fresh()->getRawOriginal());
        $this->assertDatabaseHas('audit_logs', ['action' => 'employee.biodata_updated']);
        $this->assertDatabaseCount('pegawai', 1);
    }

    public function test_bad_contact_values_are_rejected_and_unlinked_accounts_are_handled_without_creating_employees(): void
    {
        $user = $this->employee();
        $this->actingAs($user)->put('/biodata', ['email' => 'bukan-email', 'no_hp' => 'nomor salah', 'alamat' => str_repeat('a', 2001)])
            ->assertSessionHasErrors(['email', 'no_hp', 'alamat']);
        $this->assertSame('Alamat awal Batam', $user->fresh()->pegawai->alamat);
        $unlinked = User::factory()->create();
        $this->actingAs($unlinked)->get('/biodata')->assertOk()->assertSee('Biodata resmi belum terhubung');
        $this->put('/biodata', ['alamat' => 'Alamat baru'])->assertSessionHasErrors('biodata');
        $this->assertDatabaseCount('pegawai', 1);
    }

    public function test_document_upload_is_immediate_private_and_has_no_approval_step(): void
    {
        $user = $this->employee();
        $this->actingAs($user)->get('/biodata?tab=berkas')->assertOk()->assertSee('Belum Diunggah');
        $document = $this->upload($user);
        $this->assertSame($user->id, $document->user_id);
        $this->assertSame('ktp', $document->type);
        $this->assertSame(1, $document->version);
        Storage::disk('local')->assertExists($document->document_path);
        $this->assertStringStartsWith('employee-documents/'.$user->id.'/', $document->document_path);
        $this->get('/biodata?tab=berkas')->assertOk()->assertSee('Sudah Diunggah')->assertSee('KTP Pegawai')->assertDontSee('Menunggu Verifikasi')->assertDontSee('Setujui Berkas');
        $this->get(route('biodata.documents.show', $document))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('biodata.documents.show', ['employeeDocument' => $document, 'preview' => 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertDatabaseHas('audit_logs', ['action' => 'employee_document.uploaded', 'subject_id' => $document->id]);
    }

    public function test_multiple_education_documents_are_allowed_but_single_ktp_cannot_be_duplicated(): void
    {
        $user = $this->employee();
        $this->upload($user);
        $this->actingAs($user)->post('/biodata/berkas', ['type' => 'ktp', 'document' => $this->file()])->assertSessionHasErrors('type');
        $this->assertCount(1, Storage::disk('local')->allFiles('employee-documents'));
        foreach (['ijazah', 'transkrip', 'lainnya'] as $type) {
            $this->upload($user, $type, $type.' D3');
            $this->upload($user, $type, $type.' S1');
        }
        $this->assertDatabaseCount('employee_documents', 7);
        $this->assertSame(2, $user->employeeDocuments()->where('type', 'ijazah')->count());
        $this->assertSame(6, $user->employeeDocuments()->whereNull('single_slot')->count());
    }

    public function test_replace_switches_document_immediately_and_removes_old_file_after_success(): void
    {
        $user = $this->employee();
        $document = $this->upload($user);
        $oldPath = $document->document_path;
        $this->actingAs($user)->put(route('biodata.documents.replace', $document), [
            'version' => 1, 'title' => 'KTP Terbaru', 'document' => $this->file('ktp-baru.pdf'), 'type' => 'ijazah',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $document->refresh();
        $this->assertSame('KTP Terbaru', $document->title);
        $this->assertSame('ktp', $document->type);
        $this->assertSame(2, $document->version);
        $this->assertNotSame($oldPath, $document->document_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($document->document_path);
        $this->assertDatabaseCount('employee_documents', 1);
        $this->get(route('biodata.documents.show', $document))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=ktp-baru.pdf');
        $this->put(route('biodata.documents.replace', $document), ['version' => 1, 'document' => $this->file()])->assertSessionHasErrors('document');
        $this->assertSame(2, $document->fresh()->version);
        $this->assertCount(1, Storage::disk('local')->allFiles('employee-documents'));
    }

    public function test_pdf_and_real_png_are_allowed_but_spoofed_files_wrong_extensions_and_oversize_are_not(): void
    {
        $user = $this->employee();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aF1cAAAAASUVORK5CYII=');
        $this->actingAs($user)->post('/biodata/berkas', ['type' => 'pas_foto', 'document' => $this->file('foto.png', $png)])->assertSessionHasNoErrors();
        $this->post('/biodata/berkas', ['type' => 'lainnya', 'document' => UploadedFile::fake()->image('foto.jpg')])->assertSessionHasNoErrors();
        foreach ([
            $this->file('palsu.pdf', 'Teks biasa, bukan PDF.'),
            $this->file('bukan-gambar.png'),
            $this->file('dokumen.exe'),
            UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf'),
            UploadedFile::fake()->create('ijazah.doc', 64, 'application/msword'),
        ] as $file) {
            $this->actingAs($user)->post('/biodata/berkas', ['type' => 'lainnya', 'document' => $file])->assertSessionHasErrors('document');
        }
        $this->assertDatabaseCount('employee_documents', 2);
        $this->assertCount(2, Storage::disk('local')->allFiles('employee-documents'));
        $this->post('/biodata/berkas', ['type' => 'unknown', 'document' => $this->file()])->assertSessionHasErrors('type');
        $this->post('/biodata/berkas', ['type' => 'ijazah'])->assertSessionHasErrors('document');
    }

    public function test_other_employees_cannot_view_or_replace_documents_and_admin_has_read_access_only(): void
    {
        $owner = $this->employee();
        $document = $this->upload($owner);
        $other = $this->employee();
        $this->actingAs($other)->get(route('biodata.documents.show', $document))->assertForbidden();
        $this->get(route('biodata.documents.show', ['employeeDocument' => $document, 'preview' => 1]))->assertForbidden();
        $this->put(route('biodata.documents.replace', $document), [])->assertForbidden();
        $this->get(route('admin.employees.biodata', $owner))->assertForbidden();
        $this->get('/biodata?tab=berkas')->assertOk()->assertDontSee('KTP Pegawai');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.employees.biodata', ['employee' => $owner, 'tab' => 'berkas']))
            ->assertOk()->assertSee('KTP Pegawai')->assertSee('Lihat Berkas')->assertDontSee('Ganti Berkas')->assertDontSee('Unggah Berkas');
        $this->get(route('biodata.documents.show', $document))->assertOk();
        $this->get('/biodata')->assertForbidden();
        $this->post('/biodata/berkas', [])->assertForbidden();
        $this->put(route('biodata.documents.replace', $document), [])->assertForbidden();
        $this->get(route('admin.employees.biodata', $admin))->assertNotFound();
    }

    public function test_admin_can_correct_official_birth_details_and_employee_links_are_available(): void
    {
        $employee = $this->employee();
        $category = EmployeeCategory::firstOrCreate(['name' => 'Perawat']);
        $office = Office::create(['name' => 'RSUD', 'latitude' => 1, 'longitude' => 104]);
        $employee->update(['employee_category_id' => $category->id, 'office_id' => $office->id]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/pegawai')->assertOk()->assertSee(route('admin.employees.biodata', $employee));
        $this->get(route('admin.employees.edit', $employee))->assertOk()->assertSee('Tanggal lahir');
        $this->put(route('admin.employees.update', $employee), [
            'name' => $employee->name, 'employee_id' => $employee->employee_id, 'email' => $employee->email,
            'department' => $employee->department, 'position' => $employee->position,
            'employee_category_id' => $category->id, 'office_id' => $office->id, 'shift_id' => '',
            'tempat_lahir' => 'Tanjungpinang', 'tanggal_lahir' => '1994-02-13', 'pendidikan' => 'Profesi Ners',
        ])->assertSessionHasNoErrors();
        $this->assertSame('1994-02-13', $employee->fresh()->pegawai->tanggal_lahir->toDateString());
        $this->assertSame('Profesi Ners', $employee->fresh()->pegawai->pendidikan);
        $this->actingAs($employee)->get('/profil')->assertOk()->assertSee('Buka Biodata');
    }

    public function test_guests_cannot_access_biodata_or_private_documents(): void
    {
        $document = $this->upload($this->employee());
        $this->post('/logout');
        $this->get('/biodata')->assertRedirect(route('login'));
        $this->get(route('biodata.documents.show', $document))->assertRedirect(route('login'));
        $this->post('/biodata/berkas', [])->assertRedirect(route('login'));
    }

    public function test_failed_replacement_preserves_original_document_and_cleans_up_new_file(): void
    {
        $user = $this->employee();
        $document = $this->upload($user);
        $oldPath = $document->document_path;
        EmployeeDocument::updating(fn () => throw new \RuntimeException('Simulasi gagal menyimpan berkas'));
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($user)->put(route('biodata.documents.replace', $document), ['version' => 1, 'document' => $this->file('baru.pdf')]);
            $this->fail('Transaksi seharusnya gagal.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulasi gagal menyimpan berkas', $exception->getMessage());
        } finally {
            EmployeeDocument::flushEventListeners();
        }
        $this->assertSame($oldPath, $document->fresh()->document_path);
        $this->assertSame(1, $document->fresh()->version);
        Storage::disk('local')->assertExists($oldPath);
        $this->assertCount(1, Storage::disk('local')->allFiles('employee-documents'));
    }

    public function test_missing_document_returns_404_and_database_enforces_single_document_slot(): void
    {
        $user = $this->employee();
        $document = $this->upload($user);
        Storage::disk('local')->delete($document->document_path);
        $this->get(route('biodata.documents.show', $document))->assertNotFound();
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('employee_documents')->insert([
            'user_id' => $user->id, 'type' => 'ktp', 'single_slot' => 'ktp', 'title' => 'Duplikat',
            'document_path' => 'dummy.pdf', 'original_name' => 'dummy.pdf', 'mime_type' => 'application/pdf', 'file_size' => 1,
        ]);
    }

    public function test_employee_can_edit_identity_and_use_new_ktp_for_login_with_same_password(): void
    {
        config(['employees.official_only' => true]);
        $user = $this->employee();
        $oldNik = $user->employee_id;
        $password = $user->password;
        $this->actingAs($user)->get('/biodata')->assertOk()->assertSee('Edit Data');
        $this->get('/biodata?edit=1')->assertOk()->assertSee('Simpan Perubahan')->assertSee('name="no_ktp"', false);
        $this->put(route('biodata.identity.update'), [
            'nama' => 'Nama Pegawai Diperbarui', 'no_ktp' => '2171000000000001',
            'tempat_lahir' => 'Tanjungpinang', 'tanggal_lahir' => '1994-02-13', 'pendidikan' => 'Profesi Ners',
        ])->assertSessionHasNoErrors()->assertRedirect(route('biodata.edit'));
        $user->refresh();
        $this->assertSame('Nama Pegawai Diperbarui', $user->name);
        $this->assertSame($user->name, $user->pegawai->nama);
        $this->assertSame('2171000000000001', $user->employee_id);
        $this->assertSame($user->employee_id, $user->pegawai->no_ktp);
        $this->assertTrue($user->pegawai->ktp_valid);
        $this->assertSame('1994-02-13', $user->pegawai->tanggal_lahir->toDateString());
        $this->assertSame('Profesi Ners', $user->pegawai->pendidikan);
        $this->assertSame($password, $user->password);
        $this->assertDatabaseHas('audit_logs', ['action' => 'employee.identity_updated']);
        $this->post('/logout');
        $this->post('/login', ['login' => $oldNik, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => $user->employee_id, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_duplicate_nik_from_another_employee_or_admin_is_rejected_atomically(): void
    {
        $user = $this->employee();
        $other = $this->employee();
        $admin = User::factory()->create(['is_admin' => true, 'employee_id' => '2171000000000099']);
        $beforeUser = $user->fresh()->getRawOriginal();
        $beforePegawai = $user->fresh()->pegawai->getRawOriginal();
        foreach ([$other->employee_id, $admin->employee_id] as $nik) {
            $this->actingAs($user)->from('/biodata?edit=1')->put(route('biodata.identity.update'), [
                '_bio_form' => 'identity', 'nama' => 'Tidak Boleh Tersimpan', 'no_ktp' => $nik,
            ])->assertSessionHasErrors('no_ktp')->assertRedirect('/biodata?edit=1');
            $this->assertSame($beforeUser, $user->fresh()->getRawOriginal());
            $this->assertSame($beforePegawai, $user->fresh()->pegawai->getRawOriginal());
        }
    }

    public function test_identity_edit_preserves_existing_nonstandard_nik_but_new_nik_requires_sixteen_digits(): void
    {
        $user = $this->employee();
        foreach (['123456789012345', '12345678901234567'] as $legacyNik) {
            $user->pegawai->update(['no_ktp' => $legacyNik, 'ktp_valid' => false]);
            $user->update(['employee_id' => $legacyNik]);
            $this->actingAs($user)->put(route('biodata.identity.update'), [
                'nama' => 'Perubahan Nama', 'no_ktp' => $legacyNik, 'pendidikan' => 'S1 Keperawatan',
            ])->assertSessionHasNoErrors();
            $this->assertSame($legacyNik, $user->fresh()->employee_id);
            $this->assertFalse($user->fresh()->pegawai->ktp_valid);
        }
        foreach (['12345', '12345678901234ab', '123456789012345678'] as $invalidNik) {
            $this->actingAs($user)->put(route('biodata.identity.update'), [
                'nama' => 'Pegawai', 'no_ktp' => $invalidNik,
            ])->assertSessionHasErrors('no_ktp');
        }
        $this->put(route('biodata.identity.update'), [
            'nama' => '', 'no_ktp' => '2171000000000002', 'tanggal_lahir' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['nama', 'tanggal_lahir']);
    }

    public function test_identity_edit_cannot_change_other_employees_permissions_or_work_settings(): void
    {
        $user = $this->employee();
        $other = $this->employee();
        $beforeOther = $other->fresh()->getRawOriginal();
        $this->actingAs($user)->put(route('biodata.identity.update'), [
            'nama' => 'Pegawai Tetap', 'no_ktp' => $user->employee_id,
            'user_id' => $other->id, 'pegawai_id' => $other->pegawai_id, 'is_admin' => true,
            'jabatan' => 'Direktur', 'position' => 'Direktur', 'department' => 'Lain',
            'employee_category_id' => 9999, 'office_id' => 9999, 'no_reg' => 'BERUBAH',
            'status_pegawai' => 'BERUBAH', 'tmt' => '2000-01-01', 'password' => 'Diganti123',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->is_admin);
        $this->assertSame('Perawat', $user->fresh()->position);
        $this->assertSame('Keperawatan', $user->fresh()->department);
        $this->assertSame('Perawat', $user->fresh()->pegawai->jabatan);
        $this->assertSame($beforeOther, $other->fresh()->getRawOriginal());
    }

    public function test_identity_edit_is_only_available_for_active_linked_employee_accounts(): void
    {
        $this->get('/biodata?edit=1')->assertRedirect(route('login'));
        $this->put(route('biodata.identity.update'), [])->assertRedirect(route('login'));
        $unlinked = User::factory()->create();
        $this->actingAs($unlinked)->put(route('biodata.identity.update'), [])->assertSessionHasErrors('biodata');
        $pending = User::factory()->create(['account_status' => 'pending']);
        $this->actingAs($pending)->put(route('biodata.identity.update'), [])->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->put(route('biodata.identity.update'), [])->assertForbidden();
    }
}
