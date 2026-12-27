<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use App\Services\CervejariaOnboardingService;
use App\Services\PasswordService;
use Illuminate\Console\Command;

class CriarAdminCommand extends Command
{
    protected $signature = 'saas:criar-admin {login} {senha}';
    protected $description = 'Cria ou atualiza a senha do usuário administrador da cervejaria piloto e garante USERMASTER no .env';

    public function handle(CervejariaOnboardingService $onboarding): int
    {
        $login = trim((string) $this->argument('login'));
        $senha = (string) $this->argument('senha');

        $u = Usuario::withoutGlobalScopes()->where('login', $login)->first();
        if (!$u) {
            $res = $onboarding->registrar([
                'razao_social' => 'BrewFlow Plataforma',
                'nome_fantasia' => 'BrewFlow Plataforma',
                'cpf_cnpj' => '00.000.000/0001-00',
                'email' => 'admin@brewflow.local',
                'cidade_id' => 1,
                'dono_nome' => 'Administrador',
                'dono_login' => $login,
                'dono_senha' => $senha,
                'plano_slug' => 'completo',
            ]);
            $u = $res['usuarioDono'];
            $res['empresa']->eh_plataforma = true;
            $res['empresa']->save();
        } else {
            $u->senha = PasswordService::hash($senha);
            $u->ativo = 1;
            $u->adm = 1;
            $u->save();
            if ($u->empresa) {
                $u->empresa->eh_plataforma = true;
                $u->empresa->save();
            }
        }

        $envPath = base_path('.env');
        if (is_file($envPath)) {
            $envContent = file_get_contents($envPath) ?: '';
            if (!preg_match('/^USERMASTER=/m', $envContent)) {
                file_put_contents($envPath, rtrim($envContent) . "\nUSERMASTER={$login}\n");
            }
        }

        $ok = PasswordService::verify($senha, $u->senha) ? 'OK' : 'FALHOU';
        $this->info("OK! Usuario={$u->login} | Ativo={$u->ativo} | Verify={$ok}");
        return self::SUCCESS;
    }
}
