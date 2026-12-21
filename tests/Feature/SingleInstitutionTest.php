<?php

namespace Tests\Feature;

use App\Models\InstitutionSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SingleInstitutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_has_one_institution_and_no_company_tenancy_columns(): void
    {
        $this->assertSame(1, InstitutionSetting::count());
        $this->assertSame('Nama Instansi', InstitutionSetting::current()->name);
        $this->assertFalse(Schema::hasTable('companies'));

        foreach (['users', 'offices', 'shifts', 'attendances', 'employee_categories', 'messages'] as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'company_id'));
        }
    }

    public function test_company_registration_route_is_not_available(): void
    {
        $this->get('/registrasi')->assertNotFound();
        $this->post('/registrasi')->assertNotFound();
    }

    public function test_employee_id_is_unique_for_the_institution_and_can_be_used_to_login(): void
    {
        $user = User::factory()->create([
            'employee_id' => 'INST-001',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'login' => 'INST-001',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_update_institution_profile_and_logo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->put('/admin/profil-instansi', [
            'name' => 'Instansi Kota Batam',
            'address' => 'Batam',
            'logo' => UploadedFile::fake()->image('logo.png', 400, 400),
        ])->assertRedirect()->assertSessionHas('success');

        $institution = InstitutionSetting::current();
        $this->assertSame('Instansi Kota Batam', $institution->name);
        $this->assertNotNull($institution->logo_path);
        Storage::disk('public')->assertExists($institution->logo_path);
    }
}
