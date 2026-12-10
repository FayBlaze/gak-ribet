<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\OrganizationApplication;
use App\Services\OrganizationRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizationApplicationController extends Controller
{
    public function __construct(
        private readonly OrganizationRegistrationService $registrationService
    ) {}

    public function index(Request $request): View
    {
        $applications = OrganizationApplication::query()
            ->with(['reviewer', 'organization'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('super-admin.applications.index', compact('applications'));
    }

    public function show(OrganizationApplication $application): View
    {
        $application->load(['reviewer', 'organization.users']);

        return view('super-admin.applications.show', compact('application'));
    }

    public function approve(Request $request, OrganizationApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);
        $organization = $this->registrationService->approveApplication($application, $request->user());

        return redirect()
            ->route('super-admin.organizations.accounts.create', $organization)
            ->with('success', "Organisasi {$organization->name} disetujui. Silakan buat akun pengguna untuk organisasi ini.");
    }

    public function reject(Request $request, OrganizationApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->registrationService->rejectApplication($application, $request->user(), $validated['rejection_reason']);

        return redirect()
            ->route('super-admin.applications.index')
            ->with('success', 'Pengajuan organisasi ditolak dan alasan telah disimpan.');
    }

    public function downloadDocument(OrganizationApplication $application): StreamedResponse
    {
        $this->authorize('review', $application);
        abort_unless($application->document_path && Storage::disk('local')->exists($application->document_path), 404);

        return Storage::disk('local')->download($application->document_path);
    }
}