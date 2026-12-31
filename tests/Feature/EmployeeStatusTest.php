<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use App\Services\MonthlyAttendanceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_deactivate_and_reactivate_while_history_is_preserved(): void
    {
        $employee = User::factory()->create(['account_status' => 'active', 'remember_token' => 'old-token']);
        $office = Office::create(['name' => 'RSUD', 'latitude' => 1, 'longitude' => 104]);
        $shift = Shift::firstOrFail();
        $attendance = Attendance::create([
            'user_id' => $employee->id, 'office_id' => $office->id, 'shift_id' => $shift->id,
            'attendance_date' => today(), 'check_in_at' => now(), 'status' => 'present', 'late_minutes' => 0,
        ]);
        DB::table('sessions')->insert(['id' => 'employee-session', 'user_id' => $employee->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->from(route('admin.employees.index'))->put(route('admin.employees.status.update', $employee), ['account_status' => 'inactive'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.employees.index'));
        $this->assertSame('inactive', $employee->fresh()->account_status);
        $this->assertNull($employee->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'employee-session']);
        $this->assertDatabaseHas('attendances', ['id' => $attendance->id, 'user_id' => $employee->id]);
        $report = app(MonthlyAttendanceReport::class)->forEmployee($employee, now()->format('Y-m'));
        $this->assertSame(1, $report['summary']['present']);
        $this->get(route('admin.reports.monthly.index', ['user_id' => $employee->id, 'month' => now()->format('Y-m')]))
            ->assertOk()->assertSee($employee->name);
        $this->put(route('admin.employees.status.update', $employee), ['account_status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame('active', $employee->fresh()->account_status);
        foreach (['active', 'inactive'] as $status) {
            $this->assertDatabaseHas('audit_logs', ['action' => 'employees.'.$status, 'subject_id' => $employee->id]);
        }
    }

    public function test_inactive_account_cannot_login_and_can_login_after_reactivation(): void
    {
        $employee = User::factory()->create(['account_status' => 'inactive', 'password' => 'Password123']);
        $this->post('/login', ['login' => $employee->email, 'password' => 'Password123'])
            ->assertSessionHasErrors(['login' => 'Akun Anda telah dinonaktifkan. Hubungi administrator instansi.']);
        $this->assertGuest();
        $employee->update(['account_status' => 'active']);
        $this->post('/login', ['login' => $employee->email, 'password' => 'Password123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($employee);
    }

    public function test_existing_inactive_sessions_cannot_access_dashboard_messages_or_attendance(): void
    {
        $employee = User::factory()->create(['account_status' => 'inactive']);
        foreach (['/dashboard', '/pesan', '/presensi'] as $uri) {
            $this->actingAs($employee)->get($uri)->assertRedirect(route('login'))->assertSessionHasErrors('login');
            $this->assertGuest();
        }
        $this->actingAs($employee)->postJson('/presensi', [])->assertForbidden()
            ->assertJson(['message' => 'Akun Anda telah dinonaktifkan. Hubungi administrator instansi.']);
        $this->assertGuest();
    }

    public function test_status_changes_require_admin_and_do_not_bypass_registration_approval(): void
    {
        $employee = User::factory()->create(['account_status' => 'active']);
        $this->actingAs($employee)->put(route('admin.employees.status.update', $employee), ['account_status' => 'inactive'])->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->put(route('admin.employees.status.update', $admin), ['account_status' => 'inactive'])->assertNotFound();
        foreach (['pending', 'rejected', 'needs_correction'] as $status) {
            $employee->update(['account_status' => $status]);
            $this->put(route('admin.employees.status.update', $employee), ['account_status' => 'active'])->assertSessionHasErrors('account_status');
            $this->assertSame($status, $employee->fresh()->account_status);
        }
        $this->put(route('admin.employees.status.update', $employee), ['account_status' => 'unknown'])->assertSessionHasErrors('account_status');
    }

    public function test_filters_badges_and_actions_reflect_status_and_keep_search(): void
    {
        $active = User::factory()->create(['name' => 'Pegawai Aktif Uji', 'account_status' => 'active']);
        $inactive = User::factory()->create(['name' => 'Pegawai Nonaktif Uji', 'account_status' => 'inactive']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.employees.index'))->assertOk()->assertSee($active->name)->assertSee($inactive->name)
            ->assertSee('Nonaktifkan')->assertSee('Aktifkan kembali');
        $response = $this->get(route('admin.employees.index', ['status' => 'inactive']));
        $response->assertOk()->assertSee($inactive->name)->assertDontSee($active->name);
        $this->assertSame([$inactive->id], $response->viewData('employees')->pluck('id')->all());
        $this->get(route('admin.employees.index', ['status' => 'active', 'search' => 'Nonaktif Uji']))
            ->assertOk()->assertSee('Pegawai tidak ditemukan.');
        $this->getJson(route('admin.employees.index', ['status' => 'invalid']))->assertUnprocessable();
    }
}
