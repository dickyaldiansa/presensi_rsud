<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\InstitutionSetting;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceLocationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): User
    {
        InstitutionSetting::current()->update(['verify_face' => false, 'verify_geolocation' => true]);
        $office = Office::create(['name' => 'RSUD', 'latitude' => 1.05, 'longitude' => 103.96, 'radius_meters' => 200]);
        $shift = Shift::where('name', 'Pagi')->firstOrFail();

        return User::factory()->create(['office_id' => $office->id, 'shift_id' => $shift->id, 'employee_category_id' => $shift->employee_category_id]);
    }

    public function test_outside_radius_rejected_for_both_checkin_and_checkout(): void
    {
        $user = $this->employee();
        $payload = ['shift_id' => $user->shift_id, 'latitude' => 1.10, 'longitude' => 103.96, 'accuracy' => 10, 'location_source' => 'gps'];
        $this->actingAs($user)->post('/presensi', $payload)->assertSessionHasErrors('location');
        $this->assertDatabaseCount('attendances', 0);
        $this->actingAs($user)->post('/presensi', array_merge($payload, ['latitude' => 1.05]))->assertSessionHasNoErrors();
        $this->actingAs($user)->post('/presensi', $payload)->assertSessionHasErrors('location');
        $this->assertNull(Attendance::firstOrFail()->check_out_at);
        $this->actingAs($user)->post('/presensi', array_merge($payload, ['latitude' => 1.05]))->assertSessionHasNoErrors();
        $this->assertNotNull(Attendance::firstOrFail()->check_out_at);
    }

    public function test_tunnel_loopback_and_forwarded_lan_addresses_cannot_use_network_fallback(): void
    {
        $user = $this->employee();
        config(['attendance.allow_http_office_network' => true, 'attendance.office_networks' => ['127.0.0.1/32', '::1/128', '192.168.4.0/24']]);
        $payload = ['shift_id' => $user->shift_id, 'latitude' => 1.05, 'longitude' => 103.96, 'location_source' => 'office_network'];
        $this->actingAs($user)->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('/presensi/verifikasi-jaringan')->assertForbidden();
        $this->post('/presensi', $payload)->assertSessionHasErrors('location');
        $this->withServerVariables(['REMOTE_ADDR' => '::1'])->get('/presensi/verifikasi-jaringan')->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.4.25'])->withHeader('X-Forwarded-For', '192.168.4.50')->get('/presensi/verifikasi-jaringan')->assertForbidden();
        $this->post('/presensi', $payload)->assertSessionHasErrors('location');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_direct_office_lan_fallback_still_works(): void
    {
        $user = $this->employee();
        config(['attendance.allow_http_office_network' => true, 'attendance.office_networks' => ['192.168.4.0/24']]);
        $this->actingAs($user)->withServerVariables(['REMOTE_ADDR' => '192.168.4.25'])->get('/presensi/verifikasi-jaringan')->assertOk()->assertJson(['allowed' => true]);
        $this->post('/presensi', ['shift_id' => $user->shift_id, 'latitude' => 0, 'longitude' => 0, 'location_source' => 'office_network'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['check_in_location_source' => 'office_network', 'check_in_distance' => 0]);
    }
}
