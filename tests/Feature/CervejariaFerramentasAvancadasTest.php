<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\InsumoEstoque;
use App\Models\PedidoEvento;
use App\Models\Plano;
use App\Models\Usuario;
use App\Services\PasswordService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CervejariaFerramentasAvancadasTest extends TestCase
{
    use RefreshDatabase;

    private function criarTenant(string $nome): array
    {
        $plano = Plano::firstOrCreate(
            ['nome' => 'Completo'],
            ['valor' => 199.90, 'intervalo_dias' => 30, 'visivel' => 1, 'config' => ['recursos' => ['barris', 'producao', 'financeiro', 'revendedores']]]
        );

        $empresa = Empresa::create([
            'nome' => $nome,
            'razao_social' => $nome . ' Ltda',
            'nome_fantasia' => $nome,
            'cpf_cnpj' => (string) random_int(10000000000000, 99999999999999),
            'email' => strtolower(str_replace(' ', '', $nome)) . '@teste.local',
            'telefone' => '31999999999',
            'cidade_id' => 1,
            'rua' => 'Rua A',
            'numero' => '1',
            'bairro' => 'Centro',
            'status' => 1,
            'plano_id' => $plano->id,
            'permissao' => '[]',
            'hash' => 'hash-' . uniqid(),
        ]);

        $usuario = Usuario::withoutGlobalScopes()->create([
            'empresa_id' => $empresa->id,
            'nome' => 'Dono ' . $nome,
            'login' => 'dono_' . $empresa->id . '_' . uniqid(),
            'senha' => PasswordService::hash('Senha@1234'),
            'adm' => true,
            'ativo' => true,
        ]);

        return ['empresa' => $empresa, 'usuario' => $usuario];
    }

    public function test_insumos_stock_weighted_cost_minimum_alert_and_isolation(): void
    {
        $a = $this->criarTenant('Cervejaria Insumo A');
        $b = $this->criarTenant('Cervejaria Insumo B');
        $sessA = ['id' => $a['usuario']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => $a['usuario']->nome];
        $sessB = ['id' => $b['usuario']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => $b['usuario']->nome];

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/producao/insumos', [
                '_token' => 't',
                'nome' => 'Malte Munich Especial',
                'categoria' => 'malte',
                'unidade' => 'kg',
                'estoque_minimo' => 25,
                'custo_medio' => 8,
            ])->assertRedirect();

        $insumo = InsumoEstoque::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/producao/insumos/' . $insumo->id . '/movimentar', [
                '_token' => 't',
                'tipo' => 'entrada',
                'quantidade' => 20,
                'custo_unitario' => 10,
                'lote_fornecedor' => 'LOTE-MALTE-01',
            ])->assertRedirect();

        $insumo->refresh();
        $this->assertSame(20.0, $insumo->saldo_atual);
        $this->assertTrue($insumo->abaixoDoMinimo());

        // Tenant B não vê nem movimenta insumo do Tenant A
        $this->withSession(['user_logged' => $sessB])
            ->get('/producao/insumos')
            ->assertStatus(200)
            ->assertDontSee('Malte Munich Especial');

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/producao/insumos/' . $insumo->id . '/movimentar', [
                '_token' => 't',
                'tipo' => 'baixa_op',
                'quantidade' => 5,
            ])->assertStatus(404);
    }

    public function test_clientes_crm_and_unified_agenda(): void
    {
        $a = $this->criarTenant('Cervejaria CRM A');
        $sessA = ['id' => $a['usuario']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => $a['usuario']->nome];

        app(TenantContext::class)->runAs($a['empresa']->id, function () {
            $cli = Cliente::create(['razao_social' => 'Bar Antigo', 'cidade_id' => 1]);
            PedidoEvento::create([
                'cliente_id' => $cli->id,
                'cliente_nome' => 'Bar Antigo',
                'cliente_telefone' => '31999998888',
                'codigo_publico' => 'EV-CRM-1',
                'token_aprovacao' => 'tok-crm-1',
                'status' => 'aprovado',
                'data_evento' => now()->subDays(90)->toDateString(),
                'litros_solicitados' => 150,
                'valor_total' => 2400,
            ]);
        });

        $this->withSession(['user_logged' => $sessA])
            ->get('/clientes/crm?inativos_60d=1')
            ->assertStatus(200)
            ->assertSee('Bar Antigo');

        $this->withSession(['user_logged' => $sessA])
            ->get('/eventos/agenda')
            ->assertStatus(200)
            ->assertSee('EV-CRM-1');
    }
}
