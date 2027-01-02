<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('saas_configuracoes')) {
            Schema::create('saas_configuracoes', function (Blueprint $table) {
                $table->id();
                $table->string('chave', 80)->unique();
                $table->text('valor')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_configuracoes');
    }
};