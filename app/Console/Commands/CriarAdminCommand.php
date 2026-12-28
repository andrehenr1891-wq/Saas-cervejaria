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
            $empresaPlataforma = \App\Models\Empresa::where('eh_plataforma', true)->first();
            if ($empresaPlataforma) {
                $u = Usuario::withoutGlobalScopes()->create([
                    'empresa_id' => $empresaPlataforma->id,
                    'nome' => 'Administrador',
                    'login' => $login,
                    'email' => $login . '@maltaris.local',
                    'senha' => PasswordService::hash($senha),
                    'adm' => 1,
                    'ativo' => 1,
                    'permissao' => '[]',
                ]);
            } else {
                $res = $onboarding->registrar([
                    'razao_social' => 'Maltaris Plataforma',
                    'nome_fantasia' => 'Maltaris Plataforma',
                    'cpf_cnpj' => '00.000.000/0001-' . random_int(10, 99),
                    'email' => 'admin@maltaris.local',
                    'cidade_id' => 1,
                    'dono_nome' => 'Administrador',
                    'dono_login' => $login,
                    'dono_senha' => $senha,
                    'plano_slug' => 'completo',
                ]);
                $u = $res['usuarioDono'];
                $res['empresa']->eh_plataforma = true;
                $res['empresa']->save();
            }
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
