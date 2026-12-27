<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taplist_torneiras', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->integer('numero_torneira')->default(1);
            $table->string('nome_cerveja', 150);
            $table->string('estilo', 100);
            $table->decimal('abv', 4, 1)->nullable();
            $table->integer('ibu')->nullable();
            $table->decimal('preco_copo', 8, 2)->nullable();
            $table->unsignedBigInteger('lote_id')->nullable();
            $table->string('status', 30)->default('disponivel');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taplist_torneiras');
    }
};
