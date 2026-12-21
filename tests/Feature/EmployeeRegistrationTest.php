<?php

namespace Tests\Feature;

use App\Models\EmployeeCategory;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_register_then_login_after_admin_approval(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $shift = Shift::whereNotNull('employee_category_id')->firstOrFail();
        $category = EmployeeCategory::findOrFail($shift->employee_category_id);
        $office = Office::create([
            'name' => 'Instansi Pusat',
            'latitude' => 1.05,
            'longitude' => 103.96,
            'radius_meters' => 100,
        ]);

        $this->post(route('employee-register.store'), $this->registrationData())
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $employee = User::where('email', 'pegawai.baru@example.test')->firstOrFail();
        $this->assertSame('pending', $employee->account_status);
        $employee->markEmailAsVerified();

        $this->post(route('login.store'), [
            'login' => $employee->email,
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('login');

        $this->actingAs($admin)->get(route('admin.registrations.index'))
            ->assertOk()
            ->assertSee($employee->name);

        $this->actingAs($admin)->put(route('admin.registrations.approve', $employee), [
            'employee_category_id' => $category->id,
            'office_id' => $office->id,
            'shift_id' => $shift->id,
        ])->assertRedirect();

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'login' => $employee->employee_id,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($employee->fresh());
    }

    public function test_registration_requires_unique_employee_id_and_email(): void
    {
        User::factory()->create([
            'employee_id' => 'PGW-2026',
            'email' => 'pegawai.baru@example.test',
        ]);

        $this->post(route('employee-register.store'), $this->registrationData())
            ->assertSessionHasErrors(['employee_id', 'email']);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pegawai Baru',
            'employee_id' => 'PGW-2026',
            'email' => 'pegawai.baru@example.test',
            'department' => 'Operasional',
            'position' => 'Staf',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'privacy_consent' => '1',
            'biometric_consent' => '1',
        ], $overrides);
    }
}
