<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('saas_backups')) {
            Schema::create('saas_backups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->nullable()->index();
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->string('escopo', 20)->default('tenant'); // tenant | plataforma
                $table->string('origem', 30)->default('manual'); // manual | pre_restauracao | automatico
                $table->string('arquivo_path', 255);
                $table->bigInteger('tamanho_bytes')->default(0);
                $table->string('checksum_sha256', 64);
                $table->json('resumo_tabelas')->nullable();
                $table->string('status', 30)->default('concluido');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_backups');
    }
};