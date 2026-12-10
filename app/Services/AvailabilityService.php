<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\ReservationType;
use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Konversi tanggal inklusif (gedung per hari) menjadi half-open interval [start_at, end_at).
     * Contoh: 2026-06-10 s.d. 2026-06-10 => [2026-06-10 00:00:00, 2026-06-11 00:00:00).
     */
    public function normalizeBuildingRange(string $startDate, string $endDate): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $startAt = CarbonImmutable::parse($startDate, $tz)->startOfDay();
        $endAt = CarbonImmutable::parse($endDate, $tz)->addDay()->startOfDay();

        return [$startAt, $endAt];
    }

    /**
     * Konversi tanggal + jam mulai & selesai (ruang kelas per jam).
     */
    public function normalizeRoomRange(string $date, string $startTime, string $endTime): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $startAt = CarbonImmutable::parse("{$date} {$startTime}", $tz);
        $endAt = CarbonImmutable::parse("{$date} {$endTime}", $tz);

        return [$startAt, $endAt];
    }

    /**
     * Cek konflik untuk reservasi gedung (per hari).
     * Sesuai aturan default: gedung bentrok dengan reservasi gedung lain yang sudah APPROVED.
     */
    public function getBuildingConflicts(
        int $buildingId,
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        ?int $ignoreReservationId = null
    ): Collection {
        return Reservation::query()
            ->where('building_id', $buildingId)
            ->where('reservation_type', ReservationType::BUILDING)
            ->approved()
            ->overlapping($startAt, $endAt)
            ->when($ignoreReservationId, fn ($q) => $q->whereKeyNot($ignoreReservationId))
            ->get();
    }

    /**
     * Informasi tambahan untuk admin: daftar reservasi ruang kelas APPROVED yang jatuh di rentang tanggal gedung.
     */
    public function getApprovedRoomReservationsInBuilding(
        int $buildingId,
        CarbonImmutable $startAt,
        CarbonImmutable $endAt
    ): Collection {
        return Reservation::query()
            ->with(['room', 'organization'])
            ->where('building_id', $buildingId)
            ->where('reservation_type', ReservationType::ROOM)
            ->approved()
            ->overlapping($startAt, $endAt)
            ->orderBy('start_at')
            ->get();
    }

    /**
     * Cek konflik untuk reservasi ruang kelas (per jam).
     * Diblokir oleh:
     * 1. Reservasi gedung induk berstatus APPROVED pada rentang waktu terkait (eksklusif).
     * 2. Reservasi ruang kelas yang sama berstatus APPROVED dengan waktu overlap.
     */
    public function getRoomConflicts(
        int $buildingId,
        int $roomId,
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        ?int $ignoreReservationId = null
    ): Collection {
        return Reservation::query()
            ->where('building_id', $buildingId)
            ->approved()
            ->overlapping($startAt, $endAt)
            ->where(function ($query) use ($roomId) {
                $query->where('reservation_type', ReservationType::BUILDING)
                    ->orWhere(function ($q) use ($roomId) {
                        $q->where('reservation_type', ReservationType::ROOM)
                            ->where('room_id', $roomId);
                    });
            })
            ->when($ignoreReservationId, fn ($q) => $q->whereKeyNot($ignoreReservationId))
            ->get();
    }

    public function hasConflict(
        ReservationType $type,
        int $buildingId,
        ?int $roomId,
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        ?int $ignoreReservationId = null
    ): bool {
        if ($type === ReservationType::BUILDING) {
            return $this->getBuildingConflicts($buildingId, $startAt, $endAt, $ignoreReservationId)->isNotEmpty();
        }

        return $this->getRoomConflicts($buildingId, (int) $roomId, $startAt, $endAt, $ignoreReservationId)->isNotEmpty();
    }

    /**
     * Data kalender ketersediaan publik/internal dalam rentang bulan tertentu.
     */
    public function getCalendarEvents(
        ?int $buildingId,
        ?int $roomId,
        CarbonImmutable $rangeStart,
        CarbonImmutable $rangeEnd,
        bool $includePending = false
    ): Collection {
        $statuses = $includePending
            ? [ReservationStatus::APPROVED, ReservationStatus::PENDING]
            : [ReservationStatus::APPROVED];

        return Reservation::query()
            ->with(['building:id,name', 'room:id,name', 'organization:id,name'])
            ->whereIn('status', $statuses)
            ->overlapping($rangeStart, $rangeEnd)
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->when($roomId, function ($q) use ($roomId) {
                $q->where(function ($inner) use ($roomId) {
                    $inner->where('room_id', $roomId)
                        ->orWhere('reservation_type', ReservationType::BUILDING);
                });
            })
            ->orderBy('start_at')
            ->get()
            ->map(function (Reservation $r) {
                return [
                    'id' => $r->id,
                    'reference_code' => $r->reference_code,
                    'type' => $r->reservation_type->value,
                    'status' => $r->status->value,
                    'building_name' => $r->building?->name,
                    'room_name' => $r->room?->name,
                    'title' => $r->reservation_type === ReservationType::BUILDING
                        ? "{$r->building?->name} (Seluruh Gedung)"
                        : "{$r->room?->name} ({$r->start_at->format('H:i')}-{$r->end_at->format('H:i')})",
                    'start_at' => $r->start_at->toIso8601String(),
                    'end_at' => $r->end_at->toIso8601String(),
                    'date' => $r->start_at->toDateString(),
                    'inclusive_end_date' => $r->reservation_type === ReservationType::BUILDING
                        ? $r->end_at->copy()->subSecond()->toDateString()
                        : $r->end_at->toDateString(),
                ];
            });
    }
}