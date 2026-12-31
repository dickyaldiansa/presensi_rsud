<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required'],
        ]);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'employee_id';
        $credentials = [$field => $data['login'], 'password' => $data['password']];
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['login' => 'ID pegawai/email atau kata sandi tidak sesuai.'])->onlyInput('login');
        }
        if (config('employees.official_only') && ! Auth::user()->is_admin
            && ! Auth::user()->pegawai) {
            Auth::logout();
            throw ValidationException::withMessages(['login' => 'Data pegawai resmi belum lengkap. Hubungi administrator.']);
        }
        if (Auth::user()->account_status !== 'active') {
            $status = Auth::user()->account_status;
            Auth::logout();
            $message = match ($status) {
                'pending' => 'Pendaftaran Anda masih menunggu persetujuan administrator.',
                'inactive' => 'Akun Anda telah dinonaktifkan. Hubungi administrator instansi.',
                'needs_correction' => 'Data akun Anda perlu dikoreksi. Hubungi administrator instansi.',
                default => 'Pendaftaran Anda ditolak. Hubungi administrator instansi.',
            };
            throw ValidationException::withMessages(['login' => $message]);
        }
        if (Auth::user()->employment_reviewed_at && ! Auth::user()->hasVerifiedEmail() && config('mail.default') !== 'log') {
            Auth::logout();
            throw ValidationException::withMessages(['login' => 'Alamat email belum diverifikasi. Periksa kotak masuk email Anda.']);
        }
        if (Auth::user()->is_admin && Auth::user()->two_factor_enabled) {
            $user = Auth::user();
            SecurityController::issueChallenge($request, $user, $request->boolean('remember'));
            Auth::logout();

            return redirect()->route('two-factor.challenge');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
