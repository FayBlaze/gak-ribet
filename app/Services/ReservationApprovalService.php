<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\Building;
use App\Models\Reservation;
use App\Models\ReservationLog;
use App\Models\User;
use App\Notifications\ReservationApprovedNotification;
use App\Notifications\ReservationRejectedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationApprovalService
{
    public function __construct(
        private readonly AvailabilityService $availabilityService
    ) {}

    /**
     * Menyetujui reservasi secara atomik dengan row-level locking PostgreSQL pada parent Building.
     * Menjamin tidak ada double booking saat 2 admin klik Approve secara bersamaan.
     */
    public function approve(Reservation $reservation, User $admin, ?string $note = null): Reservation
    {
        $approved = DB::transaction(function () use ($reservation, $admin, $note) {
            // 1. Kunci baris Building untuk menserialisasi seluruh approval pada gedung & ruangnya
            Building::query()->whereKey($reservation->building_id)->lockForUpdate()->firstOrFail();

            // 2. Kunci baris Reservation dan muat ulang status terbaru
            $locked = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Reservasi ini sudah diproses sebelumnya.',
                ]);
            }

            // 3. Validasi fasilitas masih aktif
            if (! $locked->building?->is_active) {
                throw ValidationException::withMessages([
                    'building' => 'Gedung sudah dinonaktifkan dan tidak dapat disetujui.',
                ]);
            }

            if ($locked->room_id && ! $locked->room?->is_active) {
                throw ValidationException::withMessages([
                    'room' => 'Ruang kelas sudah dinonaktifkan dan tidak dapat disetujui.',
                ]);
            }

            // 4. Re-check konflik jadwal terhadap reservasi APPROVED terbaru
            $hasConflict = $this->availabilityService->hasConflict(
                $locked->reservation_type,
                $locked->building_id,
                $locked->room_id,
                CarbonImmutable::instance($locked->start_at),
                CarbonImmutable::instance($locked->end_at),
                $locked->id
            );

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'conflict' => 'Gagal menyetujui: jadwal sudah bentrok dengan reservasi lain yang telah disetujui.',
                ]);
            }

            $fromStatus = $locked->status->value;
            $locked->update([
                'status' => ReservationStatus::APPROVED,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'rejection_reason' => null,
            ]);

            ReservationLog::create([
                'reservation_id' => $locked->id,
                'actor_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => ReservationStatus::APPROVED->value,
                'note' => $note ?: 'Reservasi disetujui oleh admin berwenang.',
            ]);

            return $locked;
        });

        $approved->requester->notify(new ReservationApprovedNotification($approved));

        return $approved->refresh();
    }

    public function reject(Reservation $reservation, User $admin, string $reason): Reservation
    {
        $rejected = DB::transaction(function () use ($reservation, $admin, $reason) {
            $locked = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Reservasi ini sudah diproses sebelumnya.',
                ]);
            }

            $fromStatus = $locked->status->value;
            $locked->update([
                'status' => ReservationStatus::REJECTED,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'rejection_reason' => $reason,
            ]);

            ReservationLog::create([
                'reservation_id' => $locked->id,
                'actor_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => ReservationStatus::REJECTED->value,
                'note' => $reason,
            ]);

            return $locked;
        });

        $rejected->requester->notify(new ReservationRejectedNotification($rejected));

        return $rejected->refresh();
    }
}