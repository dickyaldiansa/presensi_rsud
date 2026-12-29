<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use App\Services\MonthlyAttendanceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 29)->setTime(18, 0));
        Storage::fake('local');
        $office = Office::create(['name' => 'RSUD', 'latitude' => 1.05, 'longitude' => 103.96, 'radius_meters' => 200]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();
        $this->employee = User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'employee_category_id' => $shift->employee_category_id]);
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    private function attendance(): Attendance
    {
        return Attendance::create([
            'user_id' => $this->employee->id, 'office_id' => $this->employee->office_id,
            'shift_id' => $this->employee->shift_id, 'attendance_date' => '2026-12-28',
            'check_in_at' => '2026-12-28 07:00:00', 'check_in_photo' => 'original.jpg',
            'check_in_location_source' => 'gps', 'check_in_latitude' => 1.05,
            'check_in_longitude' => 103.96, 'check_in_distance' => 0,
        ]);
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'attendance_date' => '2026-12-28', 'type' => 'check_out',
            'requested_check_out_at' => '2026-12-28T16:00',
            'reason' => 'Lupa mencatat presensi setelah selesai bertugas.',
        ], $overrides);
    }

    private function submit(array $overrides = []): AttendanceCorrection
    {
        $this->actingAs($this->employee)->post('/koreksi-presensi', $this->data($overrides))->assertSessionHasNoErrors();

        return AttendanceCorrection::latest('id')->firstOrFail();
    }

    public function test_checkout_changes_only_after_admin_approval_and_retains_original_and_audit(): void
    {
        $attendance = $this->attendance();
        $correction = $this->submit(['attachment' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf')]);
        $this->assertNull($attendance->fresh()->check_out_at);
        $this->actingAs($this->employee)->get('/koreksi-presensi')->assertOk()->assertSee('Lupa absen pulang');
        $this->actingAs($this->admin)->get('/admin/koreksi-presensi?status=pending')->assertOk()->assertSee($this->employee->name);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertSessionHasNoErrors();
        $this->assertSame('16:00', $attendance->fresh()->check_out_at->format('H:i'));
        $this->assertSame('original.jpg', $attendance->fresh()->check_in_photo);
        $this->assertSame('correction', $attendance->fresh()->check_out_location_source);
        $correction->refresh();
        $this->assertSame('approved', $correction->status);
        $this->assertNull($correction->original_values['check_out_at']);
        $this->assertSame('original.jpg', $correction->original_values['check_in_photo']);
        $this->assertNotNull($correction->applied_values['check_out_at']);
        $this->assertSame($this->admin->id, $correction->reviewed_by);
        $this->assertTrue(AuditLog::where('action', 'attendance_correction.approved')->exists());
        $report = app(MonthlyAttendanceReport::class)->forEmployee($this->employee, '2026-12');
        $this->assertSame(0, $report['summary']['incomplete']);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertSessionHasErrors('correction');
    }

    public function test_both_missing_creates_attendance_and_recalculates_lateness(): void
    {
        $correction = $this->submit(['type' => 'both', 'shift_id' => $this->employee->shift_id, 'requested_check_in_at' => '2026-12-28T10:00']);
        $this->assertDatabaseCount('attendances', 0);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertSessionHasNoErrors();
        $record = Attendance::firstOrFail();
        $this->assertSame('late', $record->status);
        $this->assertGreaterThan(0, $record->late_minutes);
        $this->assertNull($record->check_in_latitude);
        $this->assertSame('Koreksi disetujui admin', $record->location_label);
        $this->actingAs($this->admin)->get('/admin/laporan-presensi')->assertOk()->assertSee('Koreksi disetujui admin');
    }

    public function test_checkin_only_can_create_an_incomplete_record(): void
    {
        $correction = $this->submit(['type' => 'check_in', 'shift_id' => $this->employee->shift_id, 'requested_check_in_at' => '2026-12-28T07:00']);
        $this->assertNull($correction->requested_check_out_at);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertSessionHasNoErrors();
        $this->assertNull(Attendance::firstOrFail()->check_out_at);
    }

    public function test_overnight_checkout_is_applied_to_original_attendance_date(): void
    {
        $attendance = $this->attendance();
        $attendance->update(['check_in_at' => '2026-12-28 21:00:00']);
        $correction = $this->submit(['requested_check_out_at' => '2026-12-29T07:00']);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertSessionHasNoErrors();
        $this->assertSame('2026-12-28', $attendance->fresh()->attendance_date->toDateString());
        $this->assertSame('2026-12-29 07:00', $attendance->fresh()->check_out_at->format('Y-m-d H:i'));
    }

    public function test_duplicate_future_invalid_time_and_foreign_shift_are_rejected(): void
    {
        $this->actingAs($this->employee)->post('/koreksi-presensi', $this->data())->assertSessionHasErrors('type');
        $this->actingAs($this->employee)->post('/koreksi-presensi', $this->data(['type' => 'both', 'shift_id' => 999999, 'requested_check_in_at' => '2026-12-28T07:00']))->assertSessionHasErrors('shift_id');
        $this->attendance();
        foreach (['2026-12-28T06:00', '2026-12-30T10:00', '2026-12-29T08:00'] as $out) {
            $this->actingAs($this->employee)->post('/koreksi-presensi', $this->data(['requested_check_out_at' => $out]))->assertSessionHasErrors('requested_check_out_at');
        }
        $this->actingAs($this->employee)->post('/koreksi-presensi', $this->data(['attendance_date' => '2026-12-30']))->assertSessionHasErrors('attendance_date');
        $this->submit();
        $this->actingAs($this->employee)->post('/koreksi-presensi', $this->data())->assertSessionHasErrors('attendance_date');
        $this->assertDatabaseCount('attendance_corrections', 1);
    }

    public function test_rejection_and_cancellation_leave_attendance_unchanged(): void
    {
        $attendance = $this->attendance();
        $correction = $this->submit();
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/tolak')->assertSessionHasErrors('review_notes');
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/tolak', ['review_notes' => 'Bukti belum memadai.'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $correction->fresh()->status);
        $next = $this->submit();
        $this->actingAs($this->employee)->delete('/koreksi-presensi/'.$next->id)->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $next->fresh()->status);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$next->id.'/setujui')->assertSessionHasErrors('correction');
        $this->assertNull($attendance->fresh()->check_out_at);
    }

    public function test_attendance_changed_since_submission_is_not_overwritten(): void
    {
        $attendance = $this->attendance();
        $correction = $this->submit();
        $attendance->update(['check_out_at' => '2026-12-28 17:00:00']);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertSessionHasErrors('correction');
        $this->assertSame('17:00', $attendance->fresh()->check_out_at->format('H:i'));
        $this->assertSame('pending', $correction->fresh()->status);
    }

    public function test_checkin_correction_recalculates_lateness_and_accepts_reordered_json_keys(): void
    {
        $attendance = $this->attendance();
        $attendance->update(['check_in_at' => '2026-12-28 10:00:00', 'check_out_at' => '2026-12-28 16:00:00', 'status' => 'late', 'late_minutes' => 180]);
        $correction = $this->submit(['type' => 'check_in', 'requested_check_in_at' => '2026-12-28T07:00']);
        // MySQL JSON may reorder object keys when it persists the snapshot.
        $values = $correction->original_values;
        ksort($values);
        $correction->update(['original_values' => $values]);
        $this->actingAs($this->admin)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertSessionHasNoErrors();
        $attendance->refresh();
        $this->assertSame(0, $attendance->late_minutes);
        $this->assertSame('present', $attendance->status);
        $this->assertSame('16:00', $attendance->check_out_at->format('H:i'));
        $this->assertNull($attendance->check_in_photo);
        $this->assertSame('original.jpg', $correction->fresh()->original_values['check_in_photo']);
    }

    public function test_permissions_protect_review_cancellation_and_private_evidence(): void
    {
        $this->attendance();
        $correction = $this->submit(['attachment' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'), 'status' => 'approved', 'reviewed_by' => $this->employee->id]);
        $this->assertSame('pending', $correction->status);
        $this->assertNull($correction->reviewed_by);
        $this->actingAs($this->employee)->get('/koreksi-presensi/'.$correction->id.'/dokumen')->assertOk();
        $this->actingAs($this->employee)->put('/admin/koreksi-presensi/'.$correction->id.'/setujui')->assertForbidden();
        $this->actingAs($this->employee)->get('/admin/koreksi-presensi')->assertForbidden();
        $other = User::factory()->create();
        $this->actingAs($other)->get('/koreksi-presensi')->assertOk()->assertDontSee($correction->reason);
        $this->actingAs($other)->get('/koreksi-presensi/'.$correction->id.'/dokumen')->assertForbidden();
        $this->actingAs($other)->delete('/koreksi-presensi/'.$correction->id)->assertForbidden();
        $this->actingAs($this->admin)->get('/koreksi-presensi')->assertForbidden();
        $this->actingAs($this->admin)->get('/koreksi-presensi/'.$correction->id.'/dokumen')->assertOk();
    }
}
