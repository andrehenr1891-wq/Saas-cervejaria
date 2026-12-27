<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dominios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('host', 190)->unique();
            $table->enum('tipo', ['subdominio', 'proprio'])->default('proprio');
            $table->string('token_verificacao', 80);
            $table->enum('situacao', ['pendente', 'verificado', 'bloqueado'])->default('pendente')->index();
            $table->boolean('principal')->default(false);
            $table->boolean('redirecionar_www')->default(true);
            $table->timestamp('verificado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dominios');
    }
};
