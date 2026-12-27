<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_solicitacoes', function (Blueprint $table) {
            $table->string('status', 30)->default('novo')->after('mensagem');
            $table->unsignedBigInteger('pedido_evento_id')->nullable()->index()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('site_solicitacoes', function (Blueprint $table) {
            $table->dropColumn(['status', 'pedido_evento_id']);
        });
    }
};
