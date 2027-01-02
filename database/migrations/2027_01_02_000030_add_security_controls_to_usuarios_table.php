<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (!Schema::hasColumn('usuarios', 'troca_senha_obrigatoria')) {
                    $table->boolean('troca_senha_obrigatoria')->default(false);
                }
                if (!Schema::hasColumn('usuarios', 'senha_alterada_em')) {
                    $table->timestamp('senha_alterada_em')->nullable();
                }
                if (!Schema::hasColumn('usuarios', 'ultimo_login_em')) {
                    $table->timestamp('ultimo_login_em')->nullable();
                }
                if (!Schema::hasColumn('usuarios', 'ultimo_ip')) {
                    $table->string('ultimo_ip', 45)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                foreach (['troca_senha_obrigatoria', 'senha_alterada_em', 'ultimo_login_em', 'ultimo_ip'] as $col) {
                    if (Schema::hasColumn('usuarios', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
