<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('saas_whatsapp_automacoes')) {
            Schema::create('saas_whatsapp_automacoes', function (Blueprint $table) {
                $table->id();
                $table->string('evento', 60)->unique();
                $table->string('titulo', 120);
                $table->boolean('ativo')->default(true);
                $table->text('mensagem_template');
                $table->integer('dias_antes')->default(3);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('saas_whatsapp_disparos')) {
            Schema::create('saas_whatsapp_disparos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->nullable()->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->unsignedBigInteger('assinatura_id')->nullable()->index();
                $table->string('evento', 60);
                $table->string('chave_idempotencia', 120)->unique();
                $table->string('telefone', 30);
                $table->text('mensagem_resumo');
                $table->string('provedor', 40)->default('dry_run');
                $table->string('status', 30)->default('pendente');
                $table->text('resposta_api')->nullable();
                $table->timestamp('enviado_em')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_whatsapp_disparos');
        Schema::dropIfExists('saas_whatsapp_automacoes');
    }
};
