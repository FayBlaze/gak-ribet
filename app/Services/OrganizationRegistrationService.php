<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\User;
use App\Notifications\OrganizationAccountCreatedNotification;
use App\Notifications\OrganizationApplicationApprovedNotification;
use App\Notifications\OrganizationApplicationRejectedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizationRegistrationService
{
    public function submitApplication(array $data, ?UploadedFile $document = null): OrganizationApplication
    {
        $documentPath = $document
            ? $document->store('organization-documents', 'local')
            : null;

        return OrganizationApplication::create([
            'organization_name' => $data['organization_name'],
            'organization_type' => $data['organization_type'],
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'],
            'address' => $data['address'],
            'contact_person' => $data['contact_person'],
            'description' => $data['description'] ?? null,
            'document_path' => $documentPath,
            'status' => ApplicationStatus::PENDING,
        ]);
    }

    /**
     * Super Admin menyetujui pengajuan -> membuat entitas Organization terverifikasi.
     * Pembuatan akun pengguna tetap dilakukan manual oleh Super Admin pada langkah terpisah/lanjutan.
     */
    public function approveApplication(OrganizationApplication $application, User $admin): Organization
    {
        if ($application->status !== ApplicationStatus::PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan organisasi ini sudah diproses.',
            ]);
        }

        if (Organization::where('email', $application->email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Organisasi dengan email tersebut sudah terdaftar.',
            ]);
        }

        $organization = DB::transaction(function () use ($application, $admin) {
            $slug = Str::slug($application->organization_name);
            if (Organization::where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }

            $organization = Organization::create([
                'name' => $application->organization_name,
                'slug' => $slug,
                'type' => $application->organization_type,
                'email' => $application->email,
                'phone' => $application->phone,
                'address' => $application->address,
                'contact_person' => $application->contact_person,
                'description' => $application->description,
                'legal_document_path' => $application->document_path,
                'is_active' => true,
                'verified_at' => now(),
            ]);

            $application->update([
                'status' => ApplicationStatus::APPROVED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'organization_id' => $organization->id,
                'rejection_reason' => null,
            ]);

            return $organization;
        });

        // Simpan notifikasi audit untuk admin & kirim email jika mail aktif
        $admin->notify(new OrganizationApplicationApprovedNotification($application->refresh()));
        Notification::route('mail', $organization->email)
            ->notify(new OrganizationApplicationApprovedNotification($application));

        return $organization;
    }

    public function rejectApplication(OrganizationApplication $application, User $admin, string $reason): OrganizationApplication
    {
        if ($application->status !== ApplicationStatus::PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan organisasi ini sudah diproses.',
            ]);
        }

        $application->update([
            'status' => ApplicationStatus::REJECTED,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $admin->notify(new OrganizationApplicationRejectedNotification($application));
        Notification::route('mail', $application->email)
            ->notify(new OrganizationApplicationRejectedNotification($application));

        return $application->refresh();
    }

    /**
     * Super Admin membuat akun pengguna secara manual untuk organisasi terverifikasi.
     * Password di-hash otomatis oleh cast 'hashed' di User model; must_change_password = true.
     */
    public function createOrganizationAccount(Organization $organization, array $data): array
    {
        if (! $organization->isVerified()) {
            throw ValidationException::withMessages([
                'organization_id' => 'Organisasi belum terverifikasi atau sedang nonaktif.',
            ]);
        }

        $temporaryPassword = $data['temporary_password'] ?? Str::password(12, symbols: false);

        $user = User::create([
            'organization_id' => $organization->id,
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? $organization->phone,
            'password' => $temporaryPassword,
            'role' => UserRole::ORGANIZATION_USER,
            'is_active' => true,
            'must_change_password' => true,
            'email_verified_at' => now(),
        ]);

        $user->notify(new OrganizationAccountCreatedNotification($user, $organization));

        return [
            'user' => $user,
            'temporary_password' => $temporaryPassword, // Hanya ditampilkan sekali di flash session untuk diserahkan secara aman
        ];
    }
}