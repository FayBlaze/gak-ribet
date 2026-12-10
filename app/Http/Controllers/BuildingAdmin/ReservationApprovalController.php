<?php

namespace App\Http\Controllers\BuildingAdmin;

use App\Enums\ReservationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectReservationRequest;
use App\Models\Building;
use App\Models\Reservation;
use App\Services\AvailabilityService;
use App\Services\ReservationApprovalService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationApprovalController extends Controller
{
    public function __construct(
        private readonly ReservationApprovalService $approvalService,
        private readonly AvailabilityService $availabilityService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $buildingIds = $user->isSuperAdmin()
            ? Building::pluck('id')
            : $user->managedBuildings()->pluck('buildings.id');

        $reservations = Reservation::with(['organization', 'building', 'room', 'requester', 'decider'])
            ->whereIn('building_id', $buildingIds)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('building_id'), fn ($q) => $q->where('building_id', $request->input('building_id')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $buildings = Building::whereIn('id', $buildingIds)->orderBy('name')->get();

        return view('building-admin.reservations.index', compact('reservations', 'buildings'));
    }

    public function show(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);
        $reservation->load(['organization', 'requester', 'building', 'room', 'decider', 'logs.actor']);

        $hasLiveConflict = $this->availabilityService->hasConflict(
            $reservation->reservation_type,
            $reservation->building_id,
            $reservation->room_id,
            CarbonImmutable::instance($reservation->start_at),
            CarbonImmutable::instance($reservation->end_at),
            $reservation->id
        );

        $approvedRoomsInRange = $reservation->reservation_type === ReservationType::BUILDING
            ? $this->availabilityService->getApprovedRoomReservationsInBuilding(
                $reservation->building_id,
                CarbonImmutable::instance($reservation->start_at),
                CarbonImmutable::instance($reservation->end_at)
            )
            : collect();

        return view('building-admin.reservations.show', compact('reservation', 'hasLiveConflict', 'approvedRoomsInRange'));
    }

    public function approve(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('decide', $reservation);
        $this->approvalService->approve($reservation, $request->user(), $request->input('note'));

        return redirect()
            ->route('manage.reservations.show', $reservation)
            ->with('success', "Reservasi {$reservation->reference_code} berhasil disetujui.");
    }

    public function reject(RejectReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $this->approvalService->reject($reservation, $request->user(), $request->validated('rejection_reason'));

        return redirect()
            ->route('manage.reservations.show', $reservation)
            ->with('success', "Reservasi {$reservation->reference_code} ditolak.");
    }
}