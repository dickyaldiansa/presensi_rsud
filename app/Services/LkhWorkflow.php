<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LkhReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LkhWorkflow
{
    public function submit(User $user, array $data, UploadedFile $file): LkhReport
    {
        abort_if($user->is_admin, 403);
        $path = null;
        try {
            return DB::transaction(function () use ($user, $data, $file, &$path) {
                // Serialisasi pengajuan pegawai agar dua permintaan tidak membuat tanggal yang sama.
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if ($user->lkhReports()->whereDate('work_date', $data['work_date'])->exists()) {
                    throw ValidationException::withMessages(['work_date' => 'LKH untuk tanggal ini sudah ada. Buka pengajuan tersebut untuk melihat status atau mengirim perbaikan.']);
                }
                $report = $user->lkhReports()->create(['work_date' => $data['work_date']]);
                $path = $this->storeDocument($file, $user->id);
                $this->createRevision($report, $file, $path, $data['description']);
                AuditLog::record('lkh.submitted', $report, 'LKH harian diajukan.', ['revision' => 1]);

                return $report;
            });
        } catch (\Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function revise(User $user, LkhReport $report, array $data, UploadedFile $file): void
    {
        abort_unless(! $user->is_admin && $report->user_id === $user->id, 403);
        $path = null;
        try {
            DB::transaction(function () use ($user, $report, $data, $file, &$path) {
                $locked = LkhReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'needs_revision' || $locked->current_revision !== (int) $data['current_revision']) {
                    throw ValidationException::withMessages(['document' => 'LKH ini sudah berubah atau tidak sedang meminta perbaikan. Muat ulang halaman sebelum melanjutkan.']);
                }
                $locked->update(['status' => 'pending', 'current_revision' => $locked->current_revision + 1]);
                $path = $this->storeDocument($file, $user->id);
                $this->createRevision($locked, $file, $path, $data['description']);
                AuditLog::record('lkh.revised', $locked, 'Perbaikan LKH dikirim untuk diperiksa ulang.', ['revision' => $locked->current_revision]);
            });
        } catch (\Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function review(User $admin, LkhReport $report, int $revisionId, string $status, ?string $notes): void
    {
        abort_unless($admin->is_admin, 403);
        DB::transaction(function () use ($admin, $report, $revisionId, $status, $notes) {
            $locked = LkhReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            $revision = $locked->revisions()->where('revision_number', $locked->current_revision)->firstOrFail();
            if ($locked->status !== 'pending' || $revision->id !== $revisionId || $revision->status !== 'pending') {
                throw ValidationException::withMessages(['review' => 'Pengajuan sudah diproses atau dokumennya berubah. Muat ulang dan periksa versi terbaru.']);
            }
            $revision->update([
                'status' => $status, 'reviewed_by' => $admin->id,
                'reviewed_at' => now(), 'review_notes' => $notes,
            ]);
            $locked->update(['status' => $status]);
            AuditLog::record('lkh.'.$status, $locked, $status === 'approved' ? 'LKH harian disetujui.' : 'Perbaikan LKH diminta.', ['revision' => $revision->revision_number]);
        });
    }

    private function storeDocument(UploadedFile $file, int $userId): string
    {
        $path = $file->store('lkh-documents/'.$userId, 'local');
        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages(['document' => 'Dokumen gagal disimpan. Silakan coba kembali.']);
        }

        return $path;
    }

    private function createRevision(LkhReport $report, UploadedFile $file, string $path, string $description): void
    {
        $report->revisions()->create([
            'revision_number' => $report->current_revision, 'description' => $description,
            'document_path' => $path, 'document_original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream', 'file_size' => $file->getSize(),
        ]);
    }
}
