<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_pedidos_adesao', function (Blueprint $table) {
            if (!Schema::hasColumn('saas_pedidos_adesao', 'ciclo_meses')) {
                $table->integer('ciclo_meses')->default(1)->after('valor_final');
            }
            if (!Schema::hasColumn('saas_pedidos_adesao', 'desconto_ciclo_percentual')) {
                $table->decimal('desconto_ciclo_percentual', 5, 2)->default(0)->after('ciclo_meses');
            }
            if (!Schema::hasColumn('saas_pedidos_adesao', 'renovacao_automatica')) {
                $table->boolean('renovacao_automatica')->default(true)->after('desconto_ciclo_percentual');
            }
        });

        Schema::table('assinaturas', function (Blueprint $table) {
            if (!Schema::hasColumn('assinaturas', 'ciclo_meses')) {
                $table->integer('ciclo_meses')->default(1)->after('valor_cobrado');
            }
            if (!Schema::hasColumn('assinaturas', 'desconto_ciclo_percentual')) {
                $table->decimal('desconto_ciclo_percentual', 5, 2)->default(0)->after('ciclo_meses');
            }
            if (!Schema::hasColumn('assinaturas', 'renovacao_automatica')) {
                $table->boolean('renovacao_automatica')->default(true)->after('desconto_ciclo_percentual');
            }
        });

        Schema::create('saas_bloqueios_gratuito', function (Blueprint $table) {
            $table->id();
            $table->string('cpf_cnpj_hash', 64)->index();
            $table->string('email_normalizado_hash', 64)->index();
            $table->string('whatsapp_hash', 64)->nullable()->index();
            $table->string('ip_hash', 64)->index();
            $table->string('dispositivo_hash', 64)->nullable()->index();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('plano_id')->nullable();
            $table->integer('tentativas_bloqueadas')->default(0);
            $table->boolean('excecao_liberada')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_bloqueios_gratuito');

        foreach (['assinaturas', 'saas_pedidos_adesao'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                foreach (['renovacao_automatica', 'desconto_ciclo_percentual', 'ciclo_meses'] as $col) {
                    if (Schema::hasColumn($tbl, $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
