<?php

namespace App\Http\Controllers;

use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\InsumoEstoque;
use App\Models\Lote;
use App\Models\ManutencaoChopeira;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\TenantAlerta;
use App\Services\AlertaAgendaService;
use App\Services\EventoChopeService;
use App\Services\IndicadoresService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class GestaoController extends Controller
{
    public function indicadores(Request $request, IndicadoresService $service)
    {
        $periodo = (string) $request->query('periodo', '30d');
        $indicadores = $service->resumoTenant($periodo);

        $opsAtivas = OrdemProducao::whereIn('estagio', ['planejada', 'brassagem', 'fermentacao', 'maturacao', 'envase'])->count();
        $insumosTotal = InsumoEstoque::count();
        $insumosBaixos = InsumoEstoque::whereColumn('saldo_atual', '<=', 'estoque_minimo')->count();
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

    public function badges(Request $request)
    {
        $usr = session('user_logged');
        $res = ['chat' => 0, 'admin_alertas' => 0, 'tenant_alertas' => 0];

        if (!empty($usr['super'])) {
            try {
                $res['chat'] = (int) \App\Models\SaasChatConversa::sum('nao_lidas_admin');
                $res['admin_alertas'] = (int) \App\Models\SaasAdminAlerta::where('lido', false)->count();
            } catch (\Throwable) {
            }
        }

        if (\App\Models\Plano::tenantPermite('alertas') && app(\App\Support\TenantContext::class)->hasTenant()) {
            try {
                $res['tenant_alertas'] = (int) TenantAlerta::where('lido', false)->count();
            } catch (\Throwable) {
            }
        }

        return response()->json($res);
    }

    public function alertas(EventoChopeService $eventoService, AlertaAgendaService $alertaService)
    {
        $alertaService->sincronizarAlertasTenant();

        $hoje = now()->toDateString();
        $em15Dias = now()->addDays(15)->toDateString();
        $em7Dias = now()->addDays(7)->toDateString();

        $alertasSistema = Schema::hasTable('tenant_alertas')
            ? TenantAlerta::orderBy('lido')->orderByDesc('id')->limit(50)->get()
            : collect();

        $ativosFora = collect($eventoService->ativosFora());
        $lotesVencendo = Lote::where('status', 'ativo')
            ->where('data_validade', '<=', $em15Dias)
            ->orderBy('data_validade')
            ->get();
        $insumosBaixos = InsumoEstoque::get()->filter->abaixoDoMinimo();
        $manutencoesVencidas = ManutencaoChopeira::whereNotNull('proxima_manutencao')
            ->where('proxima_manutencao', '<=', $em7Dias)
            ->orderBy('proxima_manutencao')
            ->get();
        $contasReceber = ContaReceber::where('status', 0)
            ->where('data_vencimento', '<=', $em7Dias)
            ->orderBy('data_vencimento')
            ->get();
        $contasPagar = ContaPagar::where('status', 0)
            ->where('data_vencimento', '<=', $em7Dias)
            ->orderBy('data_vencimento')
            ->get();

        $totalAlertas = $ativosFora->count() + $lotesVencendo->count() + $insumosBaixos->count()
            + $manutencoesVencidas->count() + $contasReceber->count() + $contasPagar->count();

        return view('gestao.alertas', compact(
            'alertasSistema', 'ativosFora', 'lotesVencendo', 'insumosBaixos',
            'manutencoesVencidas', 'contasReceber', 'contasPagar',
            'totalAlertas', 'hoje'
        ));
    }

    public function marcarAlertaLido(int $id)
    {
        $alerta = TenantAlerta::findOrFail($id);
        $alerta->lido = true;
        $alerta->lido_em = now();
        $alerta->save();

        return back()->with('flash_sucesso', 'Alerta marcado como lido.');
    }

    public function marcarTodosAlertasLidos()
    {
        if (Schema::hasTable('tenant_alertas')) {
            TenantAlerta::where('lido', false)->update(['lido' => true, 'lido_em' => now()]);
        }

        return back()->with('flash_sucesso', 'Todos os alertas foram marcados como lidos.');
    }
}
