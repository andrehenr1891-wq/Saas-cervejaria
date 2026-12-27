<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('empresas') && !Schema::hasColumn('empresas', 'eh_plataforma')) {
            Schema::table('empresas', function (Blueprint $table) {
                $table->boolean('eh_plataforma')->default(false)->index()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('empresas') && Schema::hasColumn('empresas', 'eh_plataforma')) {
            Schema::table('empresas', function (Blueprint $table) {
                $table->dropIndex(['eh_plataforma']);
                $table->dropColumn('eh_plataforma');
            });
        }
    }
};
