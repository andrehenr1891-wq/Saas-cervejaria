<?php

namespace Tests\Feature;

use App\Models\SaasPedidoAdesao;
use Database\Seeders\PlanosPadraoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnterpriseIotDisclaimerTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_and_checkout_exibem_aviso_de_equipamentos_nao_inclusos(): void
    {
        $this->seed(PlanosPadraoSeeder::class);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('IMPORTANTE — EQUIPAMENTOS FÍSICOS NÃO INCLUSOS')
            ->assertSee('Chopeira Inteligente ESP32 (PIX/Cartão)')
            ->assertSee('Wi-Fi Plug &amp; Play', false)
            ->assertSee('API Mobile');

        $this->get('/contratar/enterprise-iot')
            ->assertStatus(200)
            ->assertSee('IMPORTANTE — EQUIPAMENTOS FÍSICOS NÃO INCLUSOS')
            ->assertSee('ciencia_equipamentos_nao_inclusos')
            ->assertSee('não inclui o fornecimento dos equipamentos físicos');
    }

    public function test_checkout_enterprise_iot_bloqueia_sem_confirmacao_e_registra_ciencia_no_backend(): void
    {
        $this->seed(PlanosPadraoSeeder::class);

        $payload = [
            '_token' => 't',
            'razao_social' => 'Cervejaria IoT Teste LTDA',
            'nome_fantasia' => 'IoT Teste',
            'cpf_cnpj' => '77111222000188',
            'email' => 'iot_teste@lughbier.test',
            'whatsapp' => '31999997777',
            'ciclo_meses' => 1,
        ];

        // Sem marcar ciência -> bloqueado pelo backend
        $this->withSession(['_token' => 't'])
            ->post('/contratar/enterprise-iot', $payload)
            ->assertSessionHasErrors('ciencia_equipamentos_nao_inclusos');

        $this->assertDatabaseCount('saas_pedidos_adesao', 0);

        // Com ciência marcada -> cria pedido e registra trilha de auditoria
        $this->withSession(['_token' => 't'])
            ->post('/contratar/enterprise-iot', array_merge($payload, [
                'ciencia_equipamentos_nao_inclusos' => '1',
            ]))
            ->assertRedirect();

        $pedido = SaasPedidoAdesao::firstOrFail();
        $meta = json_decode((string) $pedido->observacao_admin, true);
        $this->assertIsArray($meta);
        $this->assertTrue($meta['ciencia_equipamentos_nao_inclusos']);
        $this->assertSame(config('enterprise_iot.versao_ciencia'), $meta['versao_ciencia']);

        $this->assertDatabaseHas('audit_logs', [
            'acao' => 'enterprise_iot_ciencia_equipamentos',
            'entidade' => 'saas_pedidos_adesao',
            'entidade_id' => $pedido->id,
        ]);
    }

    public function test_demais_planos_nao_exigem_ciencia_de_equipamentos_iot(): void
    {
        $this->seed(PlanosPadraoSeeder::class);

        $this->get('/contratar/eventos')
            ->assertStatus(200)
            ->assertDontSee('ciencia_equipamentos_nao_inclusos');

        $this->withSession(['_token' => 't'])
            ->post('/contratar/eventos', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Eventos LTDA',
                'cpf_cnpj' => '88111222000199',
                'email' => 'eventos@lughbier.test',
                'whatsapp' => '31988887777',
                'ciclo_meses' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('saas_pedidos_adesao', 1);
    }
}
