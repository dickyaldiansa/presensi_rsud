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
        $categories = EmployeeCategory::withCount(['users', 'shifts'])->orderBy('name')->get();

        $mappings = DB::table('jabatan_kelompok')->orderBy('jabatan')->get();

        return view('admin.shifts.index', compact('shifts', 'categories', 'mappings'));
    }

    public function updateMappings(Request $request)
    {
        $data = $request->validate([
            'mappings' => ['required', 'array'],
            'mappings.*' => ['nullable', Rule::exists('employee_categories', 'id')],
        ]);
        DB::transaction(function () use ($data) {
            foreach ($data['mappings'] as $id => $categoryId) {
                $mapping = DB::table('jabatan_kelompok')->where('id', $id)->first();
                abort_unless($mapping, 422);
                $categoryId = $categoryId ?: null;
                DB::table('jabatan_kelompok')->where('id', $id)->update(['employee_category_id' => $categoryId, 'updated_at' => now()]);
                $pegawaiIds = DB::table('pegawai')->where('jabatan', $mapping->jabatan)->pluck('id');
                DB::table('pegawai')->whereIn('id', $pegawaiIds)->update(['employee_category_id' => $categoryId, 'updated_at' => now()]);
                // Pilihan berikutnya mengikuti kelompok baru; presensi yang sudah masuk tetap memakai shift tersimpan.
                DB::table('users')->where('is_admin', false)->whereIn('pegawai_id', $pegawaiIds)->update(['employee_category_id' => $categoryId, 'shift_id' => null, 'updated_at' => now()]);
            }
            AuditLog::record('employees.job_mappings_updated', null, 'Pemetaan jabatan ke kelompok diperbarui.');
        });

        return back()->with('success', 'Pemetaan jabatan dan kelompok pegawai diperbarui.');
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
