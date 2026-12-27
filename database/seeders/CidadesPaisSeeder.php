<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CidadesPaisSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('pais')->count() === 0) {
            DB::table('pais')->insert([
                ['id' => 1, 'codigo' => '1058', 'nome' => 'Brasil', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (DB::table('cidades')->count() === 0) {
            DB::table('cidades')->insert([
                ['id' => 1, 'nome' => 'Caeté', 'uf' => 'MG', 'codigo_ibge' => '3110004', 'created_at' => now(), 'updated_at' => now()],
                ['id' => 2, 'nome' => 'Belo Horizonte', 'uf' => 'MG', 'codigo_ibge' => '3106200', 'created_at' => now(), 'updated_at' => now()],
                ['id' => 3, 'nome' => 'São Paulo', 'uf' => 'SP', 'codigo_ibge' => '3550308', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }
    }
}
