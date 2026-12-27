<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tabelas_preco_revenda', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('nome', 120);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('itens_tabela_preco_revenda', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('tabela_preco_id')->index();
            $table->unsignedBigInteger('produto_id')->index();
            $table->decimal('preco_unitario', 12, 2);
            $table->unsignedInteger('quantidade_minima')->default(1);
            $table->timestamps();
        });

        Schema::create('revendedores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('tabela_preco_id')->nullable()->index();
            $table->string('razao_social', 150);
            $table->string('cpf_cnpj', 20);
            $table->string('email', 120);
            $table->string('telefone', 30)->nullable();
            $table->string('token_portal', 64)->unique();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('pedidos_revenda', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('revendedor_id')->index();
            $table->string('codigo', 30)->unique();
            $table->enum('status', ['solicitado', 'aprovado', 'faturado', 'entregue', 'cancelado'])->default('solicitado');
            $table->decimal('valor_total', 12, 2)->default(0);
            $table->json('itens');
            $table->timestamps();
        });

        Schema::create('gateway_configs', function (Blueprint $table) {
            $table->id();
            $table->string('provedor', 40)->unique(); // asaas, mercadopago, stripe, pagarme
            $table->enum('ambiente', ['sandbox', 'producao'])->default('sandbox');
            $table->boolean('ativo')->default(false);
            $table->text('credenciais_criptografadas')->nullable(); // JSON criptografado
            $table->timestamps();
        });

        Schema::create('assinaturas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->unsignedBigInteger('plano_id')->index();
            $table->string('provedor', 40);
            $table->string('assinatura_externa_id', 120)->nullable()->index();
            $table->enum('status', ['pendente', 'ativa', 'inadimplente', 'cancelada'])->default('pendente')->index();
            $table->decimal('valor_cobrado', 12, 2)->default(0);
            $table->date('proxima_cobranca')->nullable();
            $table->timestamps();
        });

        Schema::create('faturas_assinatura', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assinatura_id')->index();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('fatura_externa_id', 120)->nullable()->index();
            $table->decimal('valor', 12, 2);
            $table->enum('status', ['pendente', 'paga', 'vencida', 'cancelada'])->default('pendente');
            $table->date('vencimento')->nullable();
            $table->timestamp('paga_em')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('empresas') && !Schema::hasColumn('empresas', 'fiscal_validado_contador')) {
            Schema::table('empresas', function (Blueprint $table) {
                $table->boolean('fiscal_validado_contador')->default(false)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('empresas') && Schema::hasColumn('empresas', 'fiscal_validado_contador')) {
            Schema::table('empresas', function (Blueprint $table) {
                $table->dropColumn('fiscal_validado_contador');
            });
        }

        Schema::dropIfExists('faturas_assinatura');
        Schema::dropIfExists('assinaturas');
        Schema::dropIfExists('gateway_configs');
        Schema::dropIfExists('pedidos_revenda');
        Schema::dropIfExists('revendedores');
        Schema::dropIfExists('itens_tabela_preco_revenda');
        Schema::dropIfExists('tabelas_preco_revenda');
    }
};
