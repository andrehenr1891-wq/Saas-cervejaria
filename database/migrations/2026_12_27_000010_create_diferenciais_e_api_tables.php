<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manutencoes_chopeira', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('chopeira_id')->index();
            $table->enum('tipo', ['preventiva', 'corretiva'])->default('preventiva');
            $table->string('descricao', 255);
            $table->decimal('custo', 12, 2)->default(0);
            $table->date('realizada_em');
            $table->date('proxima_manutencao')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('comissoes_evento', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('pedido_evento_id')->index();
            $table->unsignedBigInteger('usuario_id')->nullable()->index();
            $table->string('responsavel_nome', 120);
            $table->enum('papel', ['vendedor', 'entregador'])->default('vendedor');
            $table->decimal('percentual', 5, 2)->default(0);
            $table->decimal('valor', 12, 2)->default(0);
            $table->boolean('pago')->default(false);
            $table->timestamps();
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('usuario_id')->index();
            $table->string('nome', 80);
            $table->string('token_hash', 64)->unique();
            $table->timestamp('ultimo_uso_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('comissoes_evento');
        Schema::dropIfExists('manutencoes_chopeira');
    }
};
