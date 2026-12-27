<?php

namespace Tests\Feature;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\Lote;
use App\Models\PedidoEvento;
use App\Services\EventoChopeService;
use App\Support\TenantContext;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoChopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_barrel_cycle_and_event_result(): void
    {
        $service = app(EventoChopeService::class);
        $context = app(TenantContext::class);

        $context->runAs(1, function () use ($service) {
            $lote = Lote::create([
                'codigo_lote' => 'L-001',
                'estilo' => 'Pilsen',
                'volume_inicial_litros' => 200,
                'volume_disponivel_litros' => 200,
                'data_envase' => now()->subDays(2),
                'data_validade' => now()->addDays(20),
                'status' => 'ativo',
            ]);

            $barril = Barril::create(['codigo' => 'BR-01', 'capacidade_litros' => 50, 'status' => 'vazio']);
            $chopeira = Chopeira::create(['codigo' => 'CH-01', 'modelo' => 'Elétrica 2T', 'torneiras' => 2, 'status' => 'disponivel']);

            $service->encherBarril($barril, $lote);
            $this->assertSame('cheio', $barril->fresh()->status);

            $pedido = PedidoEvento::create([
                'cliente_nome' => 'Casamento Silva',
                'codigo_publico' => 'EV-1001',
                'token_aprovacao' => 'tok-1001',
                'status' => 'aprovado',
                'data_evento' => now()->addDays(3),
                'litros_solicitados' => 50,
                'valor_total' => 1200,
                'custo_estimado' => 450,
            ]);

            $service->reservarAtivo($pedido, 'barril', $barril->id, now()->addDays(3)->toDateString(), now()->addDays(4)->toDateString());
            $service->reservarAtivo($pedido, 'chopeira', $chopeira->id, now()->addDays(3)->toDateString(), now()->addDays(4)->toDateString());
            $this->assertSame('reservado', $barril->fresh()->status);

            $service->registrarSaida($pedido, 'barril', $barril->id);
            $service->registrarSaida($pedido, 'chopeira', $chopeira->id);
            $this->assertSame('no_cliente', $barril->fresh()->status);

            $fora = $service->ativosFora();
            $this->assertCount(2, $fora);
            $this->assertSame('Casamento Silva', $fora[0]['cliente']);

            $service->registrarRetorno('barril', $barril->id, 10.0);
            $service->registrarRetorno('chopeira', $chopeira->id, 0);
            $this->assertSame('a_higienizar', $barril->fresh()->status);

            $service->higienizarBarril($barril->fresh());
            $this->assertSame('vazio', $barril->fresh()->status);

            $res = $service->resultadoEvento($pedido->fresh());
            $this->assertSame(50.0, $res['litros_enviados']);
            $this->assertSame(10.0, $res['litros_devolvidos']);
            $this->assertSame(40.0, $res['litros_consumidos']);
            $this->assertSame(750.0, $res['resultado_financeiro']);
        });
    }

    public function test_prevents_double_booking_on_overlapping_dates(): void
    {
        $service = app(EventoChopeService::class);
        $context = app(TenantContext::class);

        $context->runAs(1, function () use ($service) {
            $chopeira = Chopeira::create(['codigo' => 'CH-02', 'modelo' => 'Gelo', 'torneiras' => 1, 'status' => 'disponivel']);
            $p1 = PedidoEvento::create([
                'cliente_nome' => 'Evento 1', 'codigo_publico' => 'EV-1', 'token_aprovacao' => 't1',
                'status' => 'aprovado', 'data_evento' => '2026-12-30', 'litros_solicitados' => 30,
            ]);
            $p2 = PedidoEvento::create([
                'cliente_nome' => 'Evento 2', 'codigo_publico' => 'EV-2', 'token_aprovacao' => 't2',
                'status' => 'aprovado', 'data_evento' => '2026-12-30', 'litros_solicitados' => 30,
            ]);

            $service->reservarAtivo($p1, 'chopeira', $chopeira->id, '2026-12-30', '2026-12-31');

            $this->expectException(DomainException::class);
            $service->reservarAtivo($p2, 'chopeira', $chopeira->id, '2026-12-30', '2026-12-31');
        });
    }

    public function test_expired_batch_cannot_be_filled_or_dispatched(): void
    {
        $service = app(EventoChopeService::class);
        $context = app(TenantContext::class);

        $context->runAs(1, function () use ($service) {
            $loteVencido = Lote::create([
                'codigo_lote' => 'L-EXP',
                'estilo' => 'IPA',
                'volume_inicial_litros' => 100,
                'volume_disponivel_litros' => 100,
                'data_envase' => now()->subDays(40),
                'data_validade' => now()->subDay(),
                'status' => 'ativo',
            ]);
            $barril = Barril::create(['codigo' => 'BR-EXP', 'capacidade_litros' => 30, 'status' => 'vazio']);

            $this->expectException(DomainException::class);
            $service->encherBarril($barril, $loteVencido);
        });
    }

    public function test_public_proposal_approval_link_works(): void
    {
        $pedido = app(TenantContext::class)->runAs(1, function () {
            return PedidoEvento::create([
                'cliente_nome' => 'Festa Ano Novo',
                'codigo_publico' => 'EV-PUB1',
                'token_aprovacao' => 'token-publico-xyz',
                'status' => 'orcado',
                'data_evento' => now()->addDays(5),
                'litros_solicitados' => 100,
                'valor_total' => 2500,
            ]);
        });

        $this->withSession(['_token' => 'test-csrf'])
            ->post('/proposta/token-publico-xyz/aprovar', ['_token' => 'test-csrf'])
            ->assertRedirect();
        $this->assertSame('aprovado', $pedido->withoutGlobalScopes()->find($pedido->id)->status);
    }
}
