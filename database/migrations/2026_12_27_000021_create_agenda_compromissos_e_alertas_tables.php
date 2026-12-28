<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_compromissos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('titulo', 150);
            $table->string('tipo', 40)->default('geral');
            $table->timestamp('data_hora_inicio');
            $table->timestamp('data_hora_fim')->nullable();
            $table->string('prioridade', 20)->default('media');
            $table->string('status', 20)->default('pendente');
            $table->string('responsavel_nome', 120)->nullable();
            $table->integer('alerta_antecedencia_horas')->default(24);
            $table->text('observacoes')->nullable();
            $table->string('referencia_tipo', 60)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_alertas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('categoria', 40)->default('agenda');
            $table->string('titulo', 160);
            $table->text('mensagem')->nullable();
            $table->string('nivel', 20)->default('info');
            $table->string('url_destino', 255)->nullable();
            $table->boolean('lido')->default(false);
            $table->timestamp('lido_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_alertas');
        Schema::dropIfExists('agenda_compromissos');
    }
};
