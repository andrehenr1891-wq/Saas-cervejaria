<?php

namespace Tests\Feature;

use App\Models\Esp32Dispositivo;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Esp32MontagemFirmwareTest extends TestCase
{
    use RefreshDatabase;

    public function test_estudio_montagem_firmware_personalizado_sync_remota_e_isolamento(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Plataforma BREWOPS', 'cpf_cnpj' => '88000000000188',
            'email' => 'plat_mont@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_mont', 'dono_senha' => 'Senh@1234',
        ]);
        $admin['empresa']->eh_plataforma = true;
        $admin['empresa']->save();

        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria Montagem A', 'cpf_cnpj' => '88222222000188',
            'email' => 'mont_a@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'MontA', 'dono_login' => 'mont_a', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'enterprise-iot',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria Montagem B', 'cpf_cnpj' => '88333333000188',
            'email' => 'mont_b@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'MontB', 'dono_login' => 'mont_b', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'enterprise-iot',
        ]);

        $sessSuper = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];
        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $sessB = ['id' => $b['usuarioDono']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1];

        $disp = Esp32Dispositivo::withoutGlobalScopes()->create([
            'empresa_id' => $a['empresa']->id,
            'codigo_hardware' => 'ESP32-MONT-01',
            'nome' => 'Torneira Modular',
            'token_hash' => hash('sha256', 'tok_mont_inicial'),
            'pulsos_por_litro' => 450,
            'preco_por_100ml' => 3.5,
            'ativo' => true,
        ]);

        // 1. Cliente e Super Admin acessam seus respectivos estúdios
        $this->withSession(['user_logged' => $sessA])->get('/tap-iot/montagem')->assertStatus(200);
        $this->withSession(['user_logged' => $sessSuper])->get('/admin/iot-hardware')->assertStatus(200);

        // 2. Salvar configuração modular (YF-B1 -> 588 pulsos/L, OLED = true, GPIO 32)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/tap-iot/' . $disp->id . '/montagem', [
                '_token' => 't',
                'sensor_modelo' => 'yf_b1',
                'acionamento' => 'rele_5v',
                'usar_oled' => '1',
                'pino_sensor' => 32,
                'pino_valvula' => 25,
                'modo_cobranca' => 'pix_prepago',
                'preco_por_100ml' => 4.5,
            ])->assertRedirect();

        $disp->refresh();
        $this->assertSame(588.0, (float) $disp->pulsos_por_litro);
        $this->assertTrue((bool) ($disp->hardware_config['usar_oled'] ?? false));

        // 3. Isolamento cross-tenant -> 404
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/tap-iot/' . $disp->id . '/montagem', [
                '_token' => 't', 'sensor_modelo' => 'yf_s201', 'acionamento' => 'rele_5v', 'pino_sensor' => 27, 'pino_valvula' => 26, 'modo_cobranca' => 'pix_prepago', 'preco_por_100ml' => 1,
            ])->assertStatus(404);

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/tap-iot/' . $disp->id . '/firmware', ['_token' => 't'])
            ->assertStatus(404);

        // 4. Download do firmware personalizado reflete #define USAR_OLED 1 e FLOW_PIN = 32
        $respFw = $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/tap-iot/' . $disp->id . '/firmware', [
                '_token' => 't',
                'ssid' => 'Taproom5G',
                'wifi_pass' => 'Cerveja123',
                'device_token' => 'tok_mont_final',
            ])->assertStatus(200);

        $ino = $respFw->getContent();
        $this->assertStringContainsString('#define USAR_OLED 1', $ino);
        $this->assertStringContainsString('const int FLOW_PIN = 32;', $ino);
        $this->assertStringContainsString('Taproom5G', $ino);

        // 5. GET /api/iot/v1/status retorna bloco config atualizado para sync sem fio
        $disp->token_hash = hash('sha256', 'tok_sync_test');
        $disp->save();

        $this->withHeader('X-Device-Token', 'tok_sync_test')
            ->getJson('/api/iot/v1/status')
            ->assertStatus(200)
            ->assertJsonPath('config.sensor_modelo', 'yf_b1')
            ->assertJsonPath('config.usar_oled', true)
            ->assertJsonPath('config.pino_sensor', 32);
    }
}
