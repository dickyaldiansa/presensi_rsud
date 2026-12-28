<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevicePermissionsPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_allows_same_origin_geolocation(): void
    {
        $this->get('/')->assertOk()->assertHeader('Permissions-Policy', 'geolocation=(self)');
    }

    public function test_gps_settings_and_device_test_allow_same_origin_geolocation(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        foreach (['/admin/pengaturan-lokasi', '/uji-perangkat'] as $url) {
            $this->get($url)->assertOk()->assertHeader('Permissions-Policy', 'geolocation=(self)');
        }
    }
}
