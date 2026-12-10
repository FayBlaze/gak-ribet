<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ApplicationStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'buildings' => Building::count(),
            'rooms' => Room::count(),
            'organizations' => Organization::count(),
            'users' => User::count(),
            'pending_applications' => OrganizationApplication::where('status', ApplicationStatus::PENDING)->count(),
            'total_applications' => OrganizationApplication::count(),
            'reservations' => Reservation::count(),
        ];

        $statusBreakdown = Reservation::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $facilityUsage = Building::query()
            ->withCount(['reservations as approved_reservations_count' => function ($q) {
                $q->where('status', ReservationStatus::APPROVED);
            }])
            ->orderByDesc('approved_reservations_count')
            ->take(8)
            ->get();

        $recentReservations = Reservation::with(['organization', 'building', 'room'])
            ->latest()
            ->take(8)
            ->get();

        return view('super-admin.dashboard', compact('stats', 'statusBreakdown', 'facilityUsage', 'recentReservations'));
    }
}