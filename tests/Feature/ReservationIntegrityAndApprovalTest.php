<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\ReservationType;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Organization;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationIntegrityAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function seedActors(): array
    {
        $building = Building::factory()->create(['capacity' => 200, 'is_active' => true]);
        $room = Room::factory()->create(['building_id' => $building->id, 'capacity' => 40, 'is_active' => true]);

        $admin = User::factory()->create(['role' => UserRole::BUILDING_ADMIN]);
        $building->admins()->attach($admin->id);

        $org1 = Organization::factory()->create();
        $user1 = User::factory()->create(['role' => UserRole::ORGANIZATION_USER, 'organization_id' => $org1->id]);

        $org2 = Organization::factory()->create();
        $user2 = User::factory()->create(['role' => UserRole::ORGANIZATION_USER, 'organization_id' => $org2->id]);

        return compact('building', 'room', 'admin', 'org1', 'user1', 'org2', 'user2');
    }

    public function test_capacity_and_date_validation_rejects_invalid_requests(): void
    {
        extract($this->seedActors());
        $date = now()->addDays(3)->toDateString();

        // Melebihi kapasitas ruang kelas (40)
        $this->actingAs($user1)->post(route('organization.reservations.store'), [
            'reservation_type' => ReservationType::ROOM->value,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'date' => $date,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'purpose' => 'Seminar Besar',
            'participant_count' => 60,
        ])->assertSessionHasErrors('participant_count');

        // Jam selesai <= jam mulai
        $this->actingAs($user1)->post(route('organization.reservations.store'), [
            'reservation_type' => ReservationType::ROOM->value,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'date' => $date,
            'start_time' => '11:00',
            'end_time' => '09:00',
            'purpose' => 'Waktu Salah',
            'participant_count' => 20,
        ])->assertSessionHasErrors('end_time');
    }

    public function test_double_booking_prevention_when_approving_two_pending_overlapping_reservations(): void
    {
        extract($this->seedActors());
        $date = now()->addDays(5)->toDateString();

        // Dua organisasi mengajukan slot yang bertumpang tindih saat keduanya masih pending (diizinkan)
        $this->actingAs($user1)->post(route('organization.reservations.store'), [
            'reservation_type' => ReservationType::ROOM->value,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'date' => $date,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'purpose' => 'Acara Org 1',
            'participant_count' => 25,
        ])->assertRedirect();

        $this->actingAs($user2)->post(route('organization.reservations.store'), [
            'reservation_type' => ReservationType::ROOM->value,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'date' => $date,
            'start_time' => '11:00',
            'end_time' => '14:00',
            'purpose' => 'Acara Org 2',
            'participant_count' => 25,
        ])->assertRedirect();

        [$res1, $res2] = Reservation::orderBy('id')->get();

        // Admin menyetujui reservasi pertama -> sukses
        $this->actingAs($admin)
            ->post(route('manage.reservations.approve', $res1))
            ->assertRedirect();
        $this->assertEquals(ReservationStatus::APPROVED, $res1->fresh()->status);

        // Admin mencoba menyetujui reservasi kedua yang overlap -> WAJIB GAGAL
        $this->actingAs($admin)
            ->post(route('manage.reservations.approve', $res2))
            ->assertSessionHasErrors('conflict');
        $this->assertEquals(ReservationStatus::PENDING, $res2->fresh()->status);
    }

    public function test_approved_building_reservation_blocks_classroom_booking_inside_it(): void
    {
        extract($this->seedActors());
        $targetDate = CarbonImmutable::now('Asia/Jakarta')->addDays(7);

        // Reservasi gedung disetujui pada tanggal tersebut
        Reservation::create([
            'reference_code' => 'BRMS-BLDG-01',
            'organization_id' => $org1->id,
            'user_id' => $user1->id,
            'building_id' => $building->id,
            'room_id' => null,
            'reservation_type' => ReservationType::BUILDING,
            'purpose' => 'Konferensi Nasional',
            'participant_count' => 180,
            'start_at' => $targetDate->startOfDay(),
            'end_at' => $targetDate->addDay()->startOfDay(),
            'status' => ReservationStatus::APPROVED,
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);

        // Org 2 mencoba memesan ruang kelas di dalam gedung tersebut pada hari yang sama -> DITOLAK
        $this->actingAs($user2)->post(route('organization.reservations.store'), [
            'reservation_type' => ReservationType::ROOM->value,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'date' => $targetDate->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'purpose' => 'Rapat Internal',
            'participant_count' => 20,
        ])->assertSessionHasErrors('schedule');
    }

    public function test_organization_data_isolation_and_admin_building_scope(): void
    {
        extract($this->seedActors());
        $otherBuilding = Building::factory()->create();
        $unassignedAdmin = User::factory()->create(['role' => UserRole::BUILDING_ADMIN]);
        $otherBuilding->admins()->attach($unassignedAdmin->id);

        $date = CarbonImmutable::now('Asia/Jakarta')->addDays(4);
        $reservation = Reservation::create([
            'reference_code' => 'BRMS-ISO-01',
            'organization_id' => $org1->id,
            'user_id' => $user1->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'reservation_type' => ReservationType::ROOM,
            'purpose' => 'Rapat Rahasia Org 1',
            'participant_count' => 15,
            'start_at' => $date->setTime(13, 0),
            'end_at' => $date->setTime(15, 0),
            'status' => ReservationStatus::PENDING,
        ]);

        // Org 2 tidak boleh melihat detail reservasi Org 1
        $this->actingAs($user2)
            ->get(route('organization.reservations.show', $reservation))
            ->assertForbidden();

        // Building Admin gedung lain tidak boleh menyetujui reservasi gedung ini
        $this->actingAs($unassignedAdmin)
            ->post(route('manage.reservations.approve', $reservation))
            ->assertForbidden();

        // Building Admin yang berwenang dapat menolak dengan alasan
        $this->actingAs($admin)
            ->post(route('manage.reservations.reject', $reservation), [
                'rejection_reason' => 'Ruang sedang dalam perawatan AC terjadwal.',
            ])
            ->assertRedirect();

        $this->assertEquals(ReservationStatus::REJECTED, $reservation->fresh()->status);
    }
}