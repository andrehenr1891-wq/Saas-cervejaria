<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insumos_estoque', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('nome', 150);
            $table->enum('categoria', ['malte', 'lupulo', 'levedura', 'adjunto', 'embalagem'])->default('malte');
            $table->string('unidade', 20)->default('kg');
            $table->decimal('saldo_atual', 12, 3)->default(0);
            $table->decimal('estoque_minimo', 12, 3)->default(0);
            $table->decimal('custo_medio', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('insumo_movimentacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('insumo_id')->index();
            $table->enum('tipo', ['entrada', 'baixa_op', 'ajuste'])->default('entrada');
            $table->decimal('quantidade', 12, 3);
            $table->decimal('custo_unitario', 12, 2)->default(0);
            $table->string('lote_fornecedor', 80)->nullable();
            $table->unsignedBigInteger('ordem_producao_id')->nullable()->index();
            $table->string('observacao', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumo_movimentacoes');
        Schema::dropIfExists('insumos_estoque');
    }
};
