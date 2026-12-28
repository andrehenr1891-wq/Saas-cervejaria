<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('saas_chat_conversas')) {
            Schema::create('saas_chat_conversas', function (Blueprint $table) {
                $table->id();
                $table->string('tipo', 40)->default('demonstracao');
                $table->unsignedBigInteger('referencia_id')->nullable();
                $table->string('nome_cervejaria', 150);
                $table->string('nome_contato', 120);
                $table->string('email', 150)->nullable();
                $table->string('whatsapp', 30)->nullable();
                $table->string('cidade_uf', 120)->nullable();
                $table->string('assunto', 180);
                $table->string('status', 30)->default('aberto');
                $table->integer('nao_lidas_admin')->default(1);
                $table->timestamp('ultima_mensagem_em')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('saas_chat_mensagens')) {
            Schema::create('saas_chat_mensagens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('conversa_id')->index();
                $table->string('remetente_tipo', 20)->default('cliente');
                $table->string('remetente_nome', 120);
                $table->text('mensagem');
                $table->boolean('lida_admin')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('saas_admin_alertas')) {
            Schema::create('saas_admin_alertas', function (Blueprint $table) {
                $table->id();
                $table->string('tipo', 40)->default('demonstracao');
                $table->string('titulo', 180);
                $table->text('descricao')->nullable();
                $table->string('link', 255)->nullable();
                $table->boolean('lido')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_admin_alertas');
        Schema::dropIfExists('saas_chat_mensagens');
        Schema::dropIfExists('saas_chat_conversas');
    }
};