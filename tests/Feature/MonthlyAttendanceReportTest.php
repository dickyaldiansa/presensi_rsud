<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendancePolicy;
use App\Services\MonthlyAttendanceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class MonthlyAttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    private Office $office;

    private Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 9)->setTime(12, 0));
        $this->office = Office::create(['name' => 'RSUD', 'latitude' => 1.05, 'longitude' => 103.96]);
        $this->shift = Shift::where('name', 'Pagi')->firstOrFail();
    }

    private function employee(array $attributes = []): User
    {
        return User::factory()->create(array_replace([
            'office_id' => $this->office->id, 'shift_id' => $this->shift->id,
            'employee_category_id' => $this->shift->employee_category_id, 'department' => 'Rawat Jalan',
        ], $attributes));
    }

    private function attendance(User $user, string $date, int $late = 0, bool $complete = true, ?string $checkout = null): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id, 'office_id' => $this->office->id, 'shift_id' => $this->shift->id,
            'attendance_date' => $date, 'check_in_at' => $date.' 07:30:00',
            'check_out_at' => $complete ? ($checkout ?? $date.' 16:00:00') : null,
            'late_minutes' => $late, 'status' => $late ? 'late' : 'present',
            'check_in_location_source' => 'disabled',
        ]);
    }

    private function leave(User $user, string $start, string $end, string $type = 'leave', string $status = 'approved'): void
    {
        LeaveRequest::create(['user_id' => $user->id, 'start_date' => $start, 'end_date' => $end, 'type' => $type, 'status' => $status, 'reason' => 'Keperluan pegawai', 'leave_category' => $type === 'leave' ? 'annual' : null]);
    }

    private function sheet(TestResponse $response): string
    {
        $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file));
        foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
            $this->assertNotFalse(simplexml_load_string($zip->getFromName($part)), 'Valid XML: '.$part);
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($file);

        return $sheet;
    }

    public function test_monthly_counts_clip_leave_deduplicate_dates_and_do_not_invent_absence(): void
    {
        $user = $this->employee();
        $this->attendance($user, '2026-12-01');
        $this->attendance($user, '2026-12-02', 15);
        $this->attendance($user, '2026-12-03', 50, false);
        $this->attendance($user, '2026-11-30', 999);
        $this->attendance($user, '2026-12-20', 999);
        $this->leave($user, '2026-11-30', '2026-12-01');
        $this->leave($user, '2026-12-04', '2026-12-06');
        $this->leave($user, '2026-12-05', '2026-12-06');
        $this->leave($user, '2026-12-07', '2026-12-07', 'permission');
        $this->leave($user, '2026-12-08', '2026-12-09', 'leave', 'pending');
        $this->leave($user, '2026-12-15', '2026-12-17');
        $report = app(MonthlyAttendanceReport::class)->forEmployee($user, '2026-12');
        $this->assertSame(['present' => 3, 'late_count' => 2, 'late_minutes' => 65, 'early_leave_count' => 0, 'early_leave_minutes' => 0, 'total_minutes' => 65, 'leave' => 3, 'permission' => 1, 'incomplete' => 1, 'no_data' => 2], $report['summary']);
        $this->assertCount(31, $report['days']);
        $days = $report['days']->keyBy(fn ($day) => $day['date']->toDateString());
        $this->assertSame('leave', $days['2026-12-05']['status_key']);
        $this->assertSame('leave', $days['2026-12-06']['status_key']);
        $this->assertSame('no_data', $days['2026-12-08']['status_key']);
        $this->assertSame('future', $days['2026-12-20']['status_key']);
        $this->assertStringContainsString('terjadwal', $days['2026-12-15']['notes']);
        $this->assertStringContainsString('perlu diperiksa', $days['2026-12-01']['notes']);
    }

    public function test_early_departures_are_separate_and_accumulated_in_views_and_exports(): void
    {
        $this->shift->update(['start_time' => '08:00:00', 'end_time' => '16:00:00']);
        $user = $this->employee();
        $record = $this->attendance($user, '2026-12-01', 15, true, '2026-12-01 15:30:00');
        $record->update(['check_in_at' => '2026-12-01 08:15:00']);
        $this->attendance($user, '2026-12-02', 0, true, '2026-12-02 16:00:00');
        $this->attendance($user, '2026-12-03', 0, true, '2026-12-03 17:00:00');
        $this->attendance($user, '2026-12-04', 5, false);
        $service = app(MonthlyAttendanceReport::class);
        $report = $service->forEmployee($user, '2026-12');
        $this->assertSame(20, $report['summary']['late_minutes']);
        $this->assertSame(30, $report['summary']['early_leave_minutes']);
        $this->assertSame(50, $report['summary']['total_minutes']);
        $this->assertSame(1, $report['summary']['early_leave_count']);
        $this->assertSame(45, $report['days'][0]['total_minutes']);
        $this->assertSame('Terlambat · Pulang cepat', $report['days'][0]['status']);
        $this->assertSame(0, $report['days'][1]['early_leave_minutes']);
        $this->assertSame(0, $report['days'][2]['early_leave_minutes']);
        $this->assertNull($report['days'][3]['early_leave_minutes']);
        $this->assertSame([15, 30, 45], array_slice($service->detailTable($report)[1], 6, 3));
        $this->assertSame([20, 30, 50], array_slice(collect($service->detailTable($report))->last(), 6, 3));
        $this->assertSame([1, 30, 50], array_slice($service->summaryTable(collect([$report]))[1], 7, 3));
        $this->actingAs($user)->get('/riwayat/bulanan?month=2026-12')->assertOk()
            ->assertSee('Pulang cepat')->assertSee('Akumulasi')->assertSee('45 menit');
        $sheet = $this->sheet($this->actingAs($user)->get('/riwayat/bulanan/excel?month=2026-12'));
        $this->assertStringContainsString('Pulang cepat (menit)', $sheet);
        $this->assertStringContainsString('Akumulasi (menit)', $sheet);
        $this->actingAs($user)->get('/riwayat/bulanan/cetak?month=2026-12')->assertOk()
            ->assertSee('Pulang cepat (menit)')->assertSee('Akumulasi (menit)');
    }

    public function test_early_departure_handles_overnight_shifts_missing_schedules_and_nonoverlapping_minutes(): void
    {
        $this->shift->update(['start_time' => '21:00:00', 'end_time' => '07:00:00']);
        $user = $this->employee();
        $record = $this->attendance($user, '2026-11-30', 0, true, '2026-12-01 06:30:00');
        $record->update(['check_in_at' => '2026-11-30 21:00:00']);
        $policy = app(AttendancePolicy::class);
        $this->assertSame(30, $policy->earlyLeaveMinutes($record));
        $record->check_out_at = '2026-11-30 23:00:00';
        $this->assertSame(480, $policy->earlyLeaveMinutes($record));
        $record->check_out_at = '2026-12-01 07:00:00';
        $this->assertSame(0, $policy->earlyLeaveMinutes($record));
        $this->assertSame(30, app(MonthlyAttendanceReport::class)->forEmployee($user, '2026-11')['summary']['early_leave_minutes']);
        $record->shift->start_time = '08:00:00';
        $record->shift->end_time = '16:00:00';
        $record->check_in_at = '2026-11-30 07:00:00';
        $record->check_out_at = '2026-11-30 07:01:00';
        $this->assertSame(480, $policy->earlyLeaveMinutes($record));
        $record->check_in_at = '2026-11-30 17:00:00';
        $record->check_out_at = '2026-11-30 17:01:00';
        $this->assertSame(0, $policy->earlyLeaveMinutes($record));
        $record->setRelation('shift', null);
        $this->assertNull($policy->earlyLeaveMinutes($record));
        $record->update(['shift_id' => null]);
        $day = app(MonthlyAttendanceReport::class)->forEmployee($user, '2026-11')['days'][29];
        $this->assertNull($day['early_leave_minutes']);
        $this->assertStringContainsString('Jadwal shift tidak tersedia', $day['notes']);
    }

    public function test_leap_month_future_month_and_overnight_checkout_are_handled(): void
    {
        $user = $this->employee();
        $service = app(MonthlyAttendanceReport::class);
        $this->assertCount(29, $service->forEmployee($user, '2024-02')['days']);
        $future = $service->forEmployee($user, '2027-01');
        $this->assertSame(0, array_sum($future['summary']));
        $this->assertSame(['future'], $future['days']->pluck('status_key')->unique()->values()->all());
        $this->attendance($user, '2026-11-30', 0, true, '2026-12-01 07:00:00');
        $report = $service->forEmployee($user, '2026-11');
        $this->assertSame(1, $report['summary']['present']);
        $this->assertSame('01/12 07:00', $service->detailTable($report)[30][4]);
        $this->assertSame(0, $service->forEmployee($user, '2026-12')['summary']['present']);
    }

    public function test_employee_sees_month_list_and_can_only_view_own_detail(): void
    {
        $owner = $this->employee(['name' => 'Pegawai Sendiri']);
        $other = $this->employee(['name' => 'Pegawai Rahasia']);
        $this->attendance($owner, '2026-11-01', 12);
        $this->attendance($other, '2026-12-01', 99);
        $this->actingAs($owner)->get('/riwayat')->assertOk()->assertSee('November 2026')->assertSee('Desember 2026');
        $this->actingAs($owner)->get('/riwayat?month=2026-11')->assertRedirect(route('attendance.history.month', ['month' => '2026-11']));
        $response = $this->actingAs($owner)->get('/riwayat/bulanan?month=2026-11&user_id='.$other->id);
        $response->assertOk()->assertSee('Pegawai Sendiri')->assertDontSee('Pegawai Rahasia')->assertSee('Belum ada data');
        $this->assertSame($owner->id, $response->viewData('report')['employee']->id);
        $this->assertSame(12, $response->viewData('report')['summary']['late_minutes']);
        foreach (['/admin/rekap-presensi', '/admin/rekap-presensi/excel', '/admin/rekap-presensi/cetak', '/admin/rekap-presensi/'.$other->id, '/admin/rekap-presensi/'.$other->id.'/excel', '/admin/rekap-presensi/'.$other->id.'/cetak'] as $uri) {
            $this->actingAs($owner)->get($uri)->assertForbidden();
        }
    }

    public function test_admin_filters_include_zero_attendance_employees_and_keep_period_in_detail_links(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $one = $this->employee(['name' => 'Pegawai Alpha', 'department' => 'Rawat Jalan']);
        $two = $this->employee(['name' => 'Pegawai Beta', 'department' => 'Rawat Inap']);
        $this->employee(['name' => 'Belum Disetujui', 'account_status' => 'pending']);
        $this->attendance($two, '2026-12-01', 30);
        $response = $this->actingAs($admin)->get('/admin/rekap-presensi?month=2026-12&department=Rawat%20Jalan');
        $response->assertOk()->assertSee('Pegawai Alpha')->assertSee(route('admin.reports.monthly.show', ['employee' => $one->id, 'month' => '2026-12']), false);
        $this->assertCount(1, $response->viewData('reports'));
        $this->assertSame(0, $response->viewData('reports')->first()['summary']['present']);
        $response = $this->actingAs($admin)->get('/admin/rekap-presensi?month=2026-12&user_id='.$two->id);
        $this->assertCount(1, $response->viewData('reports'));
        $this->assertSame(30, $response->viewData('reports')->first()['summary']['late_minutes']);
        $this->actingAs($admin)->get('/admin/rekap-presensi/'.$two->id.'?month=2026-12')->assertOk()->assertSee('Pegawai Beta');
        $this->actingAs($admin)->get('/admin/rekap-presensi/'.$admin->id)->assertNotFound();
    }

    public function test_bad_months_are_rejected_without_parsing_errors(): void
    {
        $user = $this->employee();
        foreach (['2026-13', '2026-00', 'garbage', '2026-12-01'] as $month) {
            $this->actingAs($user)->getJson('/riwayat/bulanan?month='.$month)->assertUnprocessable()->assertJsonValidationErrors('month');
            $this->actingAs($user)->getJson('/riwayat?month='.$month)->assertUnprocessable()->assertJsonValidationErrors('month');
        }
    }

    public function test_excel_is_real_xlsx_preserves_nik_and_treats_formulas_as_text(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = $this->employee(['name' => '=2+2 <Tim>', 'employee_id' => '0012345678901234']);
        $other = $this->employee(['name' => 'Pegawai Tidak Dipilih']);
        $this->attendance($owner, '2026-12-01', 15);
        $response = $this->actingAs($admin)->get('/admin/rekap-presensi/excel?month=2026-12&user_id='.$owner->id);
        $response->assertDownload('rekap-presensi-2026-12.xlsx');
        $sheet = $this->sheet($response);
        $this->assertStringContainsString('0012345678901234', $sheet);
        $this->assertStringContainsString('=2+2 &lt;Tim&gt;', $sheet);
        $this->assertStringContainsString('t="inlineStr"', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertStringNotContainsString($other->name, $sheet);
        $response = $this->actingAs($owner)->get('/riwayat/bulanan/excel?month=2026-12&user_id='.$other->id);
        $sheet = $this->sheet($response);
        $this->assertStringContainsString('0012345678901234', $sheet);
        $this->assertStringNotContainsString($other->name, $sheet);
        $this->assertStringContainsString('31-12-2026', $sheet);
    }

    public function test_print_pages_apply_filters_and_never_expose_other_employee_data(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = $this->employee(['name' => 'Pegawai Alpha']);
        $other = $this->employee(['name' => 'Pegawai Beta']);
        $this->actingAs($admin)->get('/admin/rekap-presensi/cetak?month=2026-12&user_id='.$owner->id)
            ->assertOk()->assertSee($owner->name)->assertDontSee($other->name)->assertSee('window.print()', false)->assertSee('Simpan sebagai PDF');
        $this->actingAs($admin)->get('/admin/rekap-presensi/'.$owner->id.'/cetak?month=2026-12')->assertOk()->assertSee($owner->name);
        $this->actingAs($owner)->get('/riwayat/bulanan/cetak?month=2026-12&user_id='.$other->id)
            ->assertOk()->assertSee($owner->name)->assertDontSee($other->name)->assertSee('Belum berlangsung');
        $sheet = $this->sheet($this->actingAs($admin)->get('/admin/rekap-presensi/'.$owner->id.'/excel?month=2026-12'));
        $this->assertStringContainsString($owner->name, $sheet);
        $this->assertStringNotContainsString($other->name, $sheet);
    }
}
