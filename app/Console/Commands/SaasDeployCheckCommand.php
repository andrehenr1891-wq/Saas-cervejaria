<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaasDeployCheckCommand extends Command
{
    protected $signature = 'saas:deploy-check
        {--migrate : Executa migrate --force e db:seed --force}
        {--admin-login= : Cria ou atualiza Super Admin com este login}
        {--admin-pass= : Senha do Super Admin (mín. 8 caracteres)}';

    protected $description = 'Verifica conexão com banco, executa migrações/seed opcionais e valida prontidão da plataforma';

    public function handle(): int
    {
        try {
            DB::connection()->getPdo();
            $this->info('Conexão com banco de dados: OK (' . DB::getDriverName() . ')');
        } catch (\Throwable $e) {
            $this->error('Falha na conexão com o banco: ' . $e->getMessage());
            return self::FAILURE;
        }

        if ($this->option('migrate')) {
            $this->info('Executando migrações...');
            Artisan::call('migrate', ['--force' => true], $this->output);
            $this->info('Executando seeders de referência (cidades/país)...');
            Artisan::call('db:seed', ['--force' => true], $this->output);
        }

        $tabelas = ['empresas', 'usuarios', 'planos', 'dominios', 'barris', 'pedidos_evento', 'saas_leads'];
        foreach ($tabelas as $tab) {
            if (!Schema::hasTable($tab)) {
                $this->error("Tabela obrigatória ausente: {$tab}. Execute com --migrate.");
                return self::FAILURE;
            }
        }
        $this->info('Estrutura de tabelas essenciais: OK');

        $login = $this->option('admin-login');
        $pass = $this->option('admin-pass');
        if ($login && $pass) {
            Artisan::call('saas:criar-admin', ['login' => $login, 'senha' => $pass], $this->output);
        }

        $this->info('Plataforma pronta para operação.');
        return self::SUCCESS;
    }
}
