<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\ComissaoEvento;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\ManutencaoChopeira;
use App\Models\PedidoEvento;
use App\Services\CervejariaOnboardingService;
use App\Services\DreService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EvolucaoCompletaTest extends TestCase
{
    use RefreshDatabase;

    public function test_dre_calculation_reconciliation_and_exports(): void
    {
        $a = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Brew DRE', 'cpf_cnpj' => '12345678000199',
            'email' => 'dre@t.com', 'cidade_id' => 1, 'dono_nome' => 'DRE', 'dono_login' => 'dre_u', 'dono_senha' => 'Senh@1234', 'plano_slug' => 'completo',
        ]);
        $sess = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];

        $csv = UploadedFile::fake()->createWithContent('extrato.csv', "data;descricao;valor\n2026-12-20;Chope Evento;2000.00\n2026-12-21;Malte;-500.00\n");

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/financeiro/conciliar', ['_token' => 't', 'extrato' => $csv])
            ->assertRedirect();

        app(TenantContext::class)->runAs($a['empresa']->id, function () {
            $dre = app(DreService::class)->calcularDre('30d');
            $this->assertSame(2000.0, $dre['outras_receitas']);
            $this->assertSame(500.0, $dre['despesas']);
            $this->assertSame(1500.0, $dre['resultado_liquido']);
        });

        $this->withSession(['user_logged' => $sess])->get('/financeiro/exportar/csv')->assertStatus(200);
        $this->withSession(['user_logged' => $sess])->get('/financeiro/exportar/pdf')->assertStatus(200);
    }

    public function test_super_admin_impersonation_is_audited_and_reversible(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Matriz', 'cpf_cnpj' => '11111111000100',
            'email' => 'm@t.com', 'cidade_id' => 1, 'dono_nome' => 'Admin', 'dono_login' => 'sup_1', 'dono_senha' => 'Senh@1234',
        ]);
        $alvo = $onboarding->registrar([
            'razao_social' => 'Alvo', 'cpf_cnpj' => '22222222000100',
            'email' => 'al@t.com', 'cidade_id' => 1, 'dono_nome' => 'Alvo', 'dono_login' => 'alv_1', 'dono_senha' => 'Senh@1234',
        ]);

        $sess = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/impersonar/' . $alvo['empresa']->id, ['_token' => 't'])
            ->assertRedirect('/gestao/indicadores')
            ->assertSessionHas('user_logged.empresa', $alvo['empresa']->id);

        $this->assertDatabaseHas('audit_logs', ['acao' => 'super_impersonou_tenant', 'empresa_id' => $alvo['empresa']->id]);

        $this->post('/admin/sair-impersonacao', ['_token' => 't'])
            ->assertRedirect('/admin')
            ->assertSessionHas('user_logged.empresa', $admin['empresa']->id);
    }

    public function test_chopeira_maintenance_event_commission_and_rest_api_isolation(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Brew API A', 'cpf_cnpj' => '33333333000100',
            'email' => 'aa@t.com', 'cidade_id' => 1, 'dono_nome' => 'A', 'dono_login' => 'api_a', 'dono_senha' => 'Senh@1234', 'plano_slug' => 'completo',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Brew API B', 'cpf_cnpj' => '44444444000100',
            'email' => 'bb@t.com', 'cidade_id' => 1, 'dono_nome' => 'B', 'dono_login' => 'api_b', 'dono_senha' => 'Senh@1234',
        ]);

        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];

        [$chopeira, $pedido] = app(TenantContext::class)->runAs($a['empresa']->id, function () use ($a) {
            $ch = Chopeira::create(['codigo' => 'CH-M1', 'modelo' => 'Elétrica', 'torneiras' => 2, 'status' => 'disponivel']);
            $ped = PedidoEvento::create([
                'cliente_nome' => 'Cliente Comissão', 'codigo_publico' => 'EV-COM', 'token_aprovacao' => 'tok-c',
                'status' => 'aprovado', 'data_evento' => now(), 'litros_solicitados' => 50, 'valor_total' => 1000,
            ]);
            Barril::create(['codigo' => 'BR-API-A', 'capacidade_litros' => 50, 'status' => 'no_cliente', 'pedido_atual_id' => $ped->id, 'enviado_em' => now()]);
            ApiToken::create(['usuario_id' => $a['usuarioDono']->id, 'nome' => 'App Entregador', 'token_hash' => hash('sha256', 'token-seguro-a')]);
            return [$ch, $ped];
        });

        app(TenantContext::class)->runAs($b['empresa']->id, function () {
            Barril::create(['codigo' => 'BR-API-B', 'capacidade_litros' => 50, 'status' => 'no_cliente', 'enviado_em' => now()]);
        });

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/eventos/chopeiras/' . $chopeira->id . '/manutencao', [
                '_token' => 't', 'tipo' => 'preventiva', 'descricao' => 'Limpeza serpentina', 'custo' => 120, 'realizada_em' => '2026-12-26',
            ])->assertRedirect();
        $this->assertSame(1, ManutencaoChopeira::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->count());

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/eventos/pedidos/' . $pedido->id . '/comissoes', [
                '_token' => 't', 'responsavel_nome' => 'Carlos Vendas', 'papel' => 'vendedor', 'percentual' => 10,
            ])->assertRedirect();
        $this->assertDatabaseHas('comissoes_evento', ['empresa_id' => $a['empresa']->id, 'valor' => 100.0]);

        $this->getJson('/api/v1/ativos-fora')->assertStatus(401);
        $this->getJson('/api/v1/ativos-fora', ['X-Api-Token' => 'token-seguro-a'])
            ->assertStatus(200)
            ->assertJsonCount(1, 'ativos')
            ->assertJsonPath('ativos.0.codigo', 'BR-API-A');
    }
}
