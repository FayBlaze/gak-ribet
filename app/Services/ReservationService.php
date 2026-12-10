<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\ReservationType;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Reservation;
use App\Models\ReservationLog;
use App\Models\Room;
use App\Models\User;
use App\Notifications\ReservationCancelledNotification;
use App\Notifications\ReservationSubmittedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function __construct(
        private readonly AvailabilityService $availabilityService
    ) {}

    public function create(User $user, array $data): Reservation
    {
        if (! $user->isOrganizationUser() || ! $user->organization?->isVerified()) {
            throw ValidationException::withMessages([
                'organization' => 'Hanya akun organisasi terverifikasi yang dapat mengajukan reservasi.',
            ]);
        }

        $type = ReservationType::from($data['reservation_type']);
        $building = Building::query()->whereKey($data['building_id'])->firstOrFail();

        if (! $building->is_active) {
            throw ValidationException::withMessages([
                'building_id' => 'Gedung yang dipilih sedang tidak aktif.',
            ]);
        }

        $room = null;
        $maxCapacity = $building->capacity;

        if ($type === ReservationType::ROOM) {
            $room = Room::query()
                ->where('building_id', $building->id)
                ->whereKey($data['room_id'])
                ->first();

            if (! $room || ! $room->is_active) {
                throw ValidationException::withMessages([
                    'room_id' => 'Ruang kelas tidak ditemukan pada gedung tersebut atau sedang tidak aktif.',
                ]);
            }

            $maxCapacity = $room->capacity;
        }

        if ((int) $data['participant_count'] > $maxCapacity) {
            throw ValidationException::withMessages([
                'participant_count' => "Jumlah peserta melebihi kapasitas maksimal fasilitas ({$maxCapacity} orang).",
            ]);
        }

        [$startAt, $endAt] = $this->resolveTimeRange($type, $data);

        if ($endAt->lessThanOrEqualTo($startAt)) {
            throw ValidationException::withMessages([
                'end_time' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            ]);
        }

        $now = CarbonImmutable::now(config('app.timezone', 'Asia/Jakarta'));
        if ($type === ReservationType::BUILDING && $startAt->lt($now->startOfDay())) {
            throw ValidationException::withMessages([
                'start_date' => 'Tanggal mulai tidak boleh di masa lalu.',
            ]);
        }
        if ($type === ReservationType::ROOM && $startAt->lt($now)) {
            throw ValidationException::withMessages([
                'date' => 'Waktu reservasi ruang kelas tidak boleh di masa lalu.',
            ]);
        }

        if ($this->availabilityService->hasConflict($type, $building->id, $room?->id, $startAt, $endAt)) {
            throw ValidationException::withMessages([
                'schedule' => 'Jadwal yang dipilih bentrok dengan reservasi yang sudah disetujui.',
            ]);
        }

        $reservation = DB::transaction(function () use ($user, $building, $room, $type, $data, $startAt, $endAt) {
            $reservation = Reservation::create([
                'reference_code' => $this->generateReferenceCode(),
                'organization_id' => $user->organization_id,
                'user_id' => $user->id,
                'building_id' => $building->id,
                'room_id' => $room?->id,
                'reservation_type' => $type,
                'purpose' => $data['purpose'],
                'notes' => $data['notes'] ?? null,
                'participant_count' => (int) $data['participant_count'],
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => ReservationStatus::PENDING,
            ]);

            ReservationLog::create([
                'reservation_id' => $reservation->id,
                'actor_id' => $user->id,
                'from_status' => null,
                'to_status' => ReservationStatus::PENDING->value,
                'note' => 'Pengajuan reservasi dibuat oleh pemohon.',
            ]);

            return $reservation;
        });

        // Kirim notifikasi ke pemohon, building admin terkait, dan super admin
        $user->notify(new ReservationSubmittedNotification($reservation));

        $admins = $building->admins()->where('is_active', true)->get()
            ->merge(User::where('role', UserRole::SUPER_ADMIN)->where('is_active', true)->get())
            ->unique('id');

        Notification::send($admins, new ReservationSubmittedNotification($reservation, forAdmin: true));

        return $reservation;
    }

    public function cancel(Reservation $reservation, User $actor, ?string $reason = null): Reservation
    {
        if ($reservation->status !== ReservationStatus::PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Hanya reservasi berstatus pending yang dapat dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($reservation, $actor, $reason) {
            $from = $reservation->status->value;
            $reservation->update([
                'status' => ReservationStatus::CANCELLED,
                'rejection_reason' => $reason ?: 'Dibatalkan oleh organisasi pemohon.',
            ]);

            ReservationLog::create([
                'reservation_id' => $reservation->id,
                'actor_id' => $actor->id,
                'from_status' => $from,
                'to_status' => ReservationStatus::CANCELLED->value,
                'note' => $reason ?: 'Reservasi dibatalkan oleh pemohon.',
            ]);
        });

        $reservation->requester->notify(new ReservationCancelledNotification($reservation));

        return $reservation->refresh();
    }

    private function resolveTimeRange(ReservationType $type, array $data): array
    {
        if ($type === ReservationType::BUILDING) {
            return $this->availabilityService->normalizeBuildingRange(
                $data['start_date'],
                $data['end_date']
            );
        }

        return $this->availabilityService->normalizeRoomRange(
            $data['date'],
            $data['start_time'],
            $data['end_time']
        );
    }

    private function generateReferenceCode(): string
    {
        return 'BRMS-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}