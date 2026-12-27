<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_solicitacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->enum('tipo', ['orcamento', 'contato'])->default('orcamento');
            $table->string('nome', 120);
            $table->string('email', 120);
            $table->string('telefone', 30)->nullable();
            $table->date('data_evento')->nullable();
            $table->unsignedInteger('publico_estimado')->nullable();
            $table->text('mensagem');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_solicitacoes');
    }
};
