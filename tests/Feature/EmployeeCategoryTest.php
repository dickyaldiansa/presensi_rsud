<?php

namespace Tests\Feature;

use App\Models\EmployeeCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_rename_and_delete_unused_category(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('admin.employee-categories.store'), ['category_name' => 'Administrasi Baru'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.shifts.index').'#kategori-tenaga');
        $category = EmployeeCategory::where('name', 'Administrasi Baru')->firstOrFail();
        $this->get(route('admin.shifts.index'))->assertOk()->assertSee('Kelola kategori tenaga')->assertSee('Administrasi Baru');
        $this->put(route('admin.employee-categories.update', $category), ['category_name' => 'Administrasi Khusus'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Administrasi Khusus', $category->fresh()->name);
        $this->delete(route('admin.employee-categories.destroy', $category))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('employee_categories', ['id' => $category->id]);
        foreach (['created', 'updated', 'deleted'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => 'employee_category.'.$action, 'subject_id' => $category->id]);
        }
    }

    public function test_names_are_required_unique_and_can_stay_the_same_when_editing(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = EmployeeCategory::create(['name' => 'Kategori Uji']);
        foreach (['', '   ', 'Kategori Uji', str_repeat('a', 101)] as $name) {
            $this->post(route('admin.employee-categories.store'), ['category_name' => $name])
                ->assertSessionHasErrors('category_name', null, 'category');
        }
        $this->put(route('admin.employee-categories.update', $category), ['category_name' => 'Kategori Uji'])
            ->assertSessionHasNoErrors();
        $other = EmployeeCategory::create(['name' => 'Kategori Lain']);
        $this->put(route('admin.employee-categories.update', $category), ['category_name' => $other->name])
            ->assertSessionHasErrors('category_name', null, 'category');
    }

    public function test_used_categories_cannot_be_deleted_and_renaming_preserves_references(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = EmployeeCategory::whereHas('shifts')->firstOrFail();
        $shift = $category->shifts()->firstOrFail();
        $this->delete(route('admin.employee-categories.destroy', $category))->assertSessionHasErrors('category', null, 'category');
        $this->put(route('admin.employee-categories.update', $category), ['category_name' => 'Nama Kelompok Baru'])->assertSessionHasNoErrors();
        $this->assertSame($category->id, $shift->fresh()->employee_category_id);
        $this->assertSame('Nama Kelompok Baru', $shift->fresh()->employeeCategory->name);
        $category = EmployeeCategory::create(['name' => 'Kategori Akun']);
        User::factory()->create(['employee_category_id' => $category->id]);
        $this->delete(route('admin.employee-categories.destroy', $category))->assertSessionHasErrors('category', null, 'category');
        foreach (['jabatan_kelompok', 'pegawai'] as $table) {
            $category = EmployeeCategory::create(['name' => 'Kategori '.$table]);
            $values = ['jabatan' => 'Jabatan Uji', 'employee_category_id' => $category->id];
            if ($table === 'pegawai') {
                $values['nama'] = 'Pegawai Uji';
            }
            DB::table($table)->insert($values);
            $this->delete(route('admin.employee-categories.destroy', $category))->assertSessionHasErrors('category', null, 'category');
            $this->assertDatabaseHas('employee_categories', ['id' => $category->id]);
            $this->assertDatabaseHas($table, ['employee_category_id' => $category->id]);
        }
    }

    public function test_employee_cannot_manage_categories(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $category = EmployeeCategory::create(['name' => 'Kategori Terlindungi']);
        $this->post(route('admin.employee-categories.store'), ['category_name' => 'Tidak Diizinkan'])->assertForbidden();
        $this->put(route('admin.employee-categories.update', $category), ['category_name' => 'Tidak Diizinkan'])->assertForbidden();
        $this->delete(route('admin.employee-categories.destroy', $category))->assertForbidden();
        $this->assertSame('Kategori Terlindungi', $category->fresh()->name);
    }
}
