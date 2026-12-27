<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fichas_tecnicas_cerveja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('receita_id')->nullable()->index();
            $table->unsignedBigInteger('produto_id')->nullable()->index();
            $table->string('nome', 150);
            $table->string('estilo', 100);
            $table->decimal('volume_padrao_litros', 10, 2);
            $table->decimal('og_alvo', 5, 3)->nullable();
            $table->decimal('fg_alvo', 5, 3)->nullable();
            $table->unsignedInteger('ibu')->nullable();
            $table->unsignedInteger('srm')->nullable();
            $table->unsignedInteger('dias_fermentacao')->default(7);
            $table->unsignedInteger('dias_maturacao')->default(14);
            $table->unsignedInteger('validade_dias')->default(60);
            $table->timestamps();
        });

        Schema::create('insumos_ficha_tecnica', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('ficha_tecnica_id')->index();
            $table->string('nome_insumo', 150);
            $table->enum('categoria', ['malte', 'lupulo', 'levedura', 'adjunto', 'embalagem', 'outro'])->default('malte');
            $table->decimal('quantidade', 10, 3);
            $table->string('unidade', 20)->default('kg');
            $table->decimal('custo_unitario', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('ordens_producao', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('ficha_tecnica_id')->index();
            $table->unsignedBigInteger('lote_id')->nullable()->index();
            $table->string('codigo_op', 40);
            $table->enum('estagio', [
                'planejada', 'brassagem', 'fermentacao', 'maturacao', 'envase', 'concluida', 'cancelada',
            ])->default('planejada')->index();
            $table->decimal('volume_planejado_litros', 10, 2);
            $table->decimal('volume_envasado_litros', 10, 2)->default(0);
            $table->decimal('perdas_litros', 10, 2)->default(0);
            $table->decimal('custo_insumos', 12, 2)->default(0);
            $table->decimal('custo_operacional', 12, 2)->default(0);
            $table->decimal('custo_total', 12, 2)->default(0);
            $table->decimal('custo_por_litro', 10, 4)->default(0);
            $table->timestamp('iniciada_em')->nullable();
            $table->timestamp('concluida_em')->nullable();
            $table->timestamps();
            $table->unique(['empresa_id', 'codigo_op']);
        });

        Schema::create('etapas_producao', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('ordem_producao_id')->index();
            $table->enum('etapa', ['brassagem', 'fermentacao', 'maturacao', 'envase']);
            $table->decimal('temperatura_c', 5, 2)->nullable();
            $table->decimal('densidade', 5, 3)->nullable();
            $table->decimal('perda_litros', 10, 2)->default(0);
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamp('registrada_em')->useCurrent();
            $table->timestamps();
        });

        Schema::create('rastreio_insumos_lote', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('ordem_producao_id')->index();
            $table->unsignedBigInteger('lote_id')->nullable()->index();
            $table->string('nome_insumo', 150);
            $table->string('lote_fornecedor', 80);
            $table->decimal('quantidade_utilizada', 10, 3);
            $table->string('unidade', 20)->default('kg');
            $table->decimal('custo_total', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rastreio_insumos_lote');
        Schema::dropIfExists('etapas_producao');
        Schema::dropIfExists('ordens_producao');
        Schema::dropIfExists('insumos_ficha_tecnica');
        Schema::dropIfExists('fichas_tecnicas_cerveja');
    }
};
