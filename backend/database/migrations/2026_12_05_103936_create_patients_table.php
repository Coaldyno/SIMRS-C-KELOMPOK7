<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('rm_number', 25)->unique();
            $table->string('nik', 16)->unique();
            $table->string('kk_number', 16)->nullable();
            $table->string('bpjs_number', 20)->nullable()->index();
            $table->string('name', 150)->index();
            $table->string('gender', 1);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date');
            $table->string('blood_type', 5)->nullable();
            $table->string('phone', 25)->nullable();
            $table->text('address');
            $table->text('allergies')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
