<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('slug', 200)->unique();
            $table->string('type', 80); // komunitas, yayasan, lembaga, organisasi_mahasiswa, lainnya
            $table->string('email', 150)->unique();
            $table->string('phone', 30);
            $table->text('address');
            $table->string('contact_person', 150);
            $table->text('description')->nullable();
            $table->string('legal_document_path')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};