<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EmployeeRegistrationController extends Controller
{
    public function create()
    {
        abort_if(config('employees.official_only'), 403, 'Akun pegawai dikelola administrator dari daftar resmi.');

        return view('auth.employee-register');
    }

    public function store(Request $request)
    {
        abort_if(config('employees.official_only'), 403, 'Akun pegawai dikelola administrator dari daftar resmi.');
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'employee_id' => ['required', 'string', 'max:30', Rule::unique('users', 'employee_id')],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')],
            'department' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'privacy_consent' => ['accepted'],
            'biometric_consent' => ['accepted'],
        ])->validate();

        $user = User::withoutGlobalScopes()->create([
            'account_status' => 'pending',
            'name' => $data['name'],
            'employee_id' => $data['employee_id'],
            'email' => $data['email'],
            'department' => $data['department'],
            'position' => $data['position'],
            'password' => $data['password'],
            'is_admin' => false,
            'privacy_consent_at' => now(),
            'biometric_consent_at' => now(),
        ]);
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil dikirim. Periksa email untuk verifikasi, lalu tunggu persetujuan administrator.');
    }
}
