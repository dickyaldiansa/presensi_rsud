<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\Pegawai;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function create()
    {
        return view('admin.employees.create', [
            'offices' => Office::where('is_active', true)->orderBy('name')->get(),
            'shifts' => Shift::orderBy('name')->get(),
            'categories' => EmployeeCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'], 'employee_id' => ['required', 'string', 'max:30', Rule::unique('users', 'employee_id')],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'], 'department' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:255'], 'office_id' => ['required', Rule::exists('offices', 'id')],
            'shift_id' => ['nullable', Rule::exists('shifts', 'id')], 'password' => config('employees.official_only') ? ['exclude'] : ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'employee_category_id' => ['required', Rule::exists('employee_categories', 'id')],
        ]);
        if (config('employees.official_only') && ! isset($data['password'])) {
            $data['password'] = 'presensi';
        }
        $this->ensureShiftMatchesCategory($data);
        if (config('employees.official_only')) {
            $request->validate(['employee_id' => ['required', 'regex:/^[0-9]{16}$/D', Rule::unique('pegawai', 'no_ktp')]]);
            DB::transaction(function () use ($data) {
                $pegawai = Pegawai::create([
                    'nama' => $data['name'], 'no_ktp' => $data['employee_id'], 'ktp_valid' => preg_match('/^[0-9]{16}$/D', $data['employee_id']) === 1,
                    'jabatan' => $data['position'], 'employee_category_id' => $data['employee_category_id'],
                    'email' => $data['email'], 'keterangan' => $data['department'],
                ]);
                User::create($data + ['pegawai_id' => $pegawai->id, 'uses_default_password' => true]);
                DB::table('jabatan_kelompok')->insertOrIgnore([
                    'jabatan' => $data['position'], 'employee_category_id' => $data['employee_category_id'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        } else {
            User::create($data);
        }

        return redirect()->route('admin.employees.index')->with('success', 'Pegawai baru berhasil ditambahkan.');
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive', 'pending', 'rejected', 'needs_correction'])],
        ]);
        $employees = User::where('is_admin', false)->with(['pegawai', 'office', 'shift', 'employeeCategory', 'pendingFacePhotoRequest'])
            ->when($request->filled('status') && $request->status !== 'all', fn ($query) => $query->where('account_status', $request->status))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('employee_id', 'like', "%{$search}%")->orWhere('department', 'like', "%{$search}%"));
            })->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.employees.index', compact('employees'));
    }

    public function edit(User $employee)
    {
        abort_if($employee->is_admin, 404);
        $employee->load(['pendingFacePhotoRequest', 'facePhotoRequests' => fn ($query) => $query->with('reviewer')->latest()->limit(10)]);

        return view('admin.employees.edit', [
            'employee' => $employee, 'offices' => Office::where('is_active', true)->orderBy('name')->get(),
            'shifts' => Shift::orderBy('name')->get(),
            'categories' => EmployeeCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $employee)
    {
        abort_if($employee->is_admin, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'employee_id' => ['required', 'string', 'max:30', Rule::unique('users')->ignore($employee->id)],
            'email' => ['required', 'email', 'max:120', Rule::unique('users')->ignore($employee->id)],
            'tempat_lahir' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'pendidikan' => ['sometimes', 'nullable', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:100'], 'position' => ['required', 'string', 'max:255'],
            'employee_category_id' => ['required', Rule::exists('employee_categories', 'id')],
            'office_id' => ['required', Rule::exists('offices', 'id')],
            'shift_id' => ['nullable', Rule::exists('shifts', 'id')],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $this->ensureShiftMatchesCategory($data);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        if ($employee->pegawai_id && $data['employee_id'] !== $employee->employee_id) {
            $request->validate(['employee_id' => ['required', 'regex:/^[0-9]{16}$/D', Rule::unique('pegawai', 'no_ktp')->ignore($employee->pegawai_id)]]);
        }
        DB::transaction(function () use ($employee, $data) {
            if ($employee->pegawai_id) {
                $employee->pegawai->update(Arr::only($data, ['tempat_lahir', 'tanggal_lahir', 'pendidikan']) + [
                    'nama' => $data['name'], 'no_ktp' => $data['employee_id'], 'ktp_valid' => preg_match('/^[0-9]{16}$/D', $data['employee_id']) === 1,
                    'jabatan' => $data['position'], 'employee_category_id' => $data['employee_category_id'],
                ]);
                if ($employee->account_status === 'needs_correction') {
                    $employee->account_status = 'active';
                }
            }
            $employee->fill(Arr::except($data, ['tempat_lahir', 'tanggal_lahir', 'pendidikan']));
            if (isset($data['password'])) {
                $employee->uses_default_password = false;
            }
            $employee->save();
        });

        return redirect()->route('admin.employees.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function updateStatus(Request $request, User $employee)
    {
        abort_if($employee->is_admin, 404);
        $data = $request->validate(['account_status' => ['required', Rule::in(['active', 'inactive'])]]);
        DB::transaction(function () use ($employee, $data) {
            $employee = User::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            abort_if($employee->is_admin, 404);
            if (! in_array($employee->account_status, ['active', 'inactive'], true)) {
                throw ValidationException::withMessages(['account_status' => 'Status ini harus diproses melalui persetujuan pendaftaran atau koreksi data pegawai.']);
            }
            if ($employee->account_status === $data['account_status']) {
                return;
            }
            $employee->account_status = $data['account_status'];
            if ($employee->account_status === 'inactive') {
                $employee->remember_token = null;
                DB::table('sessions')->where('user_id', $employee->id)->delete();
            }
            $employee->save();
            AuditLog::record('employees.'.$data['account_status'], $employee,
                'Akun pegawai '.$employee->name.($employee->account_status === 'inactive' ? ' dinonaktifkan.' : ' diaktifkan kembali.'));
        });

        return back()->with('success', $data['account_status'] === 'inactive'
            ? 'Pegawai berhasil dinonaktifkan. Riwayat tetap tersimpan.' : 'Pegawai berhasil diaktifkan kembali.');
    }

    public function updateOfficial(Request $request, User $employee)
    {
        abort_if($employee->is_admin || ! $employee->pegawai_id, 404);
        $pegawai = $employee->pegawai;
        abort_unless($pegawai, 404);
        $data = $request->validateWithBag('official', [
            'no_reg' => ['nullable', 'string', 'max:255', Rule::unique('pegawai', 'no_reg')->ignore($pegawai->id)],
            'status_pegawai' => ['nullable', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'pendidikan' => ['nullable', 'string', 'max:255'],
            'tmt' => ['nullable', 'date_format:Y-m-d'],
            'alamat' => ['nullable', 'string', 'max:5000'],
            'no_hp' => ['nullable', 'string', 'max:100'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ], [], ['no_reg' => 'nomor registrasi', 'contact_email' => 'email kontak', 'no_hp' => 'nomor HP']);
        if (array_key_exists('contact_email', $data)) {
            $data['email'] = $data['contact_email'];
        }
        unset($data['contact_email']);
        DB::transaction(function () use ($pegawai, $data) {
            $pegawai->update($data);
            AuditLog::record('employees.official_data_updated', $pegawai, 'Data sumber resmi pegawai diperbarui oleh admin.');
        });

        return redirect()->to(route('admin.employees.edit', $employee).'#data-sumber-resmi')
            ->with('success', 'Data sumber resmi berhasil diperbarui.');
    }

    private function ensureShiftMatchesCategory(array $data): void
    {
        if (empty($data['shift_id'])) {
            return;
        }
        if (! Shift::whereKey($data['shift_id'])->where('employee_category_id', $data['employee_category_id'])->exists()) {
            throw ValidationException::withMessages(['shift_id' => 'Shift tidak sesuai dengan kategori tenaga yang dipilih.']);
        }
    }
}
