<?php

namespace Tests\Feature;

use App\Models\Barril;
use App\Models\FichaTecnicaCerveja;
use App\Models\PedidoEvento;
use App\Services\EventoChopeService;
use App\Services\ProducaoCervejeiraService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProducaoCervejeiraTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_flow_losses_cost_per_liter_and_full_traceability(): void
    {
        $prodService = app(ProducaoCervejeiraService::class);
        $eventoService = app(EventoChopeService::class);

        app(TenantContext::class)->runAs(1, function () use ($prodService, $eventoService) {
            $ficha = FichaTecnicaCerveja::create([
                'nome' => 'American IPA Casa',
                'estilo' => 'IPA',
                'volume_padrao_litros' => 200,
                'og_alvo' => 1.060,
                'fg_alvo' => 1.012,
                'ibu' => 55,
                'validade_dias' => 60,
            ]);

            $op = $prodService->criarOrdem($ficha, 200, [
                [
                    'nome_insumo' => 'Malte Pale Ale',
                    'lote_fornecedor' => 'MALT-2026-99',
                    'quantidade_utilizada' => 45,
                    'unidade' => 'kg',
                    'custo_total' => 450.00,
                ],
                [
                    'nome_insumo' => 'Lúpulo Citra',
                    'lote_fornecedor' => 'LUP-2026-10',
                    'quantidade_utilizada' => 1.5,
                    'unidade' => 'kg',
                    'custo_total' => 350.00,
                ],
            ], 200.00);

            $prodService->registrarEtapa($op, 'brassagem', 67.0, 1.058, 10.0);
            $prodService->registrarEtapa($op->fresh(), 'fermentacao', 19.0, 1.014, 5.0);
            $prodService->registrarEtapa($op->fresh(), 'maturacao', 1.0, 1.012, 5.0);
            $prodService->registrarEtapa($op->fresh(), 'envase', 0.5, 1.012, 0.0);

            $lote = $prodService->concluirEnvase($op->fresh(), 'LT-IPA-01', 0.0);

            $opAtualizada = $op->fresh();
            $this->assertSame('concluida', $opAtualizada->estagio);
            $this->assertSame(180.0, $opAtualizada->volume_envasado_litros);
            $this->assertSame(20.0, $opAtualizada->perdas_litros);
            $this->assertSame(1000.0, $opAtualizada->custo_total);
            $this->assertEqualsWithDelta(5.5556, $opAtualizada->custo_por_litro, 0.001);

            $barril = Barril::create(['codigo' => 'BR-IPA-1', 'capacidade_litros' => 50, 'status' => 'vazio']);
            $eventoService->encherBarril($barril, $lote);

            $pedido = PedidoEvento::create([
                'cliente_nome' => 'Festival Cervejeiro',
                'codigo_publico' => 'EV-FEST',
                'token_aprovacao' => 'tok-fest',
                'status' => 'aprovado',
                'data_evento' => now()->addDays(2),
                'litros_solicitados' => 50,
            ]);
            $eventoService->registrarSaida($pedido, 'barril', $barril->id);

            $rastreio = $prodService->rastrearPorLoteFornecedor('MALT-2026-99');
            $this->assertSame('MALT-2026-99', $rastreio['lote_fornecedor']);
            $this->assertContains('BR-IPA-1', $rastreio['barris']);
            $this->assertSame('Festival Cervejeiro', $rastreio['clientes_eventos'][0]['cliente']);
        });
    }
}
