<?php

namespace App\Http\Controllers\BuildingAdmin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuildingAdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $buildings = $user->isSuperAdmin()
            ? \App\Models\Building::withCount('rooms')->get()
            : $user->managedBuildings()->withCount('rooms')->get();

        $buildingIds = $buildings->pluck('id');

        $stats = [
            'managed_buildings' => $buildings->count(),
            'pending_reservations' => Reservation::whereIn('building_id', $buildingIds)
                ->where('status', ReservationStatus::PENDING)->count(),
            'approved_reservations' => Reservation::whereIn('building_id', $buildingIds)
                ->where('status', ReservationStatus::APPROVED)->count(),
        ];

        $pendingQueue = Reservation::with(['organization', 'building', 'room', 'requester'])
            ->whereIn('building_id', $buildingIds)
            ->where('status', ReservationStatus::PENDING)
            ->orderBy('start_at')
            ->take(10)
            ->get();

        $recentDecisions = Reservation::with(['organization', 'building', 'room', 'decider'])
            ->whereIn('building_id', $buildingIds)
            ->whereIn('status', [ReservationStatus::APPROVED, ReservationStatus::REJECTED])
            ->latest('decided_at')
            ->take(10)
            ->get();

        return view('building-admin.dashboard', compact('buildings', 'stats', 'pendingQueue', 'recentDecisions'));
    }
}