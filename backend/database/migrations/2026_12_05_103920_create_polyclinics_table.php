<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polyclinics', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('queue_prefix', 5);
            $table->string('name', 120);
            $table->string('room_location', 120)->nullable();
            $table->decimal('registration_fee', 12, 2)->default(25000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polyclinics');
    }
};
