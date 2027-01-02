<?php

namespace Tests\Feature;

use App\Models\Esp32Dispositivo;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Esp32WifiConexaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_conectar_pareamento_6_digitos_telemetria_rssi_e_calibracao(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Plataforma BREWOPS', 'cpf_cnpj' => '90111111000190',
            'email' => 'plat_wf@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_wf', 'dono_senha' => 'Senh@1234',
        ]);
        $admin['empresa']->eh_plataforma = true;
        $admin['empresa']->save();

        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria WiFi A', 'cpf_cnpj' => '90222222000190',
            'email' => 'wf_a@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'WfA', 'dono_login' => 'wf_a', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'enterprise-iot',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria WiFi B', 'cpf_cnpj' => '90333333000190',
            'email' => 'wf_b@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'WfB', 'dono_login' => 'wf_b', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'enterprise-iot',
        ]);

        $sessSuper = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];
        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $sessB = ['id' => $b['usuarioDono']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1];

        $disp = Esp32Dispositivo::withoutGlobalScopes()->create([
            'empresa_id' => $a['empresa']->id,
            'codigo_hardware' => 'ESP32-WIFI-01',
            'nome' => 'Chopeira Taproom',
            'token_hash' => hash('sha256', 'tok_inicial'),
            'pulsos_por_litro' => 450,
            'preco_por_100ml' => 3.5,
            'ativo' => true,
        ]);

        // 1. Menu /tap-iot/conectar HTTP 200 e geração de código de pareamento com isolamento
        $this->withSession(['user_logged' => $sessA])
            ->get('/tap-iot/conectar')
            ->assertStatus(200)
            ->assertSee('Chopeira Taproom');

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/tap-iot/' . $disp->id . '/codigo-pareamento', ['_token' => 't'])
            ->assertStatus(404);

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/tap-iot/' . $disp->id . '/codigo-pareamento', ['_token' => 't'])
            ->assertRedirect();

        $disp->refresh();
        $codigo = $disp->codigo_pareamento;
        $this->assertNotNull($codigo);
        $this->assertSame(6, strlen($codigo));

        // 2. Pareamento via POST /api/iot/v1/parear
        $this->postJson('/api/iot/v1/parear', [
            'codigo_hardware' => 'ESP32-WIFI-01',
            'codigo_pareamento' => 'ERRADO',
        ])->assertStatus(401);

        $respParear = $this->postJson('/api/iot/v1/parear', [
            'codigo_hardware' => 'ESP32-WIFI-01',
            'codigo_pareamento' => $codigo,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $novoToken = $respParear->json('device_token');
        $this->assertNotEmpty($novoToken);

        // Código invalidado após uso
        $this->postJson('/api/iot/v1/parear', [
            'codigo_hardware' => 'ESP32-WIFI-01',
            'codigo_pareamento' => $codigo,
        ])->assertStatus(401);

        // 3. Heartbeat com rssi e ip + Auto-calibração
        $this->withHeader('X-Device-Token', $novoToken)
            ->getJson('/api/iot/v1/status?rssi=-58&ip=192.168.1.88')
            ->assertStatus(200);

        $disp->refresh();
        $this->assertSame(-58, $disp->rssi_wifi);
        $this->assertSame('192.168.1.88', $disp->ip_local);

        $this->withSession(['user_logged' => $sessA])
            ->get('/tap-iot/' . $disp->id . '/ping-status')
            ->assertStatus(200)
            ->assertJson(['online' => true, 'rssi_wifi' => -58, 'ip_local' => '192.168.1.88']);

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/tap-iot/' . $disp->id . '/calibrar', [
                '_token' => 't',
                'pulsos_medidos' => 240,
                'ml_real_medido' => 500,
            ])->assertRedirect();

        $this->assertSame(480.0, (float) $disp->fresh()->pulsos_por_litro);

        // 4. Firmware gerado contém Captive Portal NVS
        $this->withSession(['user_logged' => $sessSuper])
            ->get('/admin/iot-hardware')
            ->assertStatus(200)
            ->assertSee('Preferences.h')
            ->assertSee('WebServer.h')
            ->assertSee('DNSServer.h')
            ->assertSee('/parear');
    }
}
