<?php

namespace Tests\Feature;

use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHardwareIotTest extends TestCase
{
    use RefreshDatabase;

    public function test_apenas_super_admin_acessa_engenharia_esp32_e_gera_firmware(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Plataforma BREWOPS', 'cpf_cnpj' => '91000000000191',
            'email' => 'plat_hw@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_hw', 'dono_senha' => 'Senh@1234',
        ]);
        $admin['empresa']->eh_plataforma = true;
        $admin['empresa']->save();

        $cliente = $onboarding->registrar([
            'razao_social' => 'Cervejaria Comum', 'cpf_cnpj' => '91111111000191',
            'email' => 'cli_hw@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Cli', 'dono_login' => 'cli_hw', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);

        $sessSuper = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];
        $sessCli = ['id' => $cliente['usuarioDono']->id, 'empresa' => $cliente['empresa']->id, 'super' => 0, 'adm' => 1];

        // Usuário comum bloqueado (403) e não vê link no menu
        $this->withSession(['user_logged' => $sessCli])
            ->get('/admin/iot-hardware')
            ->assertStatus(403);

        $this->withSession(['user_logged' => $sessCli])
            ->get('/gestao/indicadores')
            ->assertStatus(200)
            ->assertDontSee('/admin/iot-hardware');

        // Super Admin acessa HTTP 200 e gera firmware .ino customizado
        $this->withSession(['user_logged' => $sessSuper])
            ->get('/admin/iot-hardware')
            ->assertStatus(200)
            ->assertSee('Projeto Oficial da Chopeira Inteligente LughBier');

        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/iot-hardware/firmware', [
                '_token' => 't',
                'ssid' => 'CervejariaWiFi',
                'wifi_pass' => 'Segredo123',
                'api_base' => 'https://brewflow-one.vercel.app/api/iot/v1',
                'device_token' => 'iot_tok_xyz',
                'pino_sensor' => 27,
                'pino_valvula' => 26,
                'baixar' => 1,
            ])->assertStatus(200)
            ->assertSee('CervejariaWiFi')
            ->assertSee('iot_tok_xyz');
    }
}
