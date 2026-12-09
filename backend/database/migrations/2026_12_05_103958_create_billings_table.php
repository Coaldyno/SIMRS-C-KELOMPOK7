<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_type', 20)->index();
            $table->decimal('registration_fee', 12, 2)->default(0);
            $table->decimal('consultation_fee', 12, 2)->default(0);
            $table->decimal('medicine_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->string('payment_method', 30)->nullable();
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->boolean('sep_verified')->default(false);
            $table->boolean('icd10_verified')->default(false);
            $table->boolean('resume_verified')->default(false);
            $table->text('claim_notes')->nullable();
            $table->string('status', 30)->default('belum_selesai')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billings');
    }
};
