<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_banners', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('titulo', 150);
            $table->string('subtitulo', 255)->nullable();
            $table->string('imagem_path', 255);
            $table->string('cta_texto', 60)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('site_galerias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->enum('categoria', ['cervejaria', 'evento'])->default('cervejaria')->index();
            $table->string('titulo', 150);
            $table->text('descricao')->nullable();
            $table->string('imagem_path', 255);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('site_pontos_venda', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('nome', 150);
            $table->string('endereco', 255);
            $table->string('cidade_uf', 120)->nullable();
            $table->string('horario', 120)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('site_depoimentos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->index();
            $table->string('autor', 120);
            $table->string('tipo_evento', 120)->nullable();
            $table->text('texto');
            $table->unsignedTinyInteger('nota')->default(5);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        if (Schema::hasTable('produtos')) {
            Schema::table('produtos', function (Blueprint $table) {
                $table->string('imagem_path', 255)->nullable()->after('valor_venda');
                $table->string('estilo', 100)->nullable()->after('imagem_path');
                $table->decimal('abv', 4, 1)->nullable()->after('estilo');
                $table->unsignedInteger('ibu')->nullable()->after('abv');
                $table->string('harmonizacao', 255)->nullable()->after('ibu');
                $table->boolean('destaque')->default(false)->after('harmonizacao');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('produtos') && Schema::hasColumn('produtos', 'imagem_path')) {
            Schema::table('produtos', function (Blueprint $table) {
                $table->dropColumn(['imagem_path', 'estilo', 'abv', 'ibu', 'harmonizacao', 'destaque']);
            });
        }

        Schema::dropIfExists('site_depoimentos');
        Schema::dropIfExists('site_pontos_venda');
        Schema::dropIfExists('site_galerias');
        Schema::dropIfExists('site_banners');
    }
};
