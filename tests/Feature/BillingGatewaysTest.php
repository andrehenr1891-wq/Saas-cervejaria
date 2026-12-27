<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use App\Services\AssinaturaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BillingGatewaysTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_subscription_and_hmac_webhook(): void
    {
        Http::fake([
            'api.stripe.com/v1/subscriptions' => Http::response(['id' => 'sub_stripe_123'], 200),
        ]);

        $emp = Empresa::create([
            'nome' => 'Brew Stripe', 'razao_social' => 'Brew Stripe Ltda', 'cpf_cnpj' => '11111111000111',
            'email' => 's@brew.test', 'status' => 1, 'hash' => 'h-stripe',
        ]);
        $plano = Plano::create(['nome' => 'Completo', 'valor' => 299.00, 'intervalo_dias' => 30]);

        $gw = new GatewayConfig(['provedor' => 'stripe', 'ambiente' => 'sandbox', 'ativo' => true]);
        $gw->setCredenciais(['api_key' => 'sk_test_123', 'webhook_secret' => 'whsec_test']);
        $gw->save();

        $assinatura = app(AssinaturaService::class)->contratar($emp, $plano, 'stripe');
        $this->assertSame('sub_stripe_123', $assinatura->assinatura_externa_id);

        $payload = json_encode([
            'type' => 'invoice.paid',
            'data' => ['object' => ['id' => 'in_1', 'subscription' => 'sub_stripe_123', 'amount_paid' => 29900]],
        ]);
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'whsec_test');

        $this->call('POST', '/webhooks/billing/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
        ], $payload)->assertStatus(200);

        $this->assertSame('ativa', $assinatura->fresh()->status);
    }

    public function test_pagarme_subscription_and_hmac_webhook(): void
    {
        Http::fake([
            'api.pagar.me/core/v5/subscriptions' => Http::response(['id' => 'sub_pagarme_1'], 200),
        ]);

        $emp = Empresa::create([
            'nome' => 'Brew PagarMe', 'razao_social' => 'Brew PagarMe Ltda', 'cpf_cnpj' => '22222222000122',
            'email' => 'p@brew.test', 'status' => 1, 'hash' => 'h-pagarme',
        ]);
        $plano = Plano::create(['nome' => 'Eventos', 'valor' => 149.00, 'intervalo_dias' => 30]);

        $gw = new GatewayConfig(['provedor' => 'pagarme', 'ambiente' => 'sandbox', 'ativo' => true]);
        $gw->setCredenciais(['api_key' => 'sk_pagarme', 'webhook_secret' => 'pm_sec']);
        $gw->save();

        $assinatura = app(AssinaturaService::class)->contratar($emp, $plano, 'pagarme');
        $this->assertSame('sub_pagarme_1', $assinatura->assinatura_externa_id);

        $payload = json_encode([
            'type' => 'charge.paid',
            'data' => ['id' => 'ch_1', 'amount' => 14900, 'subscription' => ['id' => 'sub_pagarme_1']],
        ]);
        $sig = 'sha256=' . hash_hmac('sha256', $payload, 'pm_sec');

        $this->call('POST', '/webhooks/billing/pagarme', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE' => $sig,
        ], $payload)->assertStatus(200);

        $this->assertSame('ativa', $assinatura->fresh()->status);
    }

    public function test_mercadopago_creates_subscription(): void
    {
        Http::fake([
            'api.mercadopago.com/preapproval' => Http::response(['id' => 'mp_pre_1'], 200),
        ]);

        $emp = Empresa::create([
            'nome' => 'Brew MP', 'razao_social' => 'Brew MP Ltda', 'cpf_cnpj' => '33333333000133',
            'email' => 'mp@brew.test', 'status' => 1, 'hash' => 'h-mp',
        ]);
        $plano = Plano::create(['nome' => 'Vitrine', 'valor' => 79.00, 'intervalo_dias' => 30]);

        $gw = new GatewayConfig(['provedor' => 'mercadopago', 'ambiente' => 'sandbox', 'ativo' => true]);
        $gw->setCredenciais(['api_key' => 'APP_USR_test']);
        $gw->save();

        $assinatura = app(AssinaturaService::class)->contratar($emp, $plano, 'mercadopago');
        $this->assertSame('mp_pre_1', $assinatura->assinatura_externa_id);
    }
}
