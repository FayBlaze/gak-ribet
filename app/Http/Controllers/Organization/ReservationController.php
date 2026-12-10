<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Building;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService
    ) {}

    public function index(Request $request): View
    {
        $reservations = Reservation::with(['building', 'room', 'decider'])
            ->where('organization_id', $request->user()->organization_id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('organization.reservations.index', compact('reservations'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Reservation::class);

        $buildings = Building::active()
            ->with(['activeRooms' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('organization.reservations.create', [
            'buildings' => $buildings,
            'selectedBuildingId' => $request->integer('building_id') ?: null,
            'selectedRoomId' => $request->integer('room_id') ?: null,
        ]);
    }

    public function store(StoreReservationRequest $request): RedirectResponse
    {
        $reservation = $this->reservationService->create($request->user(), $request->validated());

        return redirect()
            ->route('organization.reservations.show', $reservation)
            ->with('success', "Pengajuan reservasi {$reservation->reference_code} berhasil dikirim.");
    }

    public function show(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);
        $reservation->load(['building', 'room', 'decider', 'logs.actor']);

        return view('organization.reservations.show', compact('reservation'));
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('cancel', $reservation);
        $this->reservationService->cancel($reservation, $request->user(), $request->input('reason'));

        return redirect()
            ->route('organization.reservations.show', $reservation)
            ->with('success', 'Reservasi berhasil dibatalkan.');
    }
}