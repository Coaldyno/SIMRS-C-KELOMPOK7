<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->index('registration_id', 'prescriptions_registration_id_index');
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropUnique('prescriptions_registration_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->unique('registration_id', 'prescriptions_registration_id_unique');
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropIndex('prescriptions_registration_id_index');
        });
    }
};
