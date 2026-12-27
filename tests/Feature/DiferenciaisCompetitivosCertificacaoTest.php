<?php

namespace Tests\Feature;

use App\Models\FichaTecnicaCerveja;
use App\Models\Lote;
use App\Models\OrdemProducao;
use App\Models\TaplistTorneira;
use App\Services\CervejariaOnboardingService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiferenciaisCompetitivosCertificacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_taplist_precificacao_alertas_rastreio_e_isolamento_funcionam_sem_erros(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria Edge A', 'cpf_cnpj' => '96111111000196',
            'email' => 'edge_a@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'EdgeA', 'dono_login' => 'edge_a', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria Edge B', 'cpf_cnpj' => '96222222000196',
            'email' => 'edge_b@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'EdgeB', 'dono_login' => 'edge_b', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);

        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $sessB = ['id' => $b['usuarioDono']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1];

        // 1. Taplist CRUD + Público + Isolamento
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/taplist', [
                '_token' => 't',
                'numero_torneira' => 1,
                'nome_cerveja' => 'Cedros Session IPA',
                'estilo' => 'Session IPA',
                'abv' => 4.8,
                'ibu' => 38,
                'preco_copo' => 18.00,
                'status' => 'disponivel',
            ])->assertRedirect();

        $tapA = TaplistTorneira::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/taplist/' . $tapA->id, ['_token' => 't'])
            ->assertStatus(404);

        $this->withSession(['user_logged' => $sessA])
            ->get('/taplist')
            ->assertStatus(200)
            ->assertSee('Cedros Session IPA');

        $this->get('/s/' . $a['siteConfig']->slug . '/taplist')
            ->assertStatus(200)
            ->assertSee('Cedros Session IPA');

        // 2. Precificação baseada em OP real
        app(TenantContext::class)->runAs($a['empresa']->id, function () {
            $ficha = FichaTecnicaCerveja::create([
                'nome' => 'Pilsen Real', 'estilo' => 'Pilsen', 'volume_padrao_litros' => 200,
            ]);
            OrdemProducao::create([
                'ficha_tecnica_id' => $ficha->id,
                'codigo_op' => 'OP-PREC-1',
                'estagio' => 'concluida',
                'volume_planejado_litros' => 200,
                'volume_envasado_litros' => 180,
                'custo_insumos' => 720,
                'custo_operacional' => 180,
                'custo_total' => 900,
                'custo_por_litro' => 5.0,
            ]);
        });

        $this->withSession(['user_logged' => $sessA])
            ->get('/producao/precificacao?imposto_pct=10&margem_pct=40')
            ->assertStatus(200)
            ->assertSee('OP-PREC-1')
            ->assertSee('10,00'); // custo 5 / (1 - 0.5) = 10,00/L

        // 3. Central de Alertas
        $this->withSession(['user_logged' => $sessA])
            ->get('/gestao/alertas')
            ->assertStatus(200)
            ->assertSee('Radar Operacional');

        // 4. Rastreio Público do Lote (sem vazar custos)
        $loteA = app(TenantContext::class)->runAs($a['empresa']->id, function () {
            return Lote::create([
                'codigo_lote' => 'LT-PUB-99',
                'estilo' => 'Pilsen',
                'volume_inicial_litros' => 180,
                'volume_disponivel_litros' => 180,
                'data_envase' => '2026-12-20',
                'data_validade' => '2027-02-20',
                'status' => 'ativo',
            ]);
        });

        $this->get('/rastreio/LT-PUB-99')
            ->assertStatus(200)
            ->assertSee('Cervejaria Edge A')
            ->assertSee('LT-PUB-99')
            ->assertDontSee('OP-PREC-1');
    }
}
