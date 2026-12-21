<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EmployeeCategory;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShiftController extends Controller
{
    public function index()
    {
        $shifts = Shift::with('employeeCategory')->withCount(['users', 'attendances'])->orderBy('employee_category_id')->orderBy('id')->get();
        $categories = EmployeeCategory::orderBy('name')->get();

        return view('admin.shifts.index', compact('shifts', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_category_id' => ['required', Rule::exists('employee_categories', 'id')],
            'name' => ['required', 'string', 'max:50', Rule::unique('shifts', 'name')->where(fn ($query) => $query->where('employee_category_id', $request->employee_category_id))],
            'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'between:0,60'],
        ]);
        $shift = Shift::create($data);
        AuditLog::record('shift.created', $shift, 'Shift '.$shift->name.' ditambahkan.');

        return redirect()->route('admin.shifts.index')->with('success', 'Shift baru berhasil ditambahkan.');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'shifts' => ['required', 'array', 'min:1'],
            'shifts.*.name' => ['required', 'string', 'max:50'],
            'shifts.*.employee_category_id' => ['required', Rule::exists('employee_categories', 'id')],
            'shifts.*.start_time' => ['required', 'date_format:H:i'],
            'shifts.*.end_time' => ['required', 'date_format:H:i'],
            'shifts.*.late_tolerance_minutes' => ['required', 'integer', 'between:0,60'],
        ]);

        $allowed = Shift::pluck('id')->map(fn ($id) => (string) $id);
        abort_unless(collect(array_keys($data['shifts']))->every(fn ($id) => $allowed->contains((string) $id)), 422, 'Data shift tidak valid.');
        foreach ($data['shifts'] as $id => $values) {
            if (Shift::where('name', $values['name'])->where('employee_category_id', $values['employee_category_id'])->whereKeyNot($id)->exists()) {
                throw ValidationException::withMessages(['shifts' => 'Nama shift dalam kategori tenaga yang sama harus unik.']);
            }
        }
        DB::transaction(fn () => collect($data['shifts'])->each(fn ($values, $id) => Shift::whereKey($id)->update($values)));
        AuditLog::record('shift.updated', null, 'Pengaturan jam kerja shift diperbarui.', ['shift_ids' => array_keys($data['shifts'])]);

        return redirect()->route('admin.shifts.index')->with('success', 'Jam kerja seluruh shift berhasil diperbarui.');
    }

    public function destroy(Shift $shift)
    {
        if ($shift->users()->exists() || $shift->attendances()->exists()) {
            return back()->withErrors(['shift' => 'Shift tidak dapat dihapus karena masih digunakan pegawai atau riwayat presensi.']);
        }
        AuditLog::record('shift.deleted', $shift, 'Shift '.$shift->name.' dihapus.');
        $shift->delete();

        return redirect()->route('admin.shifts.index')->with('success', 'Shift berhasil dihapus.');
    }
}
