<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\PedidoEvento;
use App\Models\Plano;
use App\Models\SiteSolicitacao;
use App\Models\Usuario;
use App\Services\PasswordService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadsEntregasPerfilTest extends TestCase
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
            'nome' => 'Gestor ' . $nome,
            'login' => 'gestor_' . $empresa->id . '_' . uniqid(),
            'senha' => PasswordService::hash('Senha@1234'),
            'adm' => true,
            'ativo' => true,
        ]);

        return ['empresa' => $empresa, 'usuario' => $usuario];
    }

    public function test_lead_conversion_to_event_order_and_tenant_isolation(): void
    {
        $a = $this->criarTenant('Cervejaria Lead A');
        $b = $this->criarTenant('Cervejaria Lead B');

        $solA = app(TenantContext::class)->runAs($a['empresa']->id, function () {
            return SiteSolicitacao::create([
                'tipo' => 'orcamento',
                'nome' => 'Juliana Eventos',
                'email' => 'juliana@eventos.test',
                'telefone' => '31988881111',
                'data_evento' => '2026-12-30',
                'publico_estimado' => 80,
                'mensagem' => 'Casamento com 2 estilos de chope.',
            ]);
        });

        $sessA = ['id' => $a['usuario']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => $a['usuario']->nome];
        $sessB = ['id' => $b['usuario']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => $b['usuario']->nome];

        $this->withSession(['user_logged' => $sessA])
            ->get('/site/solicitacoes')
            ->assertStatus(200)
            ->assertSee('Juliana Eventos');

        // Tenant B não enxerga nem converte o lead do Tenant A
        $this->withSession(['user_logged' => $sessB])
            ->get('/site/solicitacoes')
            ->assertStatus(200)
            ->assertDontSee('Juliana Eventos');

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/site/solicitacoes/' . $solA->id . '/converter', ['_token' => 't', 'valor_total' => 3000])
            ->assertStatus(404);

        // Tenant A converte o lead em PedidoEvento
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/site/solicitacoes/' . $solA->id . '/converter', ['_token' => 't', 'valor_total' => 3200])
            ->assertRedirect();

        $solA->refresh();
        $this->assertSame('convertido', $solA->status);
        $this->assertNotNull($solA->pedido_evento_id);

        $this->assertDatabaseHas('pedidos_evento', [
            'id' => $solA->pedido_evento_id,
            'empresa_id' => $a['empresa']->id,
            'site_solicitacao_id' => $solA->id,
            'cliente_nome' => 'Juliana Eventos',
            'litros_solicitados' => 120,
            'valor_total' => 3200,
        ]);
    }

    public function test_delivery_route_view_lists_only_tenant_orders(): void
    {
        $a = $this->criarTenant('Entrega A');
        $b = $this->criarTenant('Entrega B');

        app(TenantContext::class)->runAs($a['empresa']->id, function () {
            PedidoEvento::create([
                'cliente_nome' => 'Evento Rota A',
                'codigo_publico' => 'EV-ROTA-A',
                'token_aprovacao' => 'tok-a',
                'status' => 'aprovado',
                'data_evento' => '2026-12-30',
                'litros_solicitados' => 100,
                'valor_total' => 1800,
            ]);
        });

        app(TenantContext::class)->runAs($b['empresa']->id, function () {
            PedidoEvento::create([
                'cliente_nome' => 'Evento Rota B',
                'codigo_publico' => 'EV-ROTA-B',
                'token_aprovacao' => 'tok-b',
                'status' => 'aprovado',
                'data_evento' => '2026-12-30',
                'litros_solicitados' => 100,
                'valor_total' => 1800,
            ]);
        });

        $sessA = ['id' => $a['usuario']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => $a['usuario']->nome];
        $this->withSession(['user_logged' => $sessA])
            ->get('/eventos/entregas')
            ->assertStatus(200)
            ->assertSee('EV-ROTA-A')
            ->assertDontSee('EV-ROTA-B');
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $a = $this->criarTenant('Perfil A');
        $sessA = ['id' => $a['usuario']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => $a['usuario']->nome];

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/perfil', [
                '_token' => 't',
                'nome' => 'Gestor Atualizado',
                'senha_atual' => 'SenhaErrada',
                'nova_senha' => 'NovaSenha@123',
                'nova_senha_confirmation' => 'NovaSenha@123',
            ])->assertSessionHasErrors('senha_atual');

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/perfil', [
                '_token' => 't',
                'nome' => 'Gestor Atualizado',
                'senha_atual' => 'Senha@1234',
                'nova_senha' => 'NovaSenha@123',
                'nova_senha_confirmation' => 'NovaSenha@123',
            ])->assertRedirect();

        $usuario = Usuario::withoutGlobalScopes()->find($a['usuario']->id);
        $this->assertSame('Gestor Atualizado', $usuario->nome);
        $this->assertTrue(PasswordService::verify('NovaSenha@123', $usuario->senha));
    }
}
