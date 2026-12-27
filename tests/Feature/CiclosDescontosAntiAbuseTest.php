<?php

namespace Tests\Feature;

use App\Models\Assinatura;
use App\Models\FaturaAssinatura;
use App\Models\GatewayConfig;
use App\Models\Plano;
use App\Models\SaasBloqueioGratuito;
use App\Models\SaasPedidoAdesao;
use App\Services\AssinaturaService;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CiclosDescontosAntiAbuseTest extends TestCase
{
    use RefreshDatabase;

    private function criarSuperAdmin(): array
    {
        $res = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Plataforma BREWOPS', 'cpf_cnpj' => '98000000000198',
            'email' => 'plat2@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_ciclo', 'dono_senha' => 'Senh@1234',
        ]);
        $res['empresa']->eh_plataforma = true;
        $res['empresa']->save();

        return [$res, ['id' => $res['usuarioDono']->id, 'empresa' => $res['empresa']->id, 'super' => 1, 'adm' => 1]];
    }

    public function test_calculo_backend_de_desconto_para_3_6_12_meses_e_rejeicao_de_manipulacao(): void
    {
        [, $sessSuper] = $this->criarSuperAdmin();

        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/planos', [
                '_token' => 't',
                'nome' => 'Plano Pro Ciclos',
                'slug' => 'pro-ciclos',
                'valor' => 100.00,
                'intervalo_dias' => 30,
                'desconto_3m' => 10,
                'desconto_6m' => 15,
                'desconto_12m' => 25,
                'permite_recorrencia' => 1,
                'modulos' => ['site_publico' => '1', 'eventos_barris' => '1'],
            ])->assertRedirect();

        $plano = Plano::where('slug', 'pro-ciclos')->firstOrFail();

        $this->assertSame(270.0, $plano->calcularValorCiclo(3)['valor_final']);
        $this->assertSame(510.0, $plano->calcularValorCiclo(6)['valor_final']);
        $this->assertSame(900.0, $plano->calcularValorCiclo(12)['valor_final']);

        // Mesmo que o cliente envie valor_final manipulado no POST, o backend ignora e calcula R$ 900,00
        $this->withSession(['_token' => 't'])
            ->post('/contratar/pro-ciclos', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Anual',
                'cpf_cnpj' => '66111111000166',
                'email' => 'anual@cervejaria.test',
                'whatsapp' => '31977776666',
                'ciclo_meses' => 12,
                'renovacao_automatica' => 1,
                'valor_final' => 1.00,
            ])->assertRedirect();

        $pedido = SaasPedidoAdesao::where('email', 'anual@cervejaria.test')->firstOrFail();
        $this->assertSame(12, $pedido->ciclo_meses);
        $this->assertSame(25.0, $pedido->desconto_ciclo_percentual);
        $this->assertSame(900.0, $pedido->valor_final);
        $this->assertTrue($pedido->renovacao_automatica);
    }

    public function test_webhook_renova_assinatura_anual_por_12_meses(): void
    {
        $plano = Plano::create([
            'nome' => 'Anual Teste',
            'slug' => 'anual-teste',
            'valor' => 100.00,
            'intervalo_dias' => 30,
            'visivel' => true,
            'modo_liberacao' => 'automatico_pagamento',
            'config' => ['descontos_ciclos' => ['anual_12m' => 20], 'permite_recorrencia' => true],
        ]);

        GatewayConfig::create([
            'provedor' => 'stripe',
            'ambiente' => 'sandbox',
            'credenciais' => ['api_key' => 'sk_test_123', 'webhook_secret' => 'whsec_ciclo_123'],
            'ativo' => true,
        ]);

        $cli = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Cervejaria Ciclo 12M', 'cpf_cnpj' => '55111111000155',
            'email' => 'c12@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'C12', 'dono_login' => 'c12_usr', 'dono_senha' => 'Senh@1234',
            'plano_id' => $plano->id,
        ]);

        $ass = Assinatura::create([
            'empresa_id' => $cli['empresa']->id,
            'plano_id' => $plano->id,
            'provedor' => 'stripe',
            'assinatura_externa_id' => 'sub_anual_123',
            'status' => 'pendente',
            'valor_cobrado' => 960.00,
            'ciclo_meses' => 12,
            'desconto_ciclo_percentual' => 20,
            'renovacao_automatica' => true,
        ]);

        $payload = json_encode([
            'type' => 'invoice.payment_succeeded',
            'data' => ['object' => [
                'id' => 'in_anual_1',
                'subscription' => 'sub_anual_123',
                'amount_paid' => 96000,
            ]],
        ]);
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'whsec_ciclo_123');

        $this->call('POST', '/webhooks/billing/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
        ], $payload)->assertStatus(200);

        $ass->refresh();
        $this->assertSame('ativa', $ass->status);
        $this->assertSame(now()->addMonths(12)->toDateString(), $ass->proxima_cobranca->toDateString());
    }

    public function test_plano_gratuito_bloqueia_reuso_por_ip_cpf_ou_email_alias_e_impede_renovacao(): void
    {
        [, $sessSuper] = $this->criarSuperAdmin();

        $planoGratis = Plano::create([
            'nome' => 'Gratuito Único',
            'slug' => 'gratuito-unico',
            'valor' => 0,
            'intervalo_dias' => 30,
            'visivel' => true,
            'modo_liberacao' => 'aprovacao_admin',
        ]);

        // 1ª tentativa passa
        $this->withSession(['_token' => 't'])
            ->withServerVariables(['REMOTE_ADDR' => '189.10.20.30'])
            ->post('/contratar/gratuito-unico', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Um',
                'cpf_cnpj' => '44111111000144',
                'email' => 'contato.teste@gmail.com',
                'whatsapp' => '31966665555',
            ])->assertRedirect();

        $this->assertSame(1, SaasPedidoAdesao::where('plano_id', $planoGratis->id)->count());

        // 2ª tentativa com mesmo IP (mesmo trocando CNPJ e e-mail) -> bloqueada
        $this->withSession(['_token' => 't'])
            ->withServerVariables(['REMOTE_ADDR' => '189.10.20.30'])
            ->post('/contratar/gratuito-unico', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Fake',
                'cpf_cnpj' => '33111111000133',
                'email' => 'outro@dominio.com',
                'whatsapp' => '31911112222',
            ])->assertSessionHasErrors('adesao');

        // 3ª tentativa de outro IP mas com +alias no Gmail -> bloqueada
        $this->withSession(['_token' => 't'])
            ->withServerVariables(['REMOTE_ADDR' => '200.50.60.70'])
            ->post('/contratar/gratuito-unico', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Alias',
                'cpf_cnpj' => '22111111000122',
                'email' => 'contatoteste+promo@gmail.com',
                'whatsapp' => '31933334444',
            ])->assertSessionHasErrors('adesao');

        $bloqueio = SaasBloqueioGratuito::firstOrFail();
        $this->assertSame(2, $bloqueio->tentativas_bloqueadas);

        // Plano gratuito não pode ser renovado manualmente nem via webhook
        $cli = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Cervejaria Expirada', 'cpf_cnpj' => '11999999000111',
            'email' => 'exp@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Exp', 'dono_login' => 'exp_usr', 'dono_senha' => 'Senh@1234',
            'plano_id' => $planoGratis->id,
        ]);
        $assGratis = Assinatura::create([
            'empresa_id' => $cli['empresa']->id,
            'plano_id' => $planoGratis->id,
            'provedor' => 'stripe',
            'assinatura_externa_id' => 'sub_gratis_1',
            'status' => 'inadimplente',
            'valor_cobrado' => 0,
            'renovacao_automatica' => false,
        ]);
        $fatura = FaturaAssinatura::create([
            'assinatura_id' => $assGratis->id,
            'empresa_id' => $cli['empresa']->id,
            'fatura_externa_id' => 'fat_gratis_1',
            'valor' => 0,
            'status' => 'pendente',
        ]);

        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/financeiro/faturas/' . $fatura->id . '/pagar-manual', ['_token' => 't'])
            ->assertSessionHasErrors('assinatura');
    }
}
