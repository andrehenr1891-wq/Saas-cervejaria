<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use App\Services\CervejariaOnboardingService;
use App\Services\PasswordService;
use Illuminate\Console\Command;

class CriarAdminCommand extends Command
{
    protected $signature = 'saas:criar-admin {login} {senha}';
    protected $description = 'Cria ou atualiza a senha do usuário administrador da cervejaria piloto';

    public function handle(CervejariaOnboardingService $onboarding): int
    {
        $login = $this->argument('login');
        $senha = $this->argument('senha');

        $u = Usuario::withoutGlobalScopes()->where('login', $login)->first();
        if (!$u) {
            $res = $onboarding->registrar([
                'razao_social' => 'Cedros Bier Ltda',
                'nome_fantasia' => 'Cedros Bier',
                'cpf_cnpj' => '00.000.000/0001-00',
                'email' => 'admin@cedrosbier.local',
                'cidade_id' => 1,
                'dono_nome' => 'Administrador',
                'dono_login' => $login,
                'dono_senha' => $senha,
                'plano_slug' => 'completo',
            ]);
            $u = $res['usuarioDono'];
        } else {
            $u->senha = PasswordService::hash($senha);
            $u->ativo = 1;
            $u->save();
        }

        $this->info("OK! Usuario={$u->login} | Ativo={$u->ativo}");
        return self::SUCCESS;
    }
}
