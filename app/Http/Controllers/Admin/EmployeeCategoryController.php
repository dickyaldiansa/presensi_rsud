<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EmployeeCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeCategoryController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $category = EmployeeCategory::create(['name' => $data['category_name']]);
            AuditLog::record('employee_category.created', $category, 'Kategori tenaga '.$category->name.' ditambahkan.');
        });

        return redirect()->to(route('admin.shifts.index').'#kategori-tenaga')->with('success', 'Kategori tenaga berhasil ditambahkan.');
    }

    public function update(Request $request, EmployeeCategory $category)
    {
        $data = $this->validated($request, $category);
        DB::transaction(function () use ($category, $data) {
            $before = $category->name;
            $category->update(['name' => $data['category_name']]);
            AuditLog::record('employee_category.updated', $category, 'Kategori tenaga '.$before.' diubah menjadi '.$category->name.'.');
        });

        return redirect()->to(route('admin.shifts.index').'#kategori-tenaga')->with('success', 'Kategori tenaga berhasil diperbarui.');
    }

    public function destroy(EmployeeCategory $category)
    {
        return DB::transaction(function () use ($category) {
            $category = EmployeeCategory::whereKey($category->id)->lockForUpdate()->firstOrFail();
            if ($category->users()->exists() || $category->shifts()->exists()
                || DB::table('pegawai')->where('employee_category_id', $category->id)->exists()
                || DB::table('jabatan_kelompok')->where('employee_category_id', $category->id)->exists()) {
                return redirect()->to(route('admin.shifts.index').'#kategori-tenaga')->withErrors([
                    'category' => 'Kategori masih digunakan oleh shift, pegawai, atau pemetaan jabatan. Pindahkan penggunaannya ke kategori lain terlebih dahulu.',
                ], 'category');
            }
            AuditLog::record('employee_category.deleted', $category, 'Kategori tenaga '.$category->name.' dihapus.');
            $category->delete();

            return redirect()->to(route('admin.shifts.index').'#kategori-tenaga')->with('success', 'Kategori tenaga berhasil dihapus.');
        });
    }

    private function validated(Request $request, ?EmployeeCategory $category = null): array
    {
        return $request->validateWithBag('category', [
            'category_name' => ['required', 'string', 'max:100', Rule::unique('employee_categories', 'name')->ignore($category?->id)],
        ], [], ['category_name' => 'nama kategori tenaga']);
    }
}
