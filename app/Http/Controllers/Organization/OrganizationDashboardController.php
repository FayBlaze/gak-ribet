<?php

namespace App\Http\Controllers\Organization;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->user()->organization;
        abort_unless($organization, 403, 'Akun Anda tidak terhubung dengan organisasi mana pun.');

        $baseQuery = Reservation::where('organization_id', $organization->id);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', ReservationStatus::PENDING)->count(),
            'approved' => (clone $baseQuery)->where('status', ReservationStatus::APPROVED)->count(),
            'rejected' => (clone $baseQuery)->where('status', ReservationStatus::REJECTED)->count(),
        ];

        $recentReservations = (clone $baseQuery)
            ->with(['building', 'room'])
            ->latest()
            ->take(10)
            ->get();

        return view('organization.dashboard', compact('organization', 'stats', 'recentReservations'));
    }
}