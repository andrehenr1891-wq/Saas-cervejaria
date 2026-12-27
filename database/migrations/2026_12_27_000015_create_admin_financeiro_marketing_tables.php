<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_cupons', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->enum('tipo', ['percentual', 'fixo'])->default('percentual');
            $table->decimal('valor', 10, 2);
            $table->date('validade_ate')->nullable();
            $table->unsignedInteger('limite_usos')->nullable();
            $table->unsignedInteger('usos_atuais')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('saas_leads', function (Blueprint $table) {
            $table->id();
            $table->string('nome_cervejaria', 150);
            $table->string('responsavel', 120);
            $table->string('whatsapp', 30);
            $table->string('email', 120);
            $table->string('cidade_uf', 100)->nullable();
            $table->string('volume_mensal', 60)->nullable();
            $table->string('origem_utm', 120)->nullable();
            $table->enum('status', ['novo', 'contato', 'trial', 'convertido', 'perdido'])->default('novo')->index();
            $table->unsignedBigInteger('empresa_id')->nullable()->index();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_campanhas', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);
            $table->enum('publico_alvo', ['leads', 'inadimplentes', 'canceladas', 'todos'])->default('inadimplentes');
            $table->unsignedBigInteger('cupom_id')->nullable();
            $table->text('mensagem_template');
            $table->unsignedInteger('disparos_count')->default(0);
            $table->timestamp('ultimo_disparo_em')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_campanha_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campanha_id')->index();
            $table->unsignedBigInteger('empresa_id')->nullable()->index();
            $table->unsignedBigInteger('lead_id')->nullable()->index();
            $table->enum('canal', ['whatsapp', 'email'])->default('whatsapp');
            $table->string('status', 40)->default('enviado');
            $table->timestamp('enviado_em')->nullable();
            $table->timestamps();
        });

        Schema::table('assinaturas', function (Blueprint $table) {
            $table->date('trial_ate')->nullable()->after('proxima_cobranca');
            $table->date('carencia_ate')->nullable()->after('trial_ate');
        });
    }

    public function down(): void
    {
        Schema::table('assinaturas', function (Blueprint $table) {
            $table->dropColumn(['trial_ate', 'carencia_ate']);
        });
        Schema::dropIfExists('saas_campanha_logs');
        Schema::dropIfExists('saas_campanhas');
        Schema::dropIfExists('saas_leads');
        Schema::dropIfExists('saas_cupons');
    }
};
