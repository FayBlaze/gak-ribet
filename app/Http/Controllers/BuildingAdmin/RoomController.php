<?php

namespace App\Http\Controllers\BuildingAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $allowedBuildingIds = $user->isSuperAdmin()
            ? Building::pluck('id')
            : $user->managedBuildings()->pluck('buildings.id');

        $rooms = Room::with('building')
            ->whereIn('building_id', $allowedBuildingIds)
            ->when($request->filled('building_id'), fn ($q) => $q->where('building_id', $request->input('building_id')))
            ->orderBy('building_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $buildings = Building::whereIn('id', $allowedBuildingIds)->orderBy('name')->get();

        return view('building-admin.rooms.index', compact('rooms', 'buildings'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $buildings = $user->isSuperAdmin()
            ? Building::orderBy('name')->get()
            : $user->managedBuildings()->orderBy('name')->get();

        return view('building-admin.rooms.form', [
            'room' => new Room,
            'buildings' => $buildings,
        ]);
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('rooms', 'public')
            : null;

        Room::create([
            'building_id' => (int) $request->input('building_id'),
            'name' => $request->input('name'),
            'code' => $request->input('code'),
            'capacity' => (int) $request->input('capacity'),
            'facilities' => $request->facilitiesArray(),
            'description' => $request->input('description'),
            'photo_path' => $photoPath,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('manage.rooms.index')
            ->with('success', 'Ruang kelas berhasil ditambahkan.');
    }

    public function edit(Request $request, Room $room): View
    {
        $this->authorize('update', $room);
        $user = $request->user();
        $buildings = $user->isSuperAdmin()
            ? Building::orderBy('name')->get()
            : $user->managedBuildings()->orderBy('name')->get();

        return view('building-admin.rooms.form', compact('room', 'buildings'));
    }

    public function update(StoreRoomRequest $request, Room $room): RedirectResponse
    {
        $this->authorize('update', $room);

        $data = [
            'building_id' => (int) $request->input('building_id'),
            'name' => $request->input('name'),
            'code' => $request->input('code'),
            'capacity' => (int) $request->input('capacity'),
            'facilities' => $request->facilitiesArray(),
            'description' => $request->input('description'),
            'is_active' => $request->boolean('is_active', false),
        ];

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('rooms', 'public');
        }

        $room->update($data);

        return redirect()->route('manage.rooms.index')
            ->with('success', 'Ruang kelas berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $this->authorize('delete', $room);

        if ($room->reservations()->exists()) {
            $room->update(['is_active' => false]);
        }

        $room->delete();

        return redirect()->route('manage.rooms.index')
            ->with('success', 'Ruang kelas berhasil diarsipkan.');
    }
}