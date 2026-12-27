<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('produto_id')->nullable()->index();
            $table->string('codigo_lote', 60);
            $table->string('estilo', 120);
            $table->decimal('volume_inicial_litros', 10, 2);
            $table->decimal('volume_disponivel_litros', 10, 2);
            $table->date('data_envase');
            $table->date('data_validade')->index();
            $table->enum('status', ['ativo', 'esgotado', 'vencido', 'bloqueado'])->default('ativo');
            $table->timestamps();
            $table->unique(['empresa_id', 'codigo_lote']);
        });

        Schema::create('pedidos_evento', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('site_solicitacao_id')->nullable();
            $table->unsignedBigInteger('cliente_id')->nullable()->index();
            $table->string('cliente_nome', 150);
            $table->string('cliente_telefone', 30)->nullable();
            $table->string('cliente_email', 120)->nullable();
            $table->string('codigo_publico', 30)->unique();
            $table->string('token_aprovacao', 64)->unique();
            $table->enum('status', [
                'solicitado', 'orcado', 'aprovado', 'reservado',
                'entregue', 'retornado', 'finalizado', 'cancelado',
            ])->default('solicitado')->index();
            $table->date('data_evento');
            $table->date('data_retirada_prevista')->nullable();
            $table->string('endereco_evento', 255)->nullable();
            $table->decimal('litros_solicitados', 10, 2)->default(0);
            $table->decimal('valor_total', 12, 2)->default(0);
            $table->decimal('custo_estimado', 12, 2)->default(0);
            $table->text('observacoes')->nullable();
            $table->timestamp('aprovado_em')->nullable();
            $table->timestamps();
        });

        Schema::create('barris', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('codigo', 50);
            $table->decimal('capacidade_litros', 8, 2);
            $table->enum('status', [
                'vazio', 'cheio', 'reservado', 'no_cliente',
                'a_higienizar', 'manutencao', 'perdido',
            ])->default('vazio')->index();
            $table->unsignedBigInteger('lote_atual_id')->nullable();
            $table->unsignedBigInteger('pedido_atual_id')->nullable();
            $table->timestamp('enviado_em')->nullable();
            $table->timestamps();
            $table->unique(['empresa_id', 'codigo']);
        });

        Schema::create('chopeiras', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('codigo', 50);
            $table->string('modelo', 120);
            $table->unsignedTinyInteger('torneiras')->default(1);
            $table->enum('status', [
                'disponivel', 'reservada', 'no_cliente', 'manutencao', 'perdida',
            ])->default('disponivel')->index();
            $table->unsignedBigInteger('pedido_atual_id')->nullable();
            $table->timestamp('enviado_em')->nullable();
            $table->timestamps();
            $table->unique(['empresa_id', 'codigo']);
        });

        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('pedido_evento_id')->index();
            $table->enum('tipo_ativo', ['barril', 'chopeira']);
            $table->unsignedBigInteger('ativo_id');
            $table->unsignedBigInteger('lote_id')->nullable();
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->enum('status', ['ativa', 'entregue', 'retornada', 'cancelada'])->default('ativa')->index();
            $table->timestamps();
            $table->index(['empresa_id', 'tipo_ativo', 'ativo_id', 'status']);
        });

        Schema::create('movimentacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->enum('tipo_ativo', ['barril', 'chopeira']);
            $table->unsignedBigInteger('ativo_id');
            $table->unsignedBigInteger('pedido_evento_id')->nullable()->index();
            $table->unsignedBigInteger('lote_id')->nullable();
            $table->enum('tipo_movimento', [
                'enchimento', 'reserva', 'saida_entrega', 'retorno',
                'higienizacao', 'manutencao', 'perda',
            ])->index();
            $table->decimal('litros_enviados', 10, 2)->default(0);
            $table->decimal('litros_devolvidos', 10, 2)->default(0);
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamp('ocorrido_em')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentacoes');
        Schema::dropIfExists('reservas');
        Schema::dropIfExists('chopeiras');
        Schema::dropIfExists('barris');
        Schema::dropIfExists('pedidos_evento');
        Schema::dropIfExists('lotes');
    }
};
