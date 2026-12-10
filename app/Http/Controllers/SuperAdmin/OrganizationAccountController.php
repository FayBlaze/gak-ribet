<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\OrganizationRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationAccountController extends Controller
{
    public function __construct(
        private readonly OrganizationRegistrationService $registrationService
    ) {}

    public function create(Organization $organization): View
    {
        $organization->load('users');

        return view('super-admin.organizations.create-account', compact('organization'));
    }

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'temporary_password' => ['nullable', 'string', 'min:8', 'max:64'],
        ]);

        $result = $this->registrationService->createOrganizationAccount($organization, $validated);

        return redirect()
            ->route('super-admin.organizations.accounts.create', $organization)
            ->with('success', "Akun {$result['user']->email} berhasil dibuat.")
            ->with('generated_credentials', [
                'email' => $result['user']->email,
                'password' => $result['temporary_password'],
            ]);
    }
}