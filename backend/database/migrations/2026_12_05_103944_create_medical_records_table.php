<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('nurse_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('blood_pressure', 20)->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->decimal('height', 5, 2)->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->text('nurse_notes')->nullable();
            $table->timestamp('ttv_recorded_at')->nullable();
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->string('icd10_code', 15)->nullable()->index();
            $table->string('diagnosis_name', 255)->nullable();
            $table->text('assessment_notes')->nullable();
            $table->text('plan')->nullable();
            $table->string('follow_up_type', 40)->default('selesai_layanan');
            $table->date('follow_up_date')->nullable();
            $table->string('control_letter_number', 50)->nullable();
            $table->foreignId('referred_polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->text('diagnostic_notes')->nullable();
            $table->boolean('has_prescription')->default(false);
            $table->timestamp('examined_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
