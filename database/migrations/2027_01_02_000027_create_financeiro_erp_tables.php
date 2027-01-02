<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('financeiro_contas')) {
            Schema::create('financeiro_contas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('tipo', 30)->default('bancaria'); // caixa_fisico | bancaria
                $table->string('nome', 120);
                $table->string('banco', 80)->nullable();
                $table->string('agencia', 20)->nullable();
                $table->string('numero_conta', 40)->nullable();
                $table->string('tipo_conta', 30)->nullable(); // corrente | poupanca | pagamento
                $table->string('titular', 120)->nullable();
                $table->decimal('saldo_inicial', 14, 2)->default(0);
                $table->decimal('saldo_atual', 14, 2)->default(0);
                $table->date('data_saldo_inicial')->nullable();
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('financeiro_categorias')) {
            Schema::create('financeiro_categorias', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('nome', 120);
                $table->string('tipo', 20); // receita | custo | despesa
                $table->string('grupo_dre', 40)->default('despesas_administrativas');
                $table->string('codigo_contabil', 30)->nullable();
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('financeiro_centros_custo')) {
            Schema::create('financeiro_centros_custo', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->string('nome', 100);
                $table->boolean('ativo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('financeiro_movimentacoes')) {
            Schema::create('financeiro_movimentacoes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->unsignedBigInteger('conta_id')->nullable()->index();
                $table->unsignedBigInteger('conta_destino_id')->nullable();
                $table->unsignedBigInteger('categoria_id')->nullable();
                $table->unsignedBigInteger('centro_custo_id')->nullable();
                $table->unsignedBigInteger('conta_receber_id')->nullable()->index();
                $table->unsignedBigInteger('conta_pagar_id')->nullable()->index();
                $table->unsignedBigInteger('estornado_de_id')->nullable();
                $table->string('tipo', 30); // entrada | saida | transferencia | sangria | reforco | estorno
                $table->string('descricao', 200);
                $table->decimal('valor', 14, 2);
                $table->date('data_lancamento');
                $table->date('data_competencia');
                $table->date('data_efetiva')->nullable();
                $table->string('forma_pagamento', 40)->default('dinheiro');
                $table->string('documento', 80)->nullable();
                $table->string('pessoa_nome', 150)->nullable();
                $table->text('observacoes')->nullable();
                $table->string('comprovante_path', 255)->nullable();
                $table->string('status', 20)->default('efetivado'); // efetivado | pendente | estornado
                $table->boolean('conciliado')->default(false);
                $table->string('origem_modulo', 40)->nullable();
                $table->unsignedBigInteger('origem_id')->nullable();
                $table->unsignedBigInteger('usuario_id')->nullable();
                $table->string('responsavel_nome', 120)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('financeiro_caixas_sessoes')) {
            Schema::create('financeiro_caixas_sessoes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('empresa_id')->index();
                $table->unsignedBigInteger('conta_id')->index();
                $table->decimal('saldo_inicial', 14, 2)->default(0);
                $table->decimal('total_entradas', 14, 2)->default(0);
                $table->decimal('total_saidas', 14, 2)->default(0);
                $table->decimal('total_sangrias', 14, 2)->default(0);
                $table->decimal('total_reforcos', 14, 2)->default(0);
                $table->decimal('saldo_calculado', 14, 2)->default(0);
                $table->decimal('saldo_contado', 14, 2)->nullable();
                $table->decimal('diferenca', 14, 2)->nullable();
                $table->json('cedulas_moedas')->nullable();
                $table->text('observacoes')->nullable();
                $table->string('status', 20)->default('aberto'); // aberto | fechado
                $table->unsignedBigInteger('usuario_abertura_id')->nullable();
                $table->unsignedBigInteger('usuario_fechamento_id')->nullable();
                $table->timestamp('aberto_em')->nullable();
                $table->timestamp('fechado_em')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('conta_recebers')) {
            Schema::table('conta_recebers', function (Blueprint $table) {
                if (!Schema::hasColumn('conta_recebers', 'valor_pago')) {
                    $table->decimal('valor_pago', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('conta_recebers', 'status_pagamento')) {
                    $table->string('status_pagamento', 20)->default('aberto');
                }
                if (!Schema::hasColumn('conta_recebers', 'data_emissao')) {
                    $table->date('data_emissao')->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'data_competencia')) {
                    $table->date('data_competencia')->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'categoria_id')) {
                    $table->unsignedBigInteger('categoria_id')->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'centro_custo_id')) {
                    $table->unsignedBigInteger('centro_custo_id')->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'conta_id')) {
                    $table->unsignedBigInteger('conta_id')->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'forma_prevista')) {
                    $table->string('forma_prevista', 40)->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'cliente_nome')) {
                    $table->string('cliente_nome', 150)->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'documento')) {
                    $table->string('documento', 60)->nullable();
                }
                if (!Schema::hasColumn('conta_recebers', 'observacoes')) {
                    $table->text('observacoes')->nullable();
                }
            });
        }

        if (Schema::hasTable('conta_pagars')) {
            Schema::table('conta_pagars', function (Blueprint $table) {
                if (!Schema::hasColumn('conta_pagars', 'valor_pago')) {
                    $table->decimal('valor_pago', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('conta_pagars', 'status_pagamento')) {
                    $table->string('status_pagamento', 20)->default('aberto');
                }
                if (!Schema::hasColumn('conta_pagars', 'data_emissao')) {
                    $table->date('data_emissao')->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'data_competencia')) {
                    $table->date('data_competencia')->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'categoria_id')) {
                    $table->unsignedBigInteger('categoria_id')->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'centro_custo_id')) {
                    $table->unsignedBigInteger('centro_custo_id')->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'conta_id')) {
                    $table->unsignedBigInteger('conta_id')->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'forma_prevista')) {
                    $table->string('forma_prevista', 40)->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'fornecedor_nome')) {
                    $table->string('fornecedor_nome', 150)->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'documento')) {
                    $table->string('documento', 60)->nullable();
                }
                if (!Schema::hasColumn('conta_pagars', 'observacoes')) {
                    $table->text('observacoes')->nullable();
                }
            });
        }

        if (Schema::hasTable('conciliacoes_bancarias')) {
            Schema::table('conciliacoes_bancarias', function (Blueprint $table) {
                if (!Schema::hasColumn('conciliacoes_bancarias', 'conta_id')) {
                    $table->unsignedBigInteger('conta_id')->nullable();
                }
                if (!Schema::hasColumn('conciliacoes_bancarias', 'movimentacao_id')) {
                    $table->unsignedBigInteger('movimentacao_id')->nullable();
                }
                if (!Schema::hasColumn('conciliacoes_bancarias', 'status_conciliacao')) {
                    $table->string('status_conciliacao', 20)->default('pendente');
                }
                if (!Schema::hasColumn('conciliacoes_bancarias', 'data_movimento')) {
                    $table->date('data_movimento')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financeiro_caixas_sessoes');
        Schema::dropIfExists('financeiro_movimentacoes');
        Schema::dropIfExists('financeiro_centros_custo');
        Schema::dropIfExists('financeiro_categorias');
        Schema::dropIfExists('financeiro_contas');
    }
};