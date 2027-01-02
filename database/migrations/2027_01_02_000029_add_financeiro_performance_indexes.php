<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('financeiro_movimentacoes')) {
            Schema::table('financeiro_movimentacoes', function (Blueprint $table) {
                $table->index(['empresa_id', 'status', 'data_efetiva'], 'fin_mov_emp_st_efet_idx');
                $table->index(['empresa_id', 'status', 'data_competencia'], 'fin_mov_emp_st_comp_idx');
                $table->index(['empresa_id', 'data_lancamento'], 'fin_mov_emp_lanc_idx');
            });
        }

        if (Schema::hasTable('conta_recebers')) {
            Schema::table('conta_recebers', function (Blueprint $table) {
                $table->index(['empresa_id', 'status', 'data_vencimento'], 'cnt_rec_emp_st_venc_idx');
            });
        }

        if (Schema::hasTable('conta_pagars')) {
            Schema::table('conta_pagars', function (Blueprint $table) {
                $table->index(['empresa_id', 'status', 'data_vencimento'], 'cnt_pag_emp_st_venc_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('financeiro_movimentacoes')) {
            Schema::table('financeiro_movimentacoes', function (Blueprint $table) {
                $table->dropIndex('fin_mov_emp_st_efet_idx');
                $table->dropIndex('fin_mov_emp_st_comp_idx');
                $table->dropIndex('fin_mov_emp_lanc_idx');
            });
        }

        if (Schema::hasTable('conta_recebers')) {
            Schema::table('conta_recebers', function (Blueprint $table) {
                $table->dropIndex('cnt_rec_emp_st_venc_idx');
            });
        }

        if (Schema::hasTable('conta_pagars')) {
            Schema::table('conta_pagars', function (Blueprint $table) {
                $table->dropIndex('cnt_pag_emp_st_venc_idx');
            });
        }
    }
};
