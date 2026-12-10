<?php

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Enums\ReservationType;
use App\Enums\UserRole;
use App\Models\Building;
use App\Models\Organization;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@brms.local'],
            [
                'name' => 'Super Administrator',
                'password' => 'Password123!',
                'role' => UserRole::SUPER_ADMIN,
                'phone' => '08110000001',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
            ]
        );

        $adminA = User::updateOrCreate(
            ['email' => 'admin.gedung1@brms.local'],
            [
                'name' => 'Budi Santoso (Admin Gedung)',
                'password' => 'Password123!',
                'role' => UserRole::BUILDING_ADMIN,
                'phone' => '08110000002',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
            ]
        );

        $adminB = User::updateOrCreate(
            ['email' => 'admin.gedung2@brms.local'],
            [
                'name' => 'Siti Rahma (Admin Gedung)',
                'password' => 'Password123!',
                'role' => UserRole::BUILDING_ADMIN,
                'phone' => '08110000003',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
            ]
        );

        $building1 = Building::updateOrCreate(
            ['slug' => 'gedung-nusantara'],
            [
                'name' => 'Gedung Nusantara',
                'location' => 'Jl. Jenderal Sudirman No. 10, Jakarta Pusat',
                'description' => 'Gedung konvensi dan pusat pelatihan utama berkapasitas besar.',
                'capacity' => 500,
                'facilities' => ['Auditorium Utama', 'AC Sentral', 'Sound System Pro', 'Wi-Fi 1 Gbps', 'Parkir 150 Mobil'],
                'is_active' => true,
            ]
        );

        $building2 = Building::updateOrCreate(
            ['slug' => 'gedung-merdeka'],
            [
                'name' => 'Gedung Merdeka',
                'location' => 'Jl. Merdeka Barat No. 22, Jakarta Pusat',
                'description' => 'Pusat seminar, lokakarya, dan ruang kelas modern.',
                'capacity' => 250,
                'facilities' => ['Ruang Seminar', 'Smart TV', 'Wi-Fi Fiber', 'Mushola', 'Kafetaria'],
                'is_active' => true,
            ]
        );

        // Many-to-many assignment: adminA mengelola 2 gedung, building1 punya 2 admin
        $building1->admins()->sync([$adminA->id, $adminB->id]);
        $building2->admins()->sync([$adminA->id]);

        $room101 = Room::updateOrCreate(
            ['building_id' => $building1->id, 'name' => 'Ruang Kelas 101'],
            ['code' => 'NS-101', 'capacity' => 40, 'facilities' => ['Proyektor 4K', 'AC', 'Whiteboard', 'Wi-Fi'], 'is_active' => true]
        );

        Room::updateOrCreate(
            ['building_id' => $building1->id, 'name' => 'Ruang Seminar 202'],
            ['code' => 'NS-202', 'capacity' => 80, 'facilities' => ['Dual Proyektor', 'Audio Mic', 'AC'], 'is_active' => true]
        );

        Room::updateOrCreate(
            ['building_id' => $building2->id, 'name' => 'Lab Pelatihan A'],
            ['code' => 'MD-A', 'capacity' => 30, 'facilities' => ['Smart Board', 'AC', 'Stop Kontak Meja'], 'is_active' => true]
        );

        $org = Organization::updateOrCreate(
            ['slug' => 'komunitas-teknologi-nusantara'],
            [
                'name' => 'Komunitas Teknologi Nusantara',
                'type' => 'komunitas',
                'email' => 'sekretariat@ktn.or.id',
                'phone' => '081234567890',
                'address' => 'Jl. Kebon Sirih No. 5, Jakarta',
                'contact_person' => 'Andi Wijaya',
                'description' => 'Komunitas pengembangan talenta digital dan edukasi publik.',
                'is_active' => true,
                'verified_at' => now(),
            ]
        );

        $orgUser = User::updateOrCreate(
            ['email' => 'andi@ktn.or.id'],
            [
                'organization_id' => $org->id,
                'name' => 'Andi Wijaya',
                'password' => 'Password123!',
                'role' => UserRole::ORGANIZATION_USER,
                'phone' => '081234567890',
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
            ]
        );

        // Contoh reservasi ruang kelas APPROVED untuk jadwal kalender awal
        $tomorrow = CarbonImmutable::now('Asia/Jakarta')->addDays(2);
        Reservation::updateOrCreate(
            ['reference_code' => 'BRMS-DEMO-0001'],
            [
                'organization_id' => $org->id,
                'user_id' => $orgUser->id,
                'building_id' => $building1->id,
                'room_id' => $room101->id,
                'reservation_type' => ReservationType::ROOM,
                'purpose' => 'Workshop Arsitektur Cloud & PostgreSQL',
                'participant_count' => 35,
                'start_at' => $tomorrow->setTime(9, 0),
                'end_at' => $tomorrow->setTime(12, 0),
                'status' => ReservationStatus::APPROVED,
                'decided_by' => $adminA->id,
                'decided_at' => now(),
            ]
        );
    }
}