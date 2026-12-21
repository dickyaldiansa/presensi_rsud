<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use App\Services\SikEmployeeDirectory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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
            'position' => ['required', 'string', 'max:100'], 'office_id' => ['required', Rule::exists('offices', 'id')],
            'shift_id' => ['required', Rule::exists('shifts', 'id')], 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'employee_category_id' => ['required', Rule::exists('employee_categories', 'id')],
        ]);
        $this->ensureShiftMatchesCategory($data);
        User::create($data);

        return redirect()->route('admin.employees.index')->with('success', 'Pegawai baru berhasil ditambahkan.');
    }

    public function index(Request $request, SikEmployeeDirectory $directory)
    {
        if (config('database.sik_employee_directory')) {
            $sourceUnavailable = false;
            try {
                $employees = $directory->paginate($request->string('search')->toString());
            } catch (QueryException $exception) {
                report($exception);
                $sourceUnavailable = true;
                $employees = new LengthAwarePaginator([], 0, 15, LengthAwarePaginator::resolveCurrentPage(), [
                    'path' => $request->url(), 'query' => $request->query(),
                ]);
            }

            return view('admin.employees.index', [
                'employees' => $employees, 'sikDirectory' => true, 'sourceUnavailable' => $sourceUnavailable,
            ]);
        }

        $employees = User::where('is_admin', false)->where('account_status', 'active')->with(['office', 'shift', 'employeeCategory', 'pendingFacePhotoRequest'])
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
            'department' => ['required', 'string', 'max:100'], 'position' => ['required', 'string', 'max:100'],
            'employee_category_id' => ['required', Rule::exists('employee_categories', 'id')],
            'office_id' => ['required', Rule::exists('offices', 'id')],
            'shift_id' => ['required', Rule::exists('shifts', 'id')],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $this->ensureShiftMatchesCategory($data);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $employee->update($data);

        return redirect()->route('admin.employees.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    private function ensureShiftMatchesCategory(array $data): void
    {
        if (! Shift::whereKey($data['shift_id'])->where('employee_category_id', $data['employee_category_id'])->exists()) {
            throw ValidationException::withMessages(['shift_id' => 'Shift tidak sesuai dengan kategori tenaga yang dipilih.']);
        }
    }
}
