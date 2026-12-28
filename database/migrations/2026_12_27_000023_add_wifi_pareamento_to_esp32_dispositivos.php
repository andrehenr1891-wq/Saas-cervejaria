<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('esp32_dispositivos', function (Blueprint $table) {
            if (!Schema::hasColumn('esp32_dispositivos', 'codigo_pareamento')) {
                $table->string('codigo_pareamento', 10)->nullable()->unique()->after('token_hash');
            }
            if (!Schema::hasColumn('esp32_dispositivos', 'pareamento_expira_em')) {
                $table->timestamp('pareamento_expira_em')->nullable()->after('codigo_pareamento');
            }
            if (!Schema::hasColumn('esp32_dispositivos', 'rssi_wifi')) {
                $table->integer('rssi_wifi')->nullable()->after('ultimo_heartbeat_em');
            }
            if (!Schema::hasColumn('esp32_dispositivos', 'ip_local')) {
                $table->string('ip_local', 45)->nullable()->after('rssi_wifi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('esp32_dispositivos', function (Blueprint $table) {
            foreach (['ip_local', 'rssi_wifi', 'pareamento_expira_em', 'codigo_pareamento'] as $col) {
                if (Schema::hasColumn('esp32_dispositivos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
