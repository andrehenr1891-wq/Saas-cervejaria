<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tanques_producao', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('codigo', 40);
            $table->decimal('capacidade_litros', 10, 2);
            $table->enum('status', ['livre', 'ocupado', 'limpeza', 'manutencao'])->default('livre')->index();
            $table->unsignedBigInteger('ordem_producao_atual_id')->nullable();
            $table->date('previsao_envase')->nullable();
            $table->timestamps();
            $table->unique(['empresa_id', 'codigo']);
        });

        Schema::create('acessorios_evento', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('codigo', 50);
            $table->string('nome', 120);
            $table->enum('tipo', ['cilindro_co2', 'manometro', 'pingadeira', 'outro'])->default('outro');
            $table->enum('status', ['disponivel', 'no_cliente', 'manutencao'])->default('disponivel')->index();
            $table->unsignedBigInteger('pedido_atual_id')->nullable();
            $table->timestamps();
            $table->unique(['empresa_id', 'codigo']);
        });

        if (Schema::hasTable('pedidos_evento') && !Schema::hasColumn('pedidos_evento', 'avaliacao_nota')) {
            Schema::table('pedidos_evento', function (Blueprint $table) {
                $table->unsignedTinyInteger('avaliacao_nota')->nullable()->after('aprovado_em');
                $table->text('avaliacao_comentario')->nullable()->after('avaliacao_nota');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pedidos_evento') && Schema::hasColumn('pedidos_evento', 'avaliacao_nota')) {
            Schema::table('pedidos_evento', function (Blueprint $table) {
                $table->dropColumn(['avaliacao_nota', 'avaliacao_comentario']);
            });
        }

        Schema::dropIfExists('acessorios_evento');
        Schema::dropIfExists('tanques_producao');
    }
};
