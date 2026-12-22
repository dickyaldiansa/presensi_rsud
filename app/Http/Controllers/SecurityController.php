<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class SecurityController extends Controller
{
    public function index(Request $request)
    {
        return view('profile.security', [
            'sessions' => DB::table('sessions')->where('user_id', $request->user()->id)->latest('last_activity')->get(),
            'currentSessionId' => $request->session()->getId(),
            'mailReady' => config('mail.default') !== 'log',
        ]);
    }

    public function enableTwoFactor(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        if (config('mail.default') === 'log') {
            throw ValidationException::withMessages(['two_factor' => 'Email SMTP belum dikonfigurasi. Verifikasi dua langkah belum dapat diaktifkan.']);
        }
        $request->validate(['current_password' => ['required', 'current_password']]);
        $request->user()->update(['two_factor_enabled' => true]);
        AuditLog::record('security.2fa_enabled', $request->user(), 'Verifikasi dua langkah administrator diaktifkan.');

        return back()->with('success', 'Verifikasi dua langkah melalui email berhasil diaktifkan.');
    }

    public function updateCredentials(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'employee_id' => ['required', 'string', 'max:30', Rule::unique('users', 'employee_id')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'different:current_password', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'employee_id.unique' => 'ID pegawai sudah digunakan akun lain.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        if ($user->pegawai_id && $data['employee_id'] !== $user->employee_id) {
            throw ValidationException::withMessages(['employee_id' => 'Koreksi nomor KTP melalui menu Biodata & Berkas agar data identitas dan username tetap sesuai.']);
        }
        $oldEmployeeId = $user->employee_id;
        $employeeIdChanged = $oldEmployeeId !== $data['employee_id'];
        $passwordChanged = filled($data['password'] ?? null);

        if (! $employeeIdChanged && ! $passwordChanged) {
            throw ValidationException::withMessages([
                'credentials' => 'Masukkan ID pegawai baru atau kata sandi baru yang ingin digunakan.',
            ]);
        }

        $changes = ['employee_id' => $data['employee_id']];
        if ($passwordChanged) {
            $changes['password'] = $data['password'];
            $changes['uses_default_password'] = false;
        }
        $user->update($changes);

        if ($passwordChanged) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
        $request->session()->regenerate();

        AuditLog::record('security.credentials_updated', $user, 'Kredensial akun diperbarui.', [
            'employee_id_changed' => $employeeIdChanged,
            'password_changed' => $passwordChanged,
        ]);

        return back()->with('success', $employeeIdChanged && $passwordChanged
            ? 'ID pegawai dan kata sandi berhasil diperbarui.'
            : ($employeeIdChanged ? 'ID pegawai berhasil diperbarui.' : 'Kata sandi berhasil diperbarui.'));
    }

    public function disableTwoFactor(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        $request->validate(['current_password' => ['required', 'current_password']]);
        $request->user()->update(['two_factor_enabled' => false]);
        AuditLog::record('security.2fa_disabled', $request->user(), 'Verifikasi dua langkah administrator dinonaktifkan.');

        return back()->with('success', 'Verifikasi dua langkah dinonaktifkan.');
    }

    public function destroySession(Request $request, string $sessionId)
    {
        abort_if(hash_equals($request->session()->getId(), $sessionId), 422, 'Sesi yang sedang digunakan tidak dapat dikeluarkan.');
        DB::table('sessions')->where('id', $sessionId)->where('user_id', $request->user()->id)->delete();

        return back()->with('success', 'Perangkat berhasil dikeluarkan dari akun.');
    }

    public function challenge()
    {
        abort_unless(session()->has('two_factor.user_id'), 404);

        return view('auth.two-factor');
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        if (! session('two_factor.user_id') || now()->timestamp > (int) session('two_factor.expires_at') || ! hash_equals((string) session('two_factor.code'), $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Kode verifikasi tidak sesuai atau sudah kedaluwarsa.']);
        }
        $user = User::withoutGlobalScopes()->findOrFail(session('two_factor.user_id'));
        Auth::login($user, (bool) session('two_factor.remember'));
        $request->session()->forget('two_factor');
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public static function issueChallenge(Request $request, User $user, bool $remember): void
    {
        $code = (string) random_int(100000, 999999);
        $request->session()->put('two_factor', [
            'user_id' => $user->id,
            'code' => $code,
            'remember' => $remember,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);
        $user->notify(new TwoFactorCodeNotification($code));
    }
}
