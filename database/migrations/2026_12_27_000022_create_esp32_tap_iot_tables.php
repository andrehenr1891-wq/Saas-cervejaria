<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('esp32_dispositivos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('codigo_hardware', 60)->unique();
            $table->string('nome', 120);
            $table->unsignedBigInteger('torneira_id')->nullable();
            $table->unsignedBigInteger('lote_id')->nullable();
            $table->unsignedBigInteger('barril_id')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->decimal('pulsos_por_litro', 8, 2)->default(450.00);
            $table->decimal('preco_por_100ml', 8, 2)->default(0);
            $table->string('modo_cobranca', 30)->default('pix_prepago');
            $table->boolean('valvula_aberta')->default(false);
            $table->integer('limite_ml_autorizado')->default(0);
            $table->timestamp('ultimo_heartbeat_em')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('esp32_sessoes_consumo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->foreignId('dispositivo_id')->constrained('esp32_dispositivos')->cascadeOnDelete();
            $table->unsignedBigInteger('lote_id')->nullable();
            $table->string('codigo_sessao', 60)->unique();
            $table->string('metodo_pagamento', 20)->default('pix');
            $table->integer('ml_autorizados')->default(0);
            $table->integer('ml_consumidos')->default(0);
            $table->integer('pulsos_registrados')->default(0);
            $table->decimal('valor_cobrado', 10, 2)->default(0);
            $table->string('status', 30)->default('aguardando_pagamento');
            $table->string('gateway_provedor', 30)->nullable();
            $table->string('gateway_cobranca_id', 120)->nullable();
            $table->text('pix_qr_payload')->nullable();
            $table->timestamp('iniciada_em')->nullable();
            $table->timestamp('finalizada_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('esp32_sessoes_consumo');
        Schema::dropIfExists('esp32_dispositivos');
    }
};
