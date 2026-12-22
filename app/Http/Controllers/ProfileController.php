<?php

namespace App\Http\Controllers;

use App\Models\InstitutionSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load([
            'employeeCategory', 'office', 'shift', 'pendingFacePhotoRequest',
            'facePhotoRequests' => fn ($query) => $query->with('reviewer')->latest()->limit(5),
        ]);

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        if (! InstitutionSetting::current()->verify_face) {
            return redirect()->route('profile.edit')->with('success', 'Verifikasi wajah tidak diwajibkan oleh instansi.');
        }
        $data = $request->validate(['photo' => ['required', 'string', 'max:7000000']]);
        $user = $request->user();

        if ($user->facePhotoRequests()->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['photo' => 'Masih ada pengajuan foto yang menunggu pemeriksaan administrator.']);
        }
        if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,/', $data['photo'], $matches)) {
            throw ValidationException::withMessages(['photo' => 'Format foto kamera tidak valid.']);
        }
        $binary = base64_decode(substr($data['photo'], strpos($data['photo'], ',') + 1), true);
        $dimensions = $binary === false ? false : @getimagesizefromstring($binary);
        if (! $dimensions || strlen($binary) > 5 * 1024 * 1024 || $dimensions[0] < 300 || $dimensions[1] < 300) {
            throw ValidationException::withMessages(['photo' => 'Foto harus valid, minimal 300 Ã— 300 piksel, dan maksimal 5 MB.']);
        }

        $extension = $matches[1] === 'png' ? 'png' : 'jpg';
        $path = 'face-requests/'.$user->id.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.'.$extension;
        Storage::disk('public')->put($path, $binary);
        $user->facePhotoRequests()->create(['photo_path' => $path, 'status' => 'pending']);

        return redirect()->route('profile.edit')->with('success', 'Foto berhasil diajukan dan sedang menunggu persetujuan administrator.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'different:current_password', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $request->user()->update(['password' => $data['password'], 'uses_default_password' => false]);
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
