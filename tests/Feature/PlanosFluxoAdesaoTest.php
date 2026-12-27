<?php

namespace Tests\Feature;

use App\Mail\CredenciaisAcessoMail;
use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use App\Models\SaasPedidoAdesao;
use App\Models\Usuario;
use App\Services\CervejariaOnboardingService;
use App\Services\PasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlanosFluxoAdesaoTest extends TestCase
{
    use RefreshDatabase;

    private function criarSuperAdmin(): array
    {
        $res = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Plataforma BREWOPS', 'cpf_cnpj' => '99000000000199',
            'email' => 'plat@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_planos', 'dono_senha' => 'Senh@1234',
        ]);
        $res['empresa']->eh_plataforma = true;
        $res['empresa']->save();

        return [$res, ['id' => $res['usuarioDono']->id, 'empresa' => $res['empresa']->id, 'super' => 1, 'adm' => 1]];
    }

    public function test_seletor_de_funcoes_do_plano_controla_acesso_aos_modulos(): void
    {
        [, $sessSuper] = $this->criarSuperAdmin();

        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/planos', [
                '_token' => 't',
                'nome' => 'Plano Básico',
                'slug' => 'basico-seletor',
                'valor' => 99.90,
                'intervalo_dias' => 30,
                'modo_liberacao' => 'automatico_pagamento',
                'modulos' => ['site_publico' => '1', 'clientes_crm' => '1', 'eventos_barris' => '1'],
            ])->assertRedirect();

        $planoBasico = Plano::where('slug', 'basico-seletor')->firstOrFail();
        $this->assertTrue($planoBasico->permiteRecurso('barris'));
        $this->assertFalse($planoBasico->permiteRecurso('producao'));

        $cliente = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Cervejaria Básica', 'cpf_cnpj' => '99111111000199',
            'email' => 'bas@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Bas', 'dono_login' => 'bas_usr', 'dono_senha' => 'Senh@1234',
            'plano_id' => $planoBasico->id,
        ]);

        $sessCli = ['id' => $cliente['usuarioDono']->id, 'empresa' => $cliente['empresa']->id, 'super' => 0, 'adm' => 1];

        $this->withSession(['user_logged' => $sessCli])
            ->get('/eventos/painel')
            ->assertStatus(200);

        $this->withSession(['user_logged' => $sessCli])
            ->get('/producao/painel')
            ->assertStatus(403);
    }

    public function test_plano_gratuito_exige_aprovacao_super_admin_e_envia_email(): void
    {
        Mail::fake();
        [, $sessSuper] = $this->criarSuperAdmin();

        $plano = Plano::create([
            'nome' => 'Gratuito Piloto',
            'slug' => 'gratuito-piloto',
            'valor' => 0,
            'intervalo_dias' => 30,
            'visivel' => true,
            'modo_liberacao' => 'aprovacao_admin',
            'config' => ['modulos' => ['site_publico' => true]],
        ]);

        $this->withSession(['_token' => 't'])
            ->post('/contratar/gratuito-piloto', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Gratuita',
                'cpf_cnpj' => '88111111000188',
                'email' => 'gratis@cervejaria.test',
                'whatsapp' => '31999998888',
                'cidade_uf' => 'Caeté/MG',
            ])->assertRedirect();

        $pedido = SaasPedidoAdesao::where('email', 'gratis@cervejaria.test')->firstOrFail();
        $this->assertSame('aguardando_aprovacao', $pedido->status);

        $this->withSession(['user_logged' => $sessSuper])
            ->get('/admin/solicitacoes')
            ->assertStatus(200)
            ->assertSee('Cervejaria Gratuita');

        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/solicitacoes/' . $pedido->id . '/aprovar', ['_token' => 't'])
            ->assertRedirect();

        $pedido->refresh();
        $this->assertSame('ativo', $pedido->status);
        $this->assertNotNull($pedido->empresa_id);
        Mail::assertSent(CredenciaisAcessoMail::class, fn ($m) => $m->hasTo('gratis@cervejaria.test'));
    }

    public function test_plano_pago_libera_automaticamente_apos_webhook_e_permite_criar_login_senha(): void
    {
        [$adminRes, ] = $this->criarSuperAdmin();

        $plano = Plano::create([
            'nome' => 'Básico Mensal',
            'slug' => 'basico-mensal',
            'valor' => 149.00,
            'intervalo_dias' => 30,
            'visivel' => true,
            'modo_liberacao' => 'automatico_pagamento',
            'config' => ['modulos' => ['site_publico' => true, 'eventos_barris' => true]],
        ]);

        GatewayConfig::create([
            'provedor' => 'stripe',
            'ambiente' => 'sandbox',
            'credenciais' => ['api_key' => 'sk_test_123', 'webhook_secret' => 'whsec_test_123'],
            'ativo' => true,
        ]);

        $this->withSession(['_token' => 't'])
            ->post('/contratar/basico-mensal', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Paga',
                'cpf_cnpj' => '77111111000177',
                'email' => 'paga@cervejaria.test',
                'whatsapp' => '31988887777',
            ])->assertRedirect();

        $pedido = SaasPedidoAdesao::where('email', 'paga@cervejaria.test')->firstOrFail();
        $this->assertSame('aguardando_pagamento', $pedido->status);

        $payload = json_encode([
            'type' => 'invoice.payment_succeeded',
            'data' => ['object' => [
                'id' => 'in_adesao_1',
                'subscription' => $pedido->gateway_referencia,
                'amount_paid' => 14900,
            ]],
        ]);
        $ts = time();
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'whsec_test_123');

        $this->call('POST', '/webhooks/billing/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$ts},v1={$sig}",
        ], $payload)->assertStatus(200);

        $this->assertSame('pagamento_confirmado', $pedido->fresh()->status);

        $this->get('/ativar-conta/' . $pedido->token_ativacao)->assertStatus(200);

        $this->withSession(['_token' => 't'])
            ->post('/ativar-conta/' . $pedido->token_ativacao, [
                '_token' => 't',
                'login' => 'cervejaria.paga',
                'senha' => 'SenhaForte@2026',
                'senha_confirmation' => 'SenhaForte@2026',
            ])->assertRedirect('/login');

        $pedido->refresh();
        $this->assertSame('ativo', $pedido->status);
        $this->assertNotNull($pedido->ativado_em);

        $usuario = Usuario::withoutGlobalScopes()->where('login', 'cervejaria.paga')->firstOrFail();
        $this->assertTrue(PasswordService::verify('SenhaForte@2026', $usuario->senha));

        // Token não pode ser reutilizado
        $this->get('/ativar-conta/' . $pedido->token_ativacao)->assertStatus(404);

        // Super Admin permanece isolado como plataforma
        $this->assertTrue((bool) Empresa::find($adminRes['empresa']->id)->eh_plataforma);
    }
}
