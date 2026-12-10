<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationApplicationRequest;
use App\Services\OrganizationRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicApplicationController extends Controller
{
    public function __construct(
        private readonly OrganizationRegistrationService $registrationService
    ) {}

    public function create(): View
    {
        return view('public.applications.create');
    }

    public function store(StoreOrganizationApplicationRequest $request): RedirectResponse
    {
        $this->registrationService->submitApplication(
            $request->validated(),
            $request->file('document')
        );

        return redirect()
            ->route('public.applications.create')
            ->with('success', 'Pengajuan registrasi organisasi berhasil dikirim. Tim admin akan memverifikasi data Anda dan menghubungi kontak yang terdaftar.');
    }
}