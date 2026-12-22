<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\EmployeeDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EmployeeDocumentStorage
{
    public function upload(User $user, array $data, UploadedFile $file): EmployeeDocument
    {
        abort_if($user->is_admin, 403);
        $path = null;
        try {
            return DB::transaction(function () use ($user, $data, $file, &$path) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $type = $data['type'];
                $single = ! EmployeeDocument::TYPES[$type]['multiple'];
                if ($single && $user->employeeDocuments()->where('type', $type)->exists()) {
                    throw ValidationException::withMessages(['type' => 'Berkas ini sudah diunggah. Gunakan tombol Ganti Berkas pada dokumen yang tersimpan.']);
                }
                $path = $this->store($user, $file);
                $document = $user->employeeDocuments()->create($this->attributes($data, $file, $path) + [
                    'type' => $type, 'single_slot' => $single ? $type : null,
                ]);
                AuditLog::record('employee_document.uploaded', $document, 'Berkas kepegawaian diunggah.', ['type' => $type]);

                return $document;
            });
        } catch (\Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function replace(User $user, EmployeeDocument $document, array $data, UploadedFile $file): void
    {
        abort_unless(! $user->is_admin && $document->user_id === $user->id, 403);
        $newPath = null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($user, $document, $data, $file, &$newPath, &$oldPath) {
                $locked = EmployeeDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
                if ($locked->version !== (int) $data['version']) {
                    throw ValidationException::withMessages(['document' => 'Berkas telah berubah. Muat ulang halaman sebelum menggantinya.']);
                }
                $oldPath = $locked->document_path;
                $newPath = $this->store($user, $file);
                $locked->update($this->attributes($data, $file, $newPath) + ['version' => $locked->version + 1]);
                AuditLog::record('employee_document.replaced', $locked, 'Berkas kepegawaian diganti.', ['type' => $locked->type, 'version' => $locked->version]);
            });
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }
        // Hapus salinan lama hanya setelah transaksi dokumen pengganti berhasil.
        if ($oldPath !== null && ! Storage::disk('local')->delete($oldPath)) {
            Log::warning('Salinan berkas pegawai lama belum dapat dibersihkan.', ['document_id' => $document->id]);
        }
    }

    private function store(User $user, UploadedFile $file): string
    {
        $path = $file->store('employee-documents/'.$user->id, 'local');
        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages(['document' => 'Berkas gagal disimpan. Silakan coba lagi.']);
        }

        return $path;
    }

    private function attributes(array $data, UploadedFile $file, string $path): array
    {
        return [
            'title' => $data['title'] ?: mb_substr($file->getClientOriginalName(), 0, 150),
            'document_path' => $path, 'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream', 'file_size' => $file->getSize(),
        ];
    }
}
