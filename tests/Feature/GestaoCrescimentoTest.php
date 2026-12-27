<?php

namespace Tests\Feature;

use App\Http\Middleware\VerificaFiscalValidado;
use App\Models\Assinatura;
use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\ItemTabelaPrecoRevenda;
use App\Models\PedidoEvento;
use App\Models\Plano;
use App\Models\Revendedor;
use App\Models\TabelaPrecoRevenda;
use App\Services\AssinaturaService;
use App\Services\IndicadoresService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GestaoCrescimentoTest extends TestCase
{
    use RefreshDatabase;

    private function criarEmpresa(bool $fiscalValidado = false): Empresa
    {
        return Empresa::create([
            'nome' => 'Cervejaria Gestão',
            'razao_social' => 'Cervejaria Gestão Ltda',
            'nome_fantasia' => 'Cervejaria Gestão',
            'cpf_cnpj' => '12345678000190',
            'email' => 'gestao@cervejaria.test',
            'telefone' => '31999999999',
            'cidade_id' => 1,
            'rua' => 'Rua A',
            'numero' => '10',
            'bairro' => 'Centro',
            'status' => 1,
            'fiscal_validado_contador' => $fiscalValidado,
            'permissao' => '[]',
            'hash' => 'hash-' . uniqid(),
        ]);
    }

    public function test_indicadores_resumo_calculates_tenant_kpis(): void
    {
        $emp = $this->criarEmpresa();
        app(TenantContext::class)->runAs($emp->id, function () {
            PedidoEvento::create([
                'cliente_nome' => 'Evento KPI',
                'codigo_publico' => 'EV-KPI',
                'token_aprovacao' => 'tok-kpi',
                'status' => 'aprovado',
                'data_evento' => now(),
                'litros_solicitados' => 100,
                'valor_total' => 2000,
                'custo_estimado' => 700,
            ]);

            $res = app(IndicadoresService::class)->resumoTenant();
            $this->assertSame(2000.0, $res['receita_eventos']);
            $this->assertSame(700.0, $res['custo_eventos']);
        });
    }

    public function test_reseller_portal_orders_using_specific_price_table(): void
    {
        $emp = $this->criarEmpresa();
        $revendedor = app(TenantContext::class)->runAs($emp->id, function () {
            $tabela = TabelaPrecoRevenda::create(['nome' => 'Bares Parceiros', 'ativo' => true]);
            ItemTabelaPrecoRevenda::create([
                'tabela_preco_id' => $tabela->id,
                'produto_id' => 55,
                'preco_unitario' => 18.50,
                'quantidade_minima' => 1,
            ]);

            return Revendedor::create([
                'tabela_preco_id' => $tabela->id,
                'razao_social' => 'Bar do Zé',
                'cpf_cnpj' => '98765432000111',
                'email' => 'bar@ze.test',
                'token_portal' => 'tok-revendedor-123',
                'ativo' => true,
            ]);
        });

        $this->withSession(['_token' => 'test-csrf'])
            ->withHeader('X-CSRF-TOKEN', 'test-csrf')
            ->postJson('/revendedor/' . $revendedor->token_portal . '/pedidos', [
                'itens' => [['produto_id' => 55, 'quantidade' => 10]],
            ])->assertStatus(201)->assertJsonPath('valor_total', 185);
    }

    public function test_recurring_billing_and_webhook_activates_and_blocks_tenant(): void
    {
        $emp = $this->criarEmpresa();
        $plano = Plano::create([
            'nome' => 'Plano Admin',
            'valor' => 199.90,
            'maximo_clientes' => -1, 'maximo_produtos' => -1, 'maximo_fornecedores' => -1,
            'maximo_nfes' => -1, 'maximo_nfces' => -1, 'maximo_cte' => 0, 'maximo_mdfe' => 0,
            'maximo_evento' => -1, 'maximo_usuario' => -1, 'delivery' => 0, 'perfil_id' => 1,
            'descricao' => 'Configurado pelo admin', 'img' => '', 'intervalo_dias' => 30,
            'visivel' => 1, 'maximo_usuario_simultaneo' => -1, 'armazenamento' => 5000, 'api_sieg' => 0,
        ]);

        $gw = new GatewayConfig(['provedor' => 'asaas', 'ambiente' => 'sandbox', 'ativo' => true]);
        $gw->setCredenciais(['api_key' => 'sandbox_key', 'webhook_secret' => 'sec_123']);
        $gw->save();

        Http::fake([
            'sandbox.asaas.com/*' => Http::response(['id' => 'asaas_sub_test'], 200),
        ]);

        $service = app(AssinaturaService::class);
        $assinatura = $service->contratar($emp, $plano, 'asaas');
        $this->assertSame('pendente', $assinatura->status);

        $this->postJson('/webhooks/billing/asaas', [
            'evento' => 'pagamento_confirmado',
            'assinatura_externa_id' => $assinatura->assinatura_externa_id,
            'fatura_externa_id' => 'fat_01',
            'valor' => 199.90,
        ], ['X-Webhook-Secret' => 'sec_123'])->assertStatus(200);

        $this->assertSame('ativa', $assinatura->fresh()->status);

        $this->postJson('/webhooks/billing/asaas', [
            'evento' => 'pagamento_atrasado',
            'assinatura_externa_id' => $assinatura->assinatura_externa_id,
        ], ['X-Webhook-Secret' => 'sec_123'])->assertStatus(200);

        $this->assertSame('inadimplente', $assinatura->fresh()->status);
        $this->assertSame(0, $emp->fresh()->status);
    }

    public function test_fiscal_middleware_blocks_without_accountant_validation(): void
    {
        $emp = $this->criarEmpresa(false);
        app(TenantContext::class)->runAs($emp->id, function () {
            $mw = new VerificaFiscalValidado();
            $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
            $mw->handle(Request::create('/nfe', 'POST'), fn () => response('OK'));
        });
    }
}
