<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Organization;
use App\Models\Room;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use Illuminate\Support\Facades\DB;

class PublicCatalogController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availabilityService
    ) {}

    public function home(): View
    {
        $buildings = Building::active()
            ->withCount(['activeRooms'])
            ->latest()
            ->take(6)
            ->get();

        $stats = [
            'buildings' => Building::active()->count(),
            'rooms' => Room::active()->count(),
            'organizations' => Organization::where('is_active', true)->count(),
        ];

        return view('public.home', compact('buildings', 'stats'));
    }

    //====UNTUK POSTGRESQL=========

    // public function buildings(Request $request): View
    // {
    //     $buildings = Building::active()
    //         ->withCount('activeRooms')
    //         ->when($request->filled('search'), function ($q) use ($request) {
    //             $term = '%'.$request->string('search')->trim().'%';
    //             $q->where(fn ($sub) => $sub->where('name', 'ilike', $term)->orWhere('location', 'ilike', $term));
    //         })
    //         ->when($request->filled('min_capacity'), fn ($q) => $q->where('capacity', '>=', (int) $request->input('min_capacity')))
    //         ->orderBy('name')
    //         ->paginate(9)
    //         ->withQueryString();

    //     return view('public.buildings.index', compact('buildings'));
    // }

    // ===UNTUK MYSQL=========
    public function buildings(Request $request): View
    {
        $buildings = Building::active()
            ->withCount('activeRooms')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $operator = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';

                $q->where(fn ($sub) => $sub
                    ->where('name', $operator, $term)
                    ->orWhere('location', $operator, $term)
                );
            })
            ->when($request->filled('min_capacity'), fn ($q) => $q->where('capacity', '>=', (int) $request->input('min_capacity')))
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        return view('public.buildings.index', compact('buildings'));
    }

    public function showBuilding(Building $building): View
    {
        abort_unless($building->is_active, 404);
        $building->load(['activeRooms' => fn ($q) => $q->orderBy('name')]);

        return view('public.buildings.show', compact('building'));
    }

    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $tz = config('app.timezone', 'Asia/Jakarta');
        $month = isset($validated['month'])
            ? CarbonImmutable::createFromFormat('Y-m', $validated['month'], $tz)
            : CarbonImmutable::now($tz);

        $events = $this->availabilityService->getCalendarEvents(
            $validated['building_id'] ?? null,
            $validated['room_id'] ?? null,
            $month->startOfMonth(),
            $month->endOfMonth(),
            includePending: $request->user()?->isSuperAdmin() || $request->user()?->isBuildingAdmin()
        );

        return response()->json([
            'month' => $month->format('Y-m'),
            'events' => $events,
        ]);
    }
}