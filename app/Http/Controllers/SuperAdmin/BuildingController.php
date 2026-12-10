<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBuildingRequest;
use App\Models\Building;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BuildingController extends Controller
{
    public function index(): View
    {
        $buildings = Building::with(['admins:id,name,email'])
            ->withCount(['rooms', 'reservations'])
            ->latest()
            ->paginate(12);

        return view('super-admin.buildings.index', compact('buildings'));
    }

    public function create(): View
    {
        $buildingAdmins = User::where('role', UserRole::BUILDING_ADMIN)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('super-admin.buildings.form', [
            'building' => new Building,
            'buildingAdmins' => $buildingAdmins,
        ]);
    }

    public function store(StoreBuildingRequest $request): RedirectResponse
    {
        $this->authorize('create', Building::class);

        DB::transaction(function () use ($request) {
            $slug = Str::slug($request->string('name')->toString());
            if (Building::withTrashed()->where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }

            $photoPath = $request->hasFile('photo')
                ? $request->file('photo')->store('buildings', 'public')
                : null;

            $building = Building::create([
                'name' => $request->input('name'),
                'slug' => $slug,
                'location' => $request->input('location'),
                'description' => $request->input('description'),
                'capacity' => (int) $request->input('capacity'),
                'facilities' => $request->facilitiesArray(),
                'photo_path' => $photoPath,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($request->filled('admin_ids')) {
                $validAdminIds = User::whereIn('id', $request->input('admin_ids'))
                    ->where('role', UserRole::BUILDING_ADMIN)
                    ->pluck('id');
                $building->admins()->sync($validAdminIds);
            }
        });

        return redirect()->route('super-admin.buildings.index')
            ->with('success', 'Gedung berhasil ditambahkan.');
    }

    public function edit(Building $building): View
    {
        $this->authorize('update', $building);
        $building->load('admins:id');
        $buildingAdmins = User::where('role', UserRole::BUILDING_ADMIN)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('super-admin.buildings.form', compact('building', 'buildingAdmins'));
    }

    public function update(StoreBuildingRequest $request, Building $building): RedirectResponse
    {
        $this->authorize('update', $building);

        DB::transaction(function () use ($request, $building) {
            $data = [
                'name' => $request->input('name'),
                'location' => $request->input('location'),
                'description' => $request->input('description'),
                'capacity' => (int) $request->input('capacity'),
                'facilities' => $request->facilitiesArray(),
                'is_active' => $request->boolean('is_active', false),
            ];

            if ($request->hasFile('photo')) {
                $data['photo_path'] = $request->file('photo')->store('buildings', 'public');
            }

            $building->update($data);

            $validAdminIds = User::whereIn('id', $request->input('admin_ids', []))
                ->where('role', UserRole::BUILDING_ADMIN)
                ->pluck('id');
            $building->admins()->sync($validAdminIds);
        });

        return redirect()->route('super-admin.buildings.index')
            ->with('success', 'Data gedung berhasil diperbarui.');
    }

    public function destroy(Building $building): RedirectResponse
    {
        $this->authorize('delete', $building);

        if ($building->reservations()->exists()) {
            $building->update(['is_active' => false]);
            $building->delete(); // Soft delete menjaga integritas riwayat reservasi

            return redirect()->route('super-admin.buildings.index')
                ->with('success', 'Gedung dinonaktifkan dan diarsipkan (soft delete) karena memiliki riwayat reservasi.');
        }

        $building->delete();

        return redirect()->route('super-admin.buildings.index')
            ->with('success', 'Gedung berhasil dihapus.');
    }
}