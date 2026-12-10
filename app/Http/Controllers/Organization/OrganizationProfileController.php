<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $organization = $request->user()->organization;
        abort_unless($organization, 403);

        return view('organization.profile', compact('organization'));
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = $request->user()->organization;
        abort_unless($organization, 403);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:1000'],
            'contact_person' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $organization->update($validated);

        return back()->with('success', 'Profil organisasi berhasil diperbarui.');
    }
}