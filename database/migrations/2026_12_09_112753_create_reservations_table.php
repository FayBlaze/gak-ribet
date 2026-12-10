<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 40)->unique();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('building_id')
                ->constrained('buildings')
                ->restrictOnDelete();
            $table->foreignId('room_id')
                ->nullable()
                ->constrained('rooms')
                ->restrictOnDelete();
            $table->string('reservation_type', 20); // building | room
            $table->string('purpose', 255);
            $table->text('notes')->nullable();
            $table->unsignedInteger('participant_count');
            $table->timestamp('start_at');
            $table->timestamp('end_at');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('decided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            // Composite index untuk query overlap availability & dashboard
            $table->index(['building_id', 'status', 'start_at', 'end_at'], 'res_bldg_status_time_idx');
            $table->index(['room_id', 'status', 'start_at', 'end_at'], 'res_room_status_time_idx');
            $table->index(['organization_id', 'status', 'created_at'], 'res_org_status_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE reservations ADD CONSTRAINT res_type_check CHECK (reservation_type IN ('building', 'room'))");
            DB::statement("ALTER TABLE reservations ADD CONSTRAINT res_status_check CHECK (status IN ('pending', 'approved', 'rejected', 'cancelled', 'completed'))");
            DB::statement('ALTER TABLE reservations ADD CONSTRAINT res_time_range_check CHECK (end_at > start_at)');
            DB::statement('ALTER TABLE reservations ADD CONSTRAINT res_participants_check CHECK (participant_count > 0)');
            DB::statement("ALTER TABLE reservations ADD CONSTRAINT res_room_consistency_check CHECK ((reservation_type = 'building' AND room_id IS NULL) OR (reservation_type = 'room' AND room_id IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};