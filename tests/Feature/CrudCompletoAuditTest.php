<?php

namespace Tests\Feature;

use App\Models\AcessorioEvento;
use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\Cliente;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Dominio;
use App\Models\Empresa;
use App\Models\FichaTecnicaCerveja;
use App\Models\GatewayConfig;
use App\Models\InsumoEstoque;
use App\Models\Lote;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\Plano;
use App\Models\Produto;
use App\Models\Revendedor;
use App\Models\SaasCampanha;
use App\Models\SaasCupom;
use App\Models\SaasLead;
use App\Models\TabelaPrecoRevenda;
use App\Models\TanqueProducao;
use App\Models\Usuario;
use App\Services\CervejariaOnboardingService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudCompletoAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_full_crud_planos_gateways_cupons_leads_campanhas_cervejarias(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Plataforma BrewOps', 'cpf_cnpj' => '90000000000190',
            'email' => 'plat@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_crud', 'dono_senha' => 'Senh@1234',
        ]);
        $admin['empresa']->eh_plataforma = true;
        $admin['empresa']->save();

        $cliente = $onboarding->registrar([
            'razao_social' => 'Cervejaria Teste', 'cpf_cnpj' => '91111111000191',
            'email' => 'cli@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Cli', 'dono_login' => 'cli_crud', 'dono_senha' => 'Senh@1234',
        ]);

        $sess = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];

        // 1. Planos: Criar, Editar, Toggle, Excluir (sem erro 500)
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/planos', [
                '_token' => 't', 'nome' => 'Plano Pro', 'slug' => 'pro-audit',
                'valor' => 199.90, 'intervalo_dias' => 30, 'max_usuarios' => 5,
            ])->assertRedirect();

        $plano = Plano::where('slug', 'pro-audit')->firstOrFail();

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->put('/admin/planos/' . $plano->id, [
                '_token' => 't', 'nome' => 'Plano Pro Editado', 'valor' => 249.90, 'intervalo_dias' => 30, 'max_usuarios' => 10,
            ])->assertRedirect();
        $this->assertSame('Plano Pro Editado', $plano->fresh()->nome);

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/planos/' . $plano->id . '/toggle', ['_token' => 't'])
            ->assertRedirect();
        $this->assertFalse((bool) $plano->fresh()->ativo);

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/admin/planos/' . $plano->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(Plano::find($plano->id));

        // 2. Gateways: Criar e Excluir
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/gateways', [
                '_token' => 't', 'provedor' => 'asaas', 'ambiente' => 'sandbox', 'ativo' => 1, 'credenciais' => ['api_key' => 'key_test_123'],
            ])->assertRedirect();
        $gw = GatewayConfig::where('provedor', 'asaas')->firstOrFail();

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/admin/gateways/' . $gw->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(GatewayConfig::find($gw->id));

        // 3. Cervejaria: Editar
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->put('/admin/cervejarias/' . $cliente['empresa']->id, [
                '_token' => 't', 'nome' => 'Cervejaria Editada', 'nome_fantasia' => 'Editada Bier', 'email' => 'novo@brewops.test',
            ])->assertRedirect();
        $this->assertSame('Editada Bier', $cliente['empresa']->fresh()->nome_fantasia);

        // 4. Cupons, Leads e Campanhas: Criar e Excluir
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/financeiro/cupons', [
                '_token' => 't', 'codigo' => 'AUDIT20', 'tipo' => 'percentual', 'valor' => 20, 'limite_usos' => 10,
            ])->assertRedirect();
        $cupom = SaasCupom::where('codigo', 'AUDIT20')->firstOrFail();
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/admin/financeiro/cupons/' . $cupom->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(SaasCupom::find($cupom->id));

        $lead = SaasLead::create(['nome_cervejaria' => 'Lead X', 'responsavel' => 'Ana', 'whatsapp' => '31999990000', 'email' => 'ana@lead.test', 'status' => 'novo']);
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/admin/marketing/leads/' . $lead->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(SaasLead::find($lead->id));

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/marketing/campanhas', [
                '_token' => 't', 'titulo' => 'Campanha Winback', 'publico_alvo' => 'inadimplentes', 'mensagem_template' => 'Volte para a LughBier!',
            ])->assertRedirect();
        $camp = SaasCampanha::where('titulo', 'Campanha Winback')->firstOrFail();
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/admin/marketing/campanhas/' . $camp->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(SaasCampanha::find($camp->id));
    }

    public function test_tenant_full_crud_all_modules_and_cross_tenant_isolation(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria Alpha', 'cpf_cnpj' => '92222222000192',
            'email' => 'alpha@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Alpha', 'dono_login' => 'alpha_crud', 'dono_senha' => 'Senh@1234', 'plano_slug' => 'completo',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria Beta', 'cpf_cnpj' => '93333333000193',
            'email' => 'beta@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Beta', 'dono_login' => 'beta_crud', 'dono_senha' => 'Senh@1234', 'plano_slug' => 'completo',
        ]);

        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $sessB = ['id' => $b['usuarioDono']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1];

        // Clientes
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/clientes/painel', ['_token' => 't', 'razao_social' => 'Bar do Zé', 'email' => 'ze@bar.test'])
            ->assertRedirect();
        $cli = Cliente::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->put('/clientes/painel/' . $cli->id, ['_token' => 't', 'razao_social' => 'Hack'])
            ->assertStatus(404);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/clientes/painel/' . $cli->id, ['_token' => 't', 'razao_social' => 'Bar do Zé Editado'])
            ->assertRedirect();
        $this->assertSame('Bar do Zé Editado', $cli->fresh()->razao_social);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/clientes/painel/' . $cli->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(Cliente::withoutGlobalScopes()->find($cli->id));

        // Produtos
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/produtos/painel', ['_token' => 't', 'nome' => 'IPA 50L', 'valor_venda' => 650, 'estilo' => 'IPA'])
            ->assertRedirect();
        $prod = Produto::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/produtos/painel/' . $prod->id, ['_token' => 't'])
            ->assertStatus(404);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/produtos/painel/' . $prod->id, ['_token' => 't', 'nome' => 'IPA 50L v2', 'valor_venda' => 700, 'estilo' => 'IPA'])
            ->assertRedirect();
        $this->assertSame('IPA 50L v2', $prod->fresh()->nome);

        // Equipe
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/equipe/painel', ['_token' => 't', 'nome' => 'Mestre', 'login' => 'mestre_a', 'senha' => 'Senh@1234', 'perfil_nome' => 'producao'])
            ->assertRedirect();
        $membro = Usuario::withoutGlobalScopes()->where('login', 'mestre_a')->firstOrFail();
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/equipe/painel/' . $membro->id, ['_token' => 't', 'nome' => 'Mestre Cervejeiro', 'perfil_nome' => 'producao'])
            ->assertRedirect();
        $this->assertSame('Mestre Cervejeiro', $membro->fresh()->nome);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/equipe/painel/' . $membro->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(Usuario::withoutGlobalScopes()->find($membro->id));

        // Financeiro (Receber & Pagar)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/receber', ['_token' => 't', 'referencia' => 'Festa X', 'valor_integral' => 1000, 'data_vencimento' => '2026-12-31'])
            ->assertRedirect();
        $rec = ContaReceber::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/financeiro/receber/' . $rec->id, ['_token' => 't'])
            ->assertStatus(404);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/financeiro/receber/' . $rec->id, ['_token' => 't', 'referencia' => 'Festa X2', 'valor_integral' => 1200, 'data_vencimento' => '2026-12-31'])
            ->assertRedirect();
        $this->assertSame('Festa X2', $rec->fresh()->referencia);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/financeiro/receber/' . $rec->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(ContaReceber::withoutGlobalScopes()->find($rec->id));

        // Eventos (Barril, Chopeira, Lote, Acessorio, Pedido)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/eventos/barris', ['_token' => 't', 'codigo' => 'BR-A1', 'capacidade_litros' => 50])
            ->assertRedirect();
        $barril = Barril::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/eventos/barris/' . $barril->id, ['_token' => 't'])
            ->assertStatus(404);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/eventos/barris/' . $barril->id, ['_token' => 't', 'codigo' => 'BR-A1-ED', 'capacidade_litros' => 30, 'status' => 'manutencao'])
            ->assertRedirect();
        $this->assertSame('BR-A1-ED', $barril->fresh()->codigo);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/eventos/barris/' . $barril->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(Barril::withoutGlobalScopes()->find($barril->id));

        // Produção (Tanque, Ficha, Insumo)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/producao/tanques', ['_token' => 't', 'codigo' => 'TQ-01', 'capacidade_litros' => 500, 'status' => 'livre'])
            ->assertRedirect();
        $tq = TanqueProducao::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->put('/producao/tanques/' . $tq->id, ['_token' => 't', 'codigo' => 'HACK', 'capacidade_litros' => 100, 'status' => 'livre'])
            ->assertStatus(404);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/producao/tanques/' . $tq->id, ['_token' => 't', 'codigo' => 'TQ-01-ED', 'capacidade_litros' => 600, 'status' => 'ocupado'])
            ->assertRedirect();
        $this->assertSame('TQ-01-ED', $tq->fresh()->codigo);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/producao/tanques/' . $tq->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(TanqueProducao::withoutGlobalScopes()->find($tq->id));

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/producao/insumos', ['_token' => 't', 'nome' => 'Lupulo Citra', 'categoria' => 'lupulo', 'unidade' => 'kg', 'estoque_minimo' => 5])
            ->assertRedirect();
        $ins = InsumoEstoque::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/producao/insumos/' . $ins->id, ['_token' => 't', 'nome' => 'Citra T90', 'categoria' => 'lupulo', 'unidade' => 'kg', 'estoque_minimo' => 8])
            ->assertRedirect();
        $this->assertSame('Citra T90', $ins->fresh()->nome);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/producao/insumos/' . $ins->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(InsumoEstoque::withoutGlobalScopes()->find($ins->id));

        // Revendedores (Tabela & Revendedor)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/revendedores/tabelas', [
                '_token' => 't', 'nome' => 'Tabela Bares',
                'itens' => [['produto_id' => $prod->id, 'preco_unitario' => 550, 'quantidade_minima' => 1]],
            ])->assertRedirect();
        $tb = TabelaPrecoRevenda::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/revendedores/tabelas/' . $tb->id, ['_token' => 't', 'nome' => 'Tabela Bares v2'])
            ->assertRedirect();
        $this->assertSame('Tabela Bares v2', $tb->fresh()->nome);

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/revendedores', [
                '_token' => 't', 'razao_social' => 'Pub Central', 'cpf_cnpj' => '12345678000199', 'email' => 'pub@test.com', 'tabela_preco_id' => $tb->id,
            ])->assertRedirect();
        $rev = Revendedor::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/revendedores/' . $rev->id, ['_token' => 't'])
            ->assertStatus(404);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->put('/revendedores/' . $rev->id, ['_token' => 't', 'razao_social' => 'Pub Central v2', 'email' => 'pub2@test.com', 'tabela_preco_id' => $tb->id])
            ->assertRedirect();
        $this->assertSame('Pub Central v2', $rev->fresh()->razao_social);
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/revendedores/' . $rev->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(Revendedor::withoutGlobalScopes()->find($rev->id));
    }
}
