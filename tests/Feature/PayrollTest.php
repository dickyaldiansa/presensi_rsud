<?php

namespace Tests\Feature;

use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\PayrollProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_open_payroll_management(): void
    {
        $employee = User::factory()->create(['is_admin' => false, 'account_status' => 'active']);

        $this->actingAs($employee)->get(route('admin.payroll.index'))->assertForbidden();
    }

    public function test_admin_can_generate_and_finalize_payroll_then_employee_can_open_slip(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employee = User::factory()->create([
            'is_admin' => false,
            'account_status' => 'active',
            'employee_id' => 'PEG-001',
            'department' => 'Keuangan',
            'position' => 'Staf',
        ]);
        PayrollProfile::create([
            'user_id' => $employee->id,
            'base_salary' => 5_000_000,
            'fixed_allowance' => 1_000_000,
            'overtime_hourly_rate' => 25_000,
            'pph21_rate' => 5,
            'bpjs_health_rate' => 1,
            'bpjs_employment_rate' => 2,
        ]);

        $this->actingAs($admin)->post(route('admin.payroll.generate'), [
            'period_start' => '2026-08-01',
            'period_end' => '2026-08-31',
        ])->assertRedirect();

        $period = PayrollPeriod::firstOrFail();
        $item = PayrollItem::firstOrFail();
        $this->assertSame(5_520_000, $item->net_salary);
        $this->actingAs($employee)->get(route('payroll.show', $item))->assertNotFound();

        $this->actingAs($admin)->put(route('admin.payroll.finalize', $period))->assertRedirect();
        $this->actingAs($employee)->get(route('payroll.show', $item))->assertOk()->assertSee('5.520.000');
    }

    public function test_employee_cannot_open_another_employees_slip(): void
    {
        $employee = User::factory()->create(['is_admin' => false, 'account_status' => 'active']);
        $other = User::factory()->create(['is_admin' => false, 'account_status' => 'active']);
        $period = PayrollPeriod::create([
            'period_start' => '2026-08-01', 'period_end' => '2026-08-31', 'status' => 'finalized',
        ]);
        $item = PayrollItem::create([
            'payroll_period_id' => $period->id, 'user_id' => $other->id,
            'employee_name' => $other->name, 'gross_salary' => 1_000_000, 'net_salary' => 1_000_000,
        ]);

        $this->actingAs($employee)->get(route('payroll.show', $item))->assertNotFound();
    }
}
