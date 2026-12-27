<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pais', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 10)->nullable();
            $table->string('nome', 100);
            $table->timestamps();
        });

        Schema::create('cidades', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('uf', 2);
            $table->string('codigo_ibge', 10)->nullable();
            $table->timestamps();
        });

        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('razao_social', 150);
            $table->string('nome_fantasia', 150)->nullable();
            $table->string('cpf_cnpj', 20);
            $table->string('email', 120);
            $table->string('telefone', 30)->nullable();
            $table->unsignedBigInteger('cidade_id')->nullable();
            $table->string('rua', 150)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->string('cep', 15)->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('fiscal_validado_contador')->default(false);
            $table->text('mensagem_bloqueio')->nullable();
            $table->text('permissao')->nullable();
            $table->string('hash', 60)->unique();
            $table->timestamps();
        });

        Schema::create('filiais', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('descricao', 150);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('planos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100);
            $table->decimal('valor', 12, 2)->default(0);
            $table->integer('maximo_clientes')->default(-1);
            $table->integer('maximo_produtos')->default(-1);
            $table->integer('maximo_fornecedores')->default(-1);
            $table->integer('maximo_nfes')->default(-1);
            $table->integer('maximo_nfces')->default(-1);
            $table->integer('maximo_cte')->default(0);
            $table->integer('maximo_mdfe')->default(0);
            $table->integer('maximo_evento')->default(-1);
            $table->integer('maximo_usuario')->default(-1);
            $table->boolean('delivery')->default(false);
            $table->unsignedBigInteger('perfil_id')->default(1);
            $table->text('descricao')->nullable();
            $table->string('img', 150)->nullable();
            $table->integer('intervalo_dias')->default(30);
            $table->boolean('visivel')->default(true);
            $table->integer('maximo_usuario_simultaneo')->default(-1);
            $table->integer('armazenamento')->default(5000);
            $table->boolean('api_sieg')->default(false);
            $table->timestamps();
        });

        Schema::create('plano_empresas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('plano_id')->index();
            $table->date('expiracao')->nullable();
            $table->string('mensagem_alerta')->nullable();
            $table->timestamps();
        });

        Schema::create('perfil_acessos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('nome', 80);
            $table->text('permissao')->nullable();
            $table->timestamps();
        });

        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('filial_id')->nullable();
            $table->string('nome', 120);
            $table->string('login', 80)->unique();
            $table->string('email', 120)->nullable();
            $table->string('senha', 255);
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->boolean('adm')->default(false);
            $table->boolean('ativo')->default(true);
            $table->text('permissao')->nullable();
            $table->string('img', 200)->nullable();
            $table->integer('tema')->default(1);
            $table->boolean('caixa_livre')->default(false);
            $table->boolean('permite_desconto')->default(false);
            $table->string('rota_acesso', 150)->nullable();
            $table->string('locais', 255)->nullable();
            $table->integer('local_padrao')->nullable();
            $table->timestamps();
        });

        Schema::create('usuario_acessos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable()->index();
            $table->unsignedBigInteger('usuario_id')->index();
            $table->string('hash', 60)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
        });

        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('nome', 150);
            $table->text('descricao')->nullable();
            $table->decimal('valor_venda', 12, 2)->default(0);
            $table->boolean('inativo')->default(false);
            $table->timestamps();
        });

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('razao_social', 150);
            $table->string('nome_fantasia', 150)->nullable();
            $table->string('cpf_cnpj', 20)->nullable();
            $table->string('rua', 150)->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('bairro', 100)->nullable();
            $table->string('cep', 15)->nullable();
            $table->unsignedBigInteger('cidade_id')->nullable();
            $table->boolean('consumidor_final')->default(true);
            $table->boolean('contribuinte')->default(false);
            $table->timestamps();
        });

        Schema::create('receitas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('produto_id')->nullable();
            $table->string('descricao', 200);
            $table->decimal('rendimento', 10, 2)->default(0);
            $table->integer('tempo_preparo')->default(0);
            $table->boolean('pizza')->default(false);
            $table->integer('pedacos')->default(0);
            $table->timestamps();
        });

        Schema::create('conta_pagars', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('referencia', 150)->nullable();
            $table->decimal('valor_integral', 12, 2)->default(0);
            $table->date('data_vencimento')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
        });

        Schema::create('conta_recebers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('referencia', 150)->nullable();
            $table->decimal('valor_integral', 12, 2)->default(0);
            $table->date('data_vencimento')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('conta_recebers');
        Schema::dropIfExists('conta_pagars');
        Schema::dropIfExists('receitas');
        Schema::dropIfExists('clientes');
        Schema::dropIfExists('produtos');
        Schema::dropIfExists('usuario_acessos');
        Schema::dropIfExists('usuarios');
        Schema::dropIfExists('perfil_acessos');
        Schema::dropIfExists('plano_empresas');
        Schema::dropIfExists('planos');
        Schema::dropIfExists('filiais');
        Schema::dropIfExists('empresas');
        Schema::dropIfExists('cidades');
        Schema::dropIfExists('pais');
    }
};
