<?php

namespace Tests\Feature;

use App\Models\Barril;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Lote;
use App\Services\CervejariaOnboardingService;
use App\Services\IndicadoresService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceiroDiferenciaisTest extends TestCase
{
    use RefreshDatabase;

    public function test_financeiro_creates_and_settles_accounts_isolated_by_tenant(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Brew Fin A', 'cpf_cnpj' => '55555555000155',
            'email' => 'fa@t.com', 'cidade_id' => 1, 'dono_nome' => 'A', 'dono_login' => 'fin_a', 'dono_senha' => 'Senh@1234', 'plano_slug' => 'completo',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Brew Fin B', 'cpf_cnpj' => '66666666000166',
            'email' => 'fb@t.com', 'cidade_id' => 1, 'dono_nome' => 'B', 'dono_login' => 'fin_b', 'dono_senha' => 'Senh@1234',
        ]);

        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/receber', ['_token' => 't', 'referencia' => 'Evento A', 'valor_integral' => 1500, 'data_vencimento' => '2026-12-31'])
            ->assertRedirect();

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/pagar', ['_token' => 't', 'referencia' => 'Malte A', 'valor_integral' => 400, 'data_vencimento' => '2026-12-31'])
            ->assertRedirect();

        $recA = ContaReceber::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->firstOrFail();
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/receber/' . $recA->id . '/baixar', ['_token' => 't'])
            ->assertRedirect();

        $this->assertSame(1, (int) $recA->fresh()->status);
        $this->assertSame(0, ContaReceber::withoutGlobalScopes()->where('empresa_id', $b['empresa']->id)->count());
    }

    public function test_indicadores_detects_expiring_batches_and_idle_kegs(): void
    {
        $emp = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Brew Alert', 'cpf_cnpj' => '77777777000177',
            'email' => 'al@t.com', 'cidade_id' => 1, 'dono_nome' => 'Al', 'dono_login' => 'al_u', 'dono_senha' => 'Senh@1234',
        ])['empresa'];

        app(TenantContext::class)->runAs($emp->id, function () {
            Lote::create([
                'codigo_lote' => 'LT-VENC', 'estilo' => 'Pilsen', 'volume_inicial_litros' => 100,
                'volume_disponivel_litros' => 100, 'data_envase' => now()->subDays(20),
                'data_validade' => now()->addDays(3), 'status' => 'ativo',
            ]);
            Barril::create([
                'codigo' => 'BR-PARADO', 'capacidade_litros' => 50,
                'status' => 'no_cliente', 'enviado_em' => now()->subDays(8),
            ]);

            $res = app(IndicadoresService::class)->resumoTenant();
            $this->assertSame(1, $res['lotes_vencendo']);
            $this->assertSame(1, $res['barris_parados']);
        });
    }
}
