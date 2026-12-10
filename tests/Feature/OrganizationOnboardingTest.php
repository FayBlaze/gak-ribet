<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_submit_organization_application_with_document(): void
    {
        Storage::fake('local');

        $response = $this->post(route('public.applications.store'), [
            'organization_name' => 'Komunitas Literasi Nusantara',
            'organization_type' => 'komunitas',
            'email' => 'info@literasi.or.id',
            'phone' => '08123456789',
            'address' => 'Jl. Merdeka No. 1',
            'contact_person' => 'Dewi Sartika',
            'description' => 'Komunitas baca publik.',
            'document' => UploadedFile::fake()->create('akta.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect(route('public.applications.create'));
        $this->assertDatabaseHas('organization_applications', [
            'organization_name' => 'Komunitas Literasi Nusantara',
            'status' => ApplicationStatus::PENDING->value,
        ]);
    }

    public function test_super_admin_can_approve_application_and_manually_create_account_with_force_password_change(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'must_change_password' => false]);
        $application = OrganizationApplication::create([
            'organization_name' => 'Yayasan Cendekia',
            'organization_type' => 'yayasan',
            'email' => 'admin@cendekia.or.id',
            'phone' => '0812000111',
            'address' => 'Jakarta',
            'contact_person' => 'Rudi',
            'status' => ApplicationStatus::PENDING,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.applications.approve', $application))
            ->assertRedirect();

        $organization = Organization::where('email', 'admin@cendekia.or.id')->firstOrFail();
        $this->assertNotNull($organization->verified_at);

        // Pembuatan akun manual oleh Super Admin
        $this->actingAs($superAdmin)
            ->post(route('super-admin.organizations.accounts.store', $organization), [
                'name' => 'Rudi Hartono',
                'email' => 'rudi@cendekia.or.id',
                'temporary_password' => 'TempPass123!',
            ])
            ->assertRedirect();

        $orgUser = User::where('email', 'rudi@cendekia.or.id')->firstOrFail();
        $this->assertTrue($orgUser->must_change_password);
        $this->assertEquals($organization->id, $orgUser->organization_id);

        // Login pertama diarahkan ke halaman wajib ganti password
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => 'rudi@cendekia.or.id',
            'password' => 'TempPass123!',
        ])->assertRedirect(route('password.force.edit'));
    }

    public function test_super_admin_rejection_stores_reason_and_preserves_history(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SUPER_ADMIN]);
        $application = OrganizationApplication::create([
            'organization_name' => 'Organisasi Tanpa Legalitas',
            'organization_type' => 'lainnya',
            'email' => 'invalid@org.test',
            'phone' => '0812999888',
            'address' => 'Bandung',
            'contact_person' => 'Anon',
            'status' => ApplicationStatus::PENDING,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.applications.reject', $application), [
                'rejection_reason' => 'Dokumen legalitas organisasi belum lengkap.',
            ])
            ->assertRedirect(route('super-admin.applications.index'));

        $this->assertDatabaseHas('organization_applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::REJECTED->value,
            'rejection_reason' => 'Dokumen legalitas organisasi belum lengkap.',
        ]);
    }
}