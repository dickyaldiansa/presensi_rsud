<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacePhotoRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FacePhotoApprovalController extends Controller
{
    public function approve(Request $request, FacePhotoRequest $photoRequest)
    {
        $this->ensurePending($photoRequest);
        DB::transaction(function () use ($request, $photoRequest) {
            $photoRequest->update([
                'status' => 'approved', 'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(), 'review_notes' => null,
            ]);
            $photoRequest->user()->update([
                'avatar' => $photoRequest->photo_path,
                'profile_photo_verified_at' => now(),
            ]);
        });

        return back()->with('success', 'Foto wajah disetujui dan sudah aktif sebagai referensi presensi.');
    }

    public function reject(Request $request, FacePhotoRequest $photoRequest)
    {
        $this->ensurePending($photoRequest);
        $data = $request->validate(['review_notes' => ['required', 'string', 'max:500']]);
        $photoRequest->update([
            'status' => 'rejected', 'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(), 'review_notes' => $data['review_notes'],
        ]);

        return back()->with('success', 'Pengajuan foto ditolak. Pegawai dapat mengirim foto baru.');
    }

    private function ensurePending(FacePhotoRequest $photoRequest): void
    {
        if ($photoRequest->status !== 'pending') {
            throw ValidationException::withMessages(['photo' => 'Pengajuan foto ini sudah diperiksa.']);
        }
    }
}
