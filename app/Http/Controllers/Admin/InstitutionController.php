<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\InstitutionSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InstitutionController extends Controller
{
    public function edit()
    {
        return view('admin.institution.edit', ['institution' => InstitutionSetting::current()]);
    }

    public function update(Request $request)
    {
        $institution = InstitutionSetting::current();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100,min_height=100,max_width=2000,max_height=2000'],
            'remove_logo' => ['nullable', 'boolean'],
            'verify_face' => ['sometimes', 'required', 'boolean'],
            'verify_geolocation' => ['sometimes', 'required', 'boolean'],
        ]);
        unset($data['logo'], $data['remove_logo']);

        $oldLogo = $institution->logo_path;
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('institution-logo', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $data['logo_path'] = null;
        }

        $previousVerification = $institution->only(['verify_face', 'verify_geolocation']);
        $institution->update($data);
        AuditLog::record('institution.updated', $institution, 'Profil dan pengaturan instansi diperbarui.', [
            'verification_before' => $previousVerification,
            'verification_after' => $institution->only(['verify_face', 'verify_geolocation']),
        ]);
        if ($oldLogo && $oldLogo !== $institution->logo_path) {
            Storage::disk('public')->delete($oldLogo);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
