<?php

namespace App\Http\Controllers;

use App\Models\InsumoEstoque;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Services\IndicadoresService;
use Illuminate\Http\Request;

class GestaoController extends Controller
{
    public function indicadores(Request $request, IndicadoresService $service)
    {
        $periodo = (string) $request->query('periodo', '30d');
        $indicadores = $service->resumoTenant($periodo);

        $opsAtivas = OrdemProducao::whereIn('estagio', ['planejada', 'brassagem', 'fermentacao', 'maturacao', 'envase'])->count();
        $insumosTotal = InsumoEstoque::count();
        $insumosBaixos = InsumoEstoque::get()->filter->abaixoDoMinimo()->count();
        $eventosProgramados = PedidoEvento::whereIn('status', ['aprovado', 'reservado', 'entregue'])->count();
        $resultadoFinanceiro = (float) ($indicadores['receita_bruta_total'] ?? 0) - (float) ($indicadores['custo_eventos'] ?? 0);

        $indicadores['ops_em_andamento'] = $opsAtivas;
        $indicadores['insumos_total'] = $insumosTotal;
        $indicadores['insumos_baixos'] = $insumosBaixos;
        $indicadores['eventos_programados'] = $eventosProgramados;
        $indicadores['resultado_financeiro'] = $resultadoFinanceiro;

        if ($request->wantsJson()) {
            return response()->json($indicadores);
        }

        return view('gestao.indicadores', compact('indicadores', 'periodo'));
    }
}
