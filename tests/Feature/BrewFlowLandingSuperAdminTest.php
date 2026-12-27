<?php

namespace Tests\Feature;

use App\Models\AcessorioEvento;
use App\Models\Empresa;
use App\Models\ItemTabelaPrecoRevenda;
use App\Models\PedidoEvento;
use App\Models\PedidoRevenda;
use App\Models\Plano;
use App\Models\Revendedor;
use App\Models\TabelaPrecoRevenda;
use App\Models\TanqueProducao;
use App\Services\CervejariaOnboardingService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrewFlowLandingSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_brewflow_and_dynamic_plans(): void
    {
        Plano::create(['nome' => 'Eventos Pro', 'valor' => 149.90, 'intervalo_dias' => 30, 'visivel' => 1]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('BrewFlow')
            ->assertSee('Eventos Pro');
    }

    public function test_super_admin_platform_company_is_not_counted_as_brewery_client(): void
    {
        $this->artisan('saas:criar-admin', ['login' => 'super_adm_x', 'senha' => 'Senh@12345'])->assertExitCode(0);

        $cliente = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Cedros Bier', 'cpf_cnpj' => '11111111000111',
            'email' => 'c@b.com', 'cidade_id' => 1, 'dono_nome' => 'Dono', 'dono_login' => 'cedros_u', 'dono_senha' => 'Senh@1234',
        ]);

        $this->assertSame(1, Empresa::clientes()->count());
        $this->assertSame($cliente['empresa']->id, Empresa::clientes()->first()->id);
    }

    public function test_tanques_acessorios_post_event_rating_and_reseller_reorder(): void
    {
        $emp = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Brew Dif', 'cpf_cnpj' => '22222222000122',
            'email' => 'd@b.com', 'cidade_id' => 1, 'dono_nome' => 'D', 'dono_login' => 'dif_u', 'dono_senha' => 'Senh@1234', 'plano_slug' => 'completo',
        ]);
        $sess = ['id' => $emp['usuarioDono']->id, 'empresa' => $emp['empresa']->id, 'super' => 0, 'adm' => 1];

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/producao/tanques', ['_token' => 't', 'codigo' => 'TQ-01', 'capacidade_litros' => 500, 'status' => 'livre'])
            ->assertRedirect();
        $this->assertSame(1, TanqueProducao::withoutGlobalScopes()->where('empresa_id', $emp['empresa']->id)->count());

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/eventos/acessorios', ['_token' => 't', 'codigo' => 'CO2-01', 'nome' => 'Cilindro 6kg', 'tipo' => 'cilindro_co2'])
            ->assertRedirect();
        $this->assertSame(1, AcessorioEvento::withoutGlobalScopes()->where('empresa_id', $emp['empresa']->id)->count());

        [$pedido, $rev, $pedRev] = app(TenantContext::class)->runAs($emp['empresa']->id, function () {
            $p = PedidoEvento::create([
                'cliente_nome' => 'Evento Avaliado', 'codigo_publico' => 'EV-AV1', 'token_aprovacao' => 'tok-av1',
                'status' => 'finalizado', 'data_evento' => now(), 'litros_solicitados' => 50,
            ]);
            $tab = TabelaPrecoRevenda::create(['nome' => 'Tab 1', 'ativo' => true]);
            ItemTabelaPrecoRevenda::create(['tabela_preco_id' => $tab->id, 'produto_id' => 1, 'preco_unitario' => 20, 'quantidade_minima' => 1]);
            $r = Revendedor::create(['tabela_preco_id' => $tab->id, 'razao_social' => 'Bar X', 'cpf_cnpj' => '999', 'email' => 'x@b.com', 'token_portal' => 'tok-rev-x', 'ativo' => true]);
            $pr = PedidoRevenda::create(['revendedor_id' => $r->id, 'codigo' => 'REV-OLD', 'status' => 'entregue', 'valor_total' => 200, 'itens' => [['produto_id' => 1, 'quantidade' => 10]]]);
            return [$p, $r, $pr];
        });

        $this->withSession(['_token' => 't'])
            ->post('/proposta/tok-av1/avaliar', ['_token' => 't', 'avaliacao_nota' => 5, 'avaliacao_comentario' => 'Chope perfeito!'])
            ->assertRedirect();
        $this->assertSame(5, (int) $pedido->fresh()->avaliacao_nota);

        $this->withSession(['_token' => 't'])
            ->postJson('/revendedor/tok-rev-x/recomprar/' . $pedRev->id, ['_token' => 't'])
            ->assertStatus(201);
        $this->assertSame(2, PedidoRevenda::withoutGlobalScopes()->where('empresa_id', $emp['empresa']->id)->count());
    }
}
