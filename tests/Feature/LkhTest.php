<?php

namespace Tests\Feature;

use App\Models\LkhReport;
use App\Models\LkhRevision;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class LkhTest extends TestCase
{
    use RefreshDatabase;

    private array $fixtureFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function pdf(string $name = 'laporan.pdf'): UploadedFile
    {
        return $this->realFile(UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"));
    }

    private function realFile(UploadedFile $file): UploadedFile
    {
        $this->fixtureFiles[] = $file;

        return new UploadedFile($file->getPathname(), $file->getClientOriginalName(), null, UPLOAD_ERR_OK, true);
    }

    private function docx(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lkh-docx-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Laporan kerja revisi</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return $this->realFile(UploadedFile::fake()->createWithContent('perbaikan.docx', $content));
    }

    private function submit(User $user, ?string $date = null): LkhReport
    {
        $this->actingAs($user)->post(route('lkh.store'), [
            'work_date' => $date ?? today()->toDateString(),
            'description' => 'Melaksanakan pelayanan dan menyelesaikan laporan harian.',
            'document' => $this->pdf(),
        ])->assertSessionHasNoErrors()->assertRedirect();

        return $user->lkhReports()->latest('id')->firstOrFail()->load('latestRevision');
    }

    private function requestRevision(User $admin, LkhReport $report): void
    {
        $this->actingAs($admin)->put(route('admin.lkh.request-revision', $report), [
            'revision_id' => $report->latestRevision->id,
            'review_notes' => 'Lengkapi rincian kegiatan dan tanda tangan.',
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_employee_can_upload_pdf_and_see_their_own_reports_with_private_documents(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->submit($other, today()->subDay()->toDateString());
        $this->actingAs($user)->get('/lkh')->assertOk()->assertSee('Unggah LKH')->assertSee(route('lkh.index'));
        $report = $this->submit($user);
        $this->assertSame('pending', $report->status);
        $this->assertSame(1, $report->current_revision);
        Storage::disk('local')->assertExists($report->latestRevision->document_path);
        $this->assertStringStartsWith('lkh-documents/'.$user->id.'/', $report->latestRevision->document_path);
        $response = $this->actingAs($user)->get('/lkh');
        $response->assertOk()->assertSee('laporan.pdf');
        $this->assertSame(1, $response->viewData('reports')->total());
        $this->get(route('lkh.show', $report))->assertOk()->assertSee('Menunggu pemeriksaan')->assertDontSee('Kirim perbaikan LKH');
        $this->assertDatabaseHas('audit_logs', ['action' => 'lkh.submitted', 'subject_id' => $report->id]);
    }

    public function test_upload_accepts_word_formats_and_rejects_spoofed_extensions_and_oversized_files(): void
    {
        $user = User::factory()->create();
        foreach ([UploadedFile::fake()->create('laporan.doc', 64, 'application/msword'), $this->docx()] as $index => $file) {
            $this->actingAs($user)->post('/lkh', [
                'work_date' => today()->subDays($index)->toDateString(), 'description' => 'Laporan pekerjaan.', 'document' => $file,
            ])->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->assertDatabaseCount('lkh_reports', 2);
        foreach ([
            $this->realFile(UploadedFile::fake()->createWithContent('palsu.pdf', 'Ini hanya teks biasa, bukan PDF.')),
            $this->pdf('laporan.exe'),
            UploadedFile::fake()->create('terlalu-besar.pdf', 10241, 'application/pdf'),
            UploadedFile::fake()->create('laporan.png', 64, 'image/png'),
        ] as $file) {
            $this->actingAs($user)->post('/lkh', [
                'work_date' => today()->subDays(3)->toDateString(), 'description' => 'Laporan pekerjaan.', 'document' => $file,
            ])->assertSessionHasErrors('document');
        }
        $this->assertDatabaseCount('lkh_revisions', 2);
        $this->assertCount(2, Storage::disk('local')->allFiles('lkh-documents'));
    }

    public function test_required_fields_future_dates_and_duplicate_day_are_rejected_without_orphan_files(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/lkh', [])->assertSessionHasErrors(['work_date', 'description', 'document']);
        $this->post('/lkh', [
            'work_date' => today()->addDay()->toDateString(), 'description' => 'Laporan.', 'document' => $this->pdf(),
        ])->assertSessionHasErrors('work_date');
        $this->submit($user);
        $this->actingAs($user)->post('/lkh', [
            'work_date' => today()->toDateString(), 'description' => 'Duplikat laporan.', 'document' => $this->pdf(),
        ])->assertSessionHasErrors('work_date');
        $this->assertDatabaseCount('lkh_reports', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles('lkh-documents'));
        $this->submit(User::factory()->create());
        $this->assertDatabaseCount('lkh_reports', 2);
    }

    public function test_only_owner_and_admin_can_access_each_revision_and_pdf_preview(): void
    {
        $owner = User::factory()->create();
        $report = $this->submit($owner);
        $revision = $report->latestRevision;
        $url = route('lkh.document', $revision);
        $this->actingAs($owner)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($url.'?preview=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('lkh.show', $report))->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->get($url.'?preview=1')->assertForbidden();
        $this->post(route('lkh.revise', $report), [])->assertForbidden();
        $this->get(route('admin.lkh.index'))->assertForbidden();
        $this->get(route('admin.lkh.show', $report))->assertForbidden();
        $this->put(route('admin.lkh.approve', $report), ['revision_id' => $revision->id])->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get($url)->assertOk();
        $this->get(route('admin.lkh.show', $report))->assertOk()->assertSee('Setujui LKH');
        $this->get('/lkh')->assertForbidden();
        $this->post('/lkh', [])->assertForbidden();
    }

    public function test_guests_cannot_access_lkh_pages_or_documents(): void
    {
        $report = $this->submit(User::factory()->create());
        $this->post('/logout');
        foreach (['/lkh', route('lkh.show', $report), '/admin/lkh', route('lkh.document', $report->latestRevision)] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post('/lkh', [])->assertRedirect(route('login'));
    }

    public function test_revision_cycle_preserves_documents_review_history_and_locks_approved_report(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $report = $this->submit($user);
        $original = $report->latestRevision;
        $this->requestRevision($admin, $report);
        $this->assertSame('needs_revision', $report->fresh()->status);
        $this->actingAs($user)->get(route('lkh.show', $report))->assertOk()->assertSee('Kirim perbaikan LKH')->assertSee('Lengkapi rincian kegiatan');
        $this->post(route('lkh.revise', $report), [
            'current_revision' => 1, 'description' => 'Rincian kegiatan sudah dilengkapi.', 'document' => $this->docx(),
            'status' => 'approved', 'reviewed_by' => $user->id, 'work_date' => '2000-01-01',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $report->refresh()->load('latestRevision');
        $latest = $report->latestRevision;
        $this->assertSame('pending', $report->status);
        $this->assertSame(2, $report->current_revision);
        $this->assertSame(today()->toDateString(), $report->work_date->toDateString());
        $this->assertNull($latest->reviewed_by);
        $this->assertSame('needs_revision', $original->fresh()->status);
        $this->assertSame($admin->id, $original->fresh()->reviewed_by);
        Storage::disk('local')->assertExists($original->document_path);
        Storage::disk('local')->assertExists($latest->document_path);
        $this->get(route('lkh.document', $original))->assertOk();
        $this->get(route('lkh.document', ['lkhRevision' => $latest, 'preview' => 1]))->assertOk()->assertHeader('content-disposition', 'attachment; filename=perbaikan.docx');
        $this->actingAs($admin)->put(route('admin.lkh.approve', $report), ['revision_id' => $latest->id])->assertSessionHasNoErrors();
        $this->assertSame('approved', $report->fresh()->status);
        $this->assertSame($admin->id, $latest->fresh()->reviewed_by);
        $this->assertNotNull($latest->fresh()->reviewed_at);
        $this->actingAs($user)->get(route('lkh.show', $report))->assertOk()->assertSee('Dokumen dikunci')->assertDontSee('Kirim perbaikan LKH');
        $this->post(route('lkh.revise', $report), [
            'current_revision' => 2, 'description' => 'Tidak boleh diubah.', 'document' => $this->pdf(),
        ])->assertSessionHasErrors('document');
        $this->assertDatabaseCount('lkh_revisions', 2);
        $this->assertCount(2, Storage::disk('local')->allFiles('lkh-documents'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'lkh.approved', 'subject_id' => $report->id]);
    }

    public function test_admin_must_supply_revision_notes_and_cannot_review_a_stale_version(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $report = $this->submit($user);
        $oldRevisionId = $report->latestRevision->id;
        $this->actingAs($admin)->put(route('admin.lkh.request-revision', $report), ['revision_id' => $oldRevisionId, 'review_notes' => '   '])->assertSessionHasErrors('review_notes');
        $this->assertSame('pending', $report->fresh()->status);
        $this->requestRevision($admin, $report);
        $this->actingAs($user)->post(route('lkh.revise', $report), ['current_revision' => 1, 'description' => 'Sudah diperbaiki.', 'document' => $this->pdf()])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.lkh.approve', $report), ['revision_id' => $oldRevisionId])->assertSessionHasErrors('review');
        $this->assertSame('pending', $report->fresh()->status);
        $report->refresh()->load('latestRevision');
        $this->put(route('admin.lkh.approve', $report), ['revision_id' => $report->latestRevision->id])->assertSessionHasNoErrors();
        $secondAdmin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($secondAdmin)->put(route('admin.lkh.request-revision', $report), ['revision_id' => $report->latestRevision->id, 'review_notes' => 'Keputusan lain.'])->assertSessionHasErrors('review');
        $this->assertSame('approved', $report->fresh()->status);
        $this->assertSame($admin->id, $report->latestRevision->fresh()->reviewed_by);
    }

    public function test_employee_cannot_replace_pending_reports_or_submit_a_stale_revision(): void
    {
        $user = User::factory()->create();
        $report = $this->submit($user);
        $data = ['current_revision' => 1, 'description' => 'Perbaikan.', 'document' => $this->pdf()];
        $this->post(route('lkh.revise', $report), $data)->assertSessionHasErrors('document');
        $this->requestRevision(User::factory()->create(['is_admin' => true]), $report);
        $data['current_revision'] = 99;
        $data['document'] = $this->pdf();
        $this->actingAs($user)->post(route('lkh.revise', $report), $data)->assertSessionHasErrors('document');
        $this->assertSame('needs_revision', $report->fresh()->status);
        $this->assertDatabaseCount('lkh_revisions', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles('lkh-documents'));
    }

    public function test_admin_filters_and_pending_indicators_and_employee_filters_are_correct(): void
    {
        $alice = User::factory()->create(['name' => 'Pegawai Alfa']);
        $bob = User::factory()->create(['name' => 'Pegawai Beta']);
        $report = $this->submit($alice, today()->startOfMonth()->subDay()->toDateString());
        $this->submit($bob);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->requestRevision($admin, $report);
        $response = $this->actingAs($admin)->get('/admin/lkh?status=pending&month='.today()->format('Y-m').'&search=Beta');
        $response->assertOk()->assertSee('Pegawai Beta')->assertDontSee('Pegawai Alfa');
        $this->assertSame(1, $response->viewData('reports')->total());
        $this->get('/admin')->assertOk()->assertSee('Persetujuan LKH')->assertViewHas('pendingLkhReports', 1);
        $response = $this->actingAs($alice)->get('/lkh?status=needs_revision&month='.$report->work_date->format('Y-m'));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('reports')->total());
        $this->get('/lkh?month=2026-99')->assertSessionHasErrors('month');
        $this->actingAs($admin)->get('/admin/lkh?status=unknown')->assertSessionHasErrors('status');
    }

    public function test_failed_database_write_rolls_back_report_and_removes_uploaded_file(): void
    {
        $user = User::factory()->create();
        LkhRevision::creating(fn () => throw new \RuntimeException('Simulasi kegagalan database'));
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($user)->post('/lkh', ['work_date' => today()->toDateString(), 'description' => 'Laporan.', 'document' => $this->pdf()]);
            $this->fail('Kegagalan database harus diteruskan.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulasi kegagalan database', $exception->getMessage());
        } finally {
            LkhRevision::flushEventListeners();
        }
        $this->assertDatabaseCount('lkh_reports', 0);
        $this->assertDatabaseCount('lkh_revisions', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles('lkh-documents'));
    }

    public function test_missing_document_is_a_404_and_reports_have_database_uniqueness(): void
    {
        $user = User::factory()->create();
        $report = $this->submit($user);
        Storage::disk('local')->delete($report->latestRevision->document_path);
        $this->get(route('lkh.document', $report->latestRevision))->assertNotFound();
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('lkh_reports')->insert(['user_id' => $user->id, 'work_date' => $report->work_date->toDateString()]);
    }
}
