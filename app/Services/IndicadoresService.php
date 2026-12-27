<?php

namespace App\Services;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Lote;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\PedidoRevenda;

class IndicadoresService
{
    public function resumoTenant(string $periodo = '30d'): array
    {
        $desde = match ($periodo) {
            '7d' => now()->subDays(7),
            '12m' => now()->subMonths(12),
            default => now()->subDays(30),
        };

        $receitaEventos = (float) PedidoEvento::whereIn('status', ['aprovado', 'reservado', 'entregue', 'retornado', 'finalizado'])
            ->where('created_at', '>=', $desde)
            ->sum('valor_total');
        $custoEventos = (float) PedidoEvento::whereIn('status', ['aprovado', 'reservado', 'entregue', 'retornado', 'finalizado'])
            ->where('created_at', '>=', $desde)
            ->sum('custo_estimado');
        $receitaRevenda = (float) PedidoRevenda::whereIn('status', ['aprovado', 'faturado', 'entregue'])
            ->where('created_at', '>=', $desde)
            ->sum('valor_total');

        $contasReceberAbertas = (float) ContaReceber::where('status', 0)->sum('valor_integral');
        $contasPagarAbertas = (float) ContaPagar::where('status', 0)->sum('valor_integral');

        $litrosProduzidos = (float) OrdemProducao::where('estagio', 'concluida')->sum('volume_envasado_litros');
        $perdasProducao = (float) OrdemProducao::where('estagio', 'concluida')->sum('perdas_litros');

        $barrisTotal = Barril::count();
        $barrisFora = Barril::where('status', 'no_cliente')->count();
        $chopeirasTotal = Chopeira::count();
        $chopeirasFora = Chopeira::where('status', 'no_cliente')->count();

        $barrisPorStatus = [
            'vazio' => Barril::where('status', 'vazio')->count(),
            'cheio' => Barril::where('status', 'cheio')->count(),
            'reservado' => Barril::where('status', 'reservado')->count(),
            'no_cliente' => $barrisFora,
            'a_higienizar' => Barril::where('status', 'a_higienizar')->count(),
        ];

        $lotesVencendo = Lote::where('status', 'ativo')
            ->whereDate('data_validade', '<=', now()->addDays(7)->toDateString())
            ->count();

        $barrisParados = Barril::where('status', 'no_cliente')
            ->where('enviado_em', '<=', now()->subDays(5))
            ->count();

        return [
            'receita_eventos' => $receitaEventos,
            'receita_revenda' => $receitaRevenda,
            'receita_bruta_total' => $receitaEventos + $receitaRevenda,
            'custo_eventos' => $custoEventos,
            'contas_receber_abertas' => $contasReceberAbertas,
            'contas_pagar_abertas' => $contasPagarAbertas,
            'litros_produzidos' => $litrosProduzidos,
            'perdas_producao_litros' => $perdasProducao,
            'barris_total' => $barrisTotal,
            'barris_fora' => $barrisFora,
            'chopeiras_total' => $chopeirasTotal,
            'chopeiras_fora' => $chopeirasFora,
            'barris_por_status' => $barrisPorStatus,
            'lotes_vencendo' => $lotesVencendo,
            'barris_parados' => $barrisParados,
        ];
    }
}
