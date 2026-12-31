<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialEmployeeDataTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): User
    {
        $pegawai = Pegawai::create([
            'nama' => 'Pegawai Resmi', 'jabatan' => 'Staf', 'no_reg' => '001',
            'email' => 'kontak@example.test', 'data_sumber' => ['baris' => 2, 'kolom' => ['C' => '001']],
        ]);

        return User::factory()->create(['pegawai_id' => $pegawai->id, 'is_admin' => false]);
    }

    public function test_admin_can_edit_official_data_without_changing_login_or_raw_import(): void
    {
        $employee = $this->employee();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.employees.edit', $employee))->assertOk()->assertSee('Edit data sumber resmi');
        $login = $employee->email;
        $raw = $employee->pegawai->data_sumber;
        $values = [
            'no_reg' => '0000123', 'status_pegawai' => 'PEGAWAI BLUD', 'tempat_lahir' => 'Batam',
            'tanggal_lahir' => '1999-03-30', 'pendidikan' => 'S1', 'tmt' => '2025-01-06',
            'alamat' => "Jalan Mawar\nBatam", 'no_hp' => '081234567890', 'contact_email' => 'baru@example.test',
        ];
        $this->put(route('admin.employees.official.update', $employee), $values + ['is_admin' => true, 'email' => 'ubah-login@example.test'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.employees.edit', $employee).'#data-sumber-resmi');
        $official = $employee->fresh()->pegawai;
        foreach (['no_reg', 'status_pegawai', 'tempat_lahir', 'pendidikan', 'alamat', 'no_hp'] as $field) {
            $this->assertSame($values[$field], $official->$field);
        }
        $this->assertSame('1999-03-30', $official->tanggal_lahir->toDateString());
        $this->assertSame('2025-01-06', $official->tmt->toDateString());
        $this->assertSame('baru@example.test', $official->email);
        $this->assertSame($login, $employee->fresh()->email);
        $this->assertFalse($employee->fresh()->is_admin);
        $this->assertSame($raw, $official->data_sumber);
        $this->get(route('admin.employees.edit', $employee))->assertOk()->assertSee('0000123')->assertSee('baru@example.test');
        $this->assertDatabaseHas('audit_logs', ['action' => 'employees.official_data_updated', 'subject_id' => $official->id]);
    }

    public function test_validation_rejects_duplicate_registration_bad_dates_and_bad_contact_email(): void
    {
        $employee = $this->employee();
        Pegawai::create(['nama' => 'Lain', 'jabatan' => 'Staf', 'no_reg' => '002']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->from(route('admin.employees.edit', $employee))->put(route('admin.employees.official.update', $employee), [
            'no_reg' => '002', 'tanggal_lahir' => '2099-01-01', 'tmt' => 'bukan-tanggal', 'contact_email' => 'bukan-email',
        ])->assertSessionHasErrors(['no_reg', 'tanggal_lahir', 'tmt', 'contact_email'], null, 'official');
        $this->assertSame('001', $employee->pegawai->fresh()->no_reg);
        $this->get(route('admin.employees.edit', $employee))->assertOk()->assertSee('role="alert"', false);
        $this->put(route('admin.employees.official.update', $employee), ['no_reg' => '001'])->assertSessionHasNoErrors();
        $this->assertSame('kontak@example.test', $employee->pegawai->fresh()->email);
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        $employee = $this->employee();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->put(route('admin.employees.official.update', $employee), [
            'no_reg' => '', 'status_pegawai' => '', 'tempat_lahir' => '', 'tanggal_lahir' => '',
            'pendidikan' => '', 'tmt' => '', 'alamat' => '', 'no_hp' => '', 'contact_email' => '',
        ])->assertSessionHasNoErrors();
        $official = $employee->pegawai->fresh();
        $this->assertNull($official->no_reg);
        $this->assertNull($official->tanggal_lahir);
        $this->assertNull($official->email);
    }

    public function test_editing_is_admin_only_and_requires_linked_official_employee(): void
    {
        $employee = $this->employee();
        $this->actingAs($employee)->put(route('admin.employees.official.update', $employee), ['no_reg' => 'Baru'])->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->put(route('admin.employees.official.update', User::factory()->create()), ['no_reg' => 'Baru'])->assertNotFound();
        $this->put(route('admin.employees.official.update', $admin), ['no_reg' => 'Baru'])->assertNotFound();
        $this->assertSame('001', $employee->pegawai->fresh()->no_reg);
    }
}
