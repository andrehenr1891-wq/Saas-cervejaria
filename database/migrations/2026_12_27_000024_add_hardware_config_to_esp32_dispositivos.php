<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('esp32_dispositivos', function (Blueprint $table) {
            if (!Schema::hasColumn('esp32_dispositivos', 'hardware_config')) {
                $table->json('hardware_config')->nullable()->after('ip_local');
            }
        });
    }

    public function down(): void
    {
        Schema::table('esp32_dispositivos', function (Blueprint $table) {
            if (Schema::hasColumn('esp32_dispositivos', 'hardware_config')) {
                $table->dropColumn('hardware_config');
            }
        });
    }
};
