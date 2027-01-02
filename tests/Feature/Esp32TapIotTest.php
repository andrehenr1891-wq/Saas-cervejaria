<?php

namespace Tests\Feature;

use App\Models\ContaReceber;
use App\Models\Esp32Dispositivo;
use App\Models\Esp32SessaoConsumo;
use App\Models\GatewayConfig;
use App\Models\Lote;
use App\Services\CervejariaOnboardingService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Esp32TapIotTest extends TestCase
{
    use RefreshDatabase;

    public function test_esp32_iot_crud_auth_pix_prepago_e_pospago_com_isolamento(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria IoT A', 'cpf_cnpj' => '93111111000193',
            'email' => 'iot_a@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'IoTA', 'dono_login' => 'iot_a', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'enterprise-iot',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria IoT B', 'cpf_cnpj' => '93222222000193',
            'email' => 'iot_b@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'IoTB', 'dono_login' => 'iot_b', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'enterprise-iot',
        ]);

        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $sessB = ['id' => $b['usuarioDono']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1];

        $loteA = app(TenantContext::class)->runAs($a['empresa']->id, function () {
            return Lote::create([
                'codigo_lote' => 'LT-IOT-1',
                'estilo' => 'IPA',
                'volume_inicial_litros' => 50,
                'volume_disponivel_litros' => 50,
                'data_envase' => '2026-12-20',
                'data_validade' => '2027-02-20',
                'status' => 'ativo',
            ]);
        });

        // 1. Painel /tap-iot CRUD + isolamento
        $this->withSession(['user_logged' => $sessA])
            ->get('/tap-iot')
            ->assertStatus(200);

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/tap-iot', [
                '_token' => 't',
                'codigo_hardware' => 'ESP32-TAP-01',
                'nome' => 'Torneira 1 IPA',
                'pulsos_por_litro' => 450,
                'preco_por_100ml' => 4.00,
                'modo_cobranca' => 'pix_prepago',
                'lote_id' => $loteA->id,
            ])->assertRedirect();

        $disp = Esp32Dispositivo::withoutGlobalScopes()->where('codigo_hardware', 'ESP32-TAP-01')->firstOrFail();

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/tap-iot/' . $disp->id, ['_token' => 't'])
            ->assertStatus(404);

        // Define token conhecido para testar autenticação IoT
        $plainToken = 'iot_test_token_seguro_123';
        $disp->token_hash = hash('sha256', $plainToken);
        $disp->save();

        // 2. Autenticação IoT sem token ou token inválido -> 401
        $this->getJson('/api/iot/v1/status')->assertStatus(401);
        $this->withHeader('X-Device-Token', 'invalido')->getJson('/api/iot/v1/status')->assertStatus(401);

        // 3. Fluxo PIX pré-pago via autoatendimento + webhook Stripe -> libera válvula -> ESP32 reporta consumo
        GatewayConfig::create([
            'provedor' => 'stripe',
            'ambiente' => 'sandbox',
            'credenciais' => ['api_key' => 'sk_test_123', 'webhook_secret' => 'whsec_iot_123'],
            'ativo' => true,
        ]);

        $this->get('/autoatendimento/ESP32-TAP-01')->assertStatus(200);
        $this->withSession(['_token' => 't'])
            ->post('/autoatendimento/ESP32-TAP-01', [
                '_token' => 't',
                'metodo_pagamento' => 'pix',
                'ml_autorizados' => 500,
            ])->assertRedirect();

        $sessaoPix = Esp32SessaoConsumo::withoutGlobalScopes()->where('dispositivo_id', $disp->id)->firstOrFail();
        $this->assertSame('aguardando_pagamento', $sessaoPix->status);

        $payload = json_encode([
            'type' => 'invoice.payment_succeeded',
            'data' => ['object' => [
                'id' => 'in_iot_1',
                'subscription' => $sessaoPix->gateway_cobranca_id,
                'amount_paid' => 2000,
            ]],
        ]);
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'whsec_iot_123');
        $this->call('POST', '/webhooks/billing/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
        ], $payload)->assertStatus(200);

        $this->withHeader('X-Device-Token', $plainToken)
            ->getJson('/api/iot/v1/status')
            ->assertStatus(200)
            ->assertJson([
                'autorizado' => true,
                'sessao_codigo' => $sessaoPix->codigo_sessao,
                'limite_ml' => 500,
            ]);

        // ESP32 reporta 225 pulsos (500 ml) e finaliza
        $this->withHeader('X-Device-Token', $plainToken)
            ->postJson('/api/iot/v1/consumo', [
                'codigo_sessao' => $sessaoPix->codigo_sessao,
                'pulsos' => 225,
                'finalizar' => true,
            ])->assertStatus(200)
            ->assertJson([
                'ml_consumidos' => 500,
                'valor_cobrado' => 20.0,
                'status' => 'paga',
            ]);

        $this->assertFalse((bool) $disp->fresh()->valvula_aberta);
        $this->assertSame(49.5, (float) $loteA->fresh()->volume_disponivel_litros);
        $this->assertSame(1, ContaReceber::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->where('status', 1)->count());

        // 4. Fluxo pós-pago cartão
        $this->withSession(['_token' => 't'])
            ->post('/autoatendimento/ESP32-TAP-01', [
                '_token' => 't',
                'metodo_pagamento' => 'cartao',
                'ml_autorizados' => 1000,
            ])->assertRedirect();

        $sessaoCartao = Esp32SessaoConsumo::withoutGlobalScopes()
            ->where('dispositivo_id', $disp->id)
            ->where('metodo_pagamento', 'cartao')
            ->firstOrFail();

        $this->withHeader('X-Device-Token', $plainToken)
            ->postJson('/api/iot/v1/consumo', [
                'codigo_sessao' => $sessaoCartao->codigo_sessao,
                'pulsos' => 135, // 300 ml
                'finalizar' => true,
            ])->assertStatus(200)
            ->assertJson([
                'ml_consumidos' => 300,
                'valor_cobrado' => 12.0,
                'status' => 'finalizada',
            ]);

        $this->assertSame(1, ContaReceber::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->where('status', 0)->count());
    }
}
