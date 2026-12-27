<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planos', function (Blueprint $table) {
            if (!Schema::hasColumn('planos', 'slug')) {
                $table->string('slug', 100)->nullable()->unique()->after('nome');
            }
            if (!Schema::hasColumn('planos', 'modo_liberacao')) {
                $table->string('modo_liberacao', 30)->default('automatico_pagamento')->after('visivel');
            }
            if (!Schema::hasColumn('planos', 'config')) {
                $table->json('config')->nullable()->after('modo_liberacao');
            }
        });

        Schema::create('saas_pedidos_adesao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plano_id')->constrained('planos')->cascadeOnDelete();
            $table->unsignedBigInteger('cupom_id')->nullable();
            $table->string('razao_social', 150);
            $table->string('nome_fantasia', 150)->nullable();
            $table->string('cpf_cnpj', 25);
            $table->string('email', 150);
            $table->string('whatsapp', 30);
            $table->string('cidade_uf', 120)->nullable();
            $table->decimal('valor_final', 10, 2)->default(0);
            $table->string('status', 30)->default('aguardando_aprovacao');
            $table->string('token_ativacao', 80)->unique();
            $table->string('gateway_provedor', 30)->nullable();
            $table->string('gateway_referencia', 120)->nullable();
            $table->text('gateway_checkout_url')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('aprovado_por_usuario_id')->nullable();
            $table->text('observacao_admin')->nullable();
            $table->timestamp('ativado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_pedidos_adesao');

        Schema::table('planos', function (Blueprint $table) {
            foreach (['config', 'modo_liberacao', 'slug'] as $col) {
                if (Schema::hasColumn('planos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
