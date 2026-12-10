<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('polyclinic_id')->constrained('polyclinics')->restrictOnDelete();
            $table->string('sip_number', 60)->unique();
            $table->string('name', 150);
            $table->string('specialization', 120);
            $table->decimal('consultation_fee', 12, 2)->default(75000);
            $table->string('schedule_notes', 180)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
