<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number', 40)->unique();
            $table->date('registration_date')->index();
            $table->unsignedInteger('queue_number');
            $table->string('queue_code', 15);
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('polyclinic_id')->constrained('polyclinics')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('registration_channel', 25)->default('loket');
            $table->string('payment_type', 20)->default('umum')->index();
            $table->string('guarantor_notes', 100)->nullable();
            $table->string('referral_number', 60)->nullable();
            $table->string('sep_number', 60)->nullable()->index();
            $table->boolean('fingerprint_verified')->default(false);
            $table->boolean('registration_fee_paid')->default(false);
            $table->string('complaint_initial', 255)->nullable();
            $table->string('status', 25)->default('menunggu')->index();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['registration_date', 'polyclinic_id', 'queue_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
