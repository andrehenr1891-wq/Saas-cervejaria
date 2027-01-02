<?php

namespace App\Http\Controllers;

use App\Models\ConciliacaoBancaria;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\FinanceiroCaixaSessao;
use App\Models\FinanceiroCategoria;
use App\Models\FinanceiroCentroCusto;
use App\Models\FinanceiroConta;
use App\Models\FinanceiroMovimentacao;
use App\Services\DreService;
use App\Services\FinanceiroErpService;
use App\Support\TenantCache;
use App\Support\TenantContext;
use App\Support\TenantStorage;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class FinanceiroController extends Controller
{
    public function index(Request $request, DreService $dre, FinanceiroErpService $erp)
    {
        $hasTenant = app(TenantContext::class)->hasTenant();
        if (!$hasTenant || !TenantCache::get('fin_schema_ok')) {
            if (!Schema::hasTable('financeiro_contas') || !Schema::hasColumn('conta_recebers', 'valor_pago')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            }
            if ($hasTenant) {
                TenantCache::put('fin_schema_ok', true, 3600);
            }
        }

        $erp->garantirEstruturaPadrao();

        $status = $request->query('status', '');
        $periodo = (string) $request->query('periodo', '30d');
        $dataInicio = $request->query('data_inicio');
        $dataFim = $request->query('data_fim');
        $contaFiltro = $request->query('conta_id');

        [$ini, $fim] = $erp->resolverPeriodo($periodo, $dataInicio, $dataFim);
        $iniStr = $ini->toDateString();
        $fimStr = $fim->toDateString();

        $contas = FinanceiroConta::orderBy('tipo')->orderBy('id')->get();
        $categorias = FinanceiroCategoria::where('ativo', true)->orderBy('tipo')->orderBy('nome')->get();
        $centrosCusto = FinanceiroCentroCusto::where('ativo', true)->orderBy('nome')->get();

        $saldoFisico = (float) $contas->where('tipo', 'caixa_fisico')->sum('saldo_atual');
        $saldoBancos = (float) $contas->where('tipo', 'bancaria')->sum('saldo_atual');
        $saldoTotalDisponivel = $saldoFisico + $saldoBancos;

        $receber = ContaReceber::when($status !== '', fn ($q) => $q->where('status', (int) $status))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'rec_page')
            ->withQueryString();

        $pagar = ContaPagar::when($status !== '', fn ($q) => $q->where('status', (int) $status))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'pag_page')
            ->withQueryString();

        $movimentacoes = FinanceiroMovimentacao::with(['conta:id,nome,tipo', 'contaDestino:id,nome', 'categoria:id,nome,grupo_dre', 'centroCusto:id,nome'])
            ->when($contaFiltro, fn ($q) => $q->where('conta_id', (int) $contaFiltro))
            ->whereBetween('data_lancamento', [$iniStr, $fimStr])
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'mov_page')
            ->withQueryString();

        $movPeriodo = FinanceiroMovimentacao::with('categoria:id,nome')
            ->where('status', 'efetivado')
            ->whereBetween('data_efetiva', [$iniStr, $fimStr])
            ->when($contaFiltro, fn ($q) => $q->where('conta_id', (int) $contaFiltro))
            ->get(['id', 'tipo', 'valor', 'forma_pagamento', 'categoria_id']);

        $entradasRealizadas = (float) $movPeriodo->whereIn('tipo', ['entrada', 'reforco'])->sum('valor');
        $saidasRealizadas = (float) $movPeriodo->whereIn('tipo', ['saida', 'sangria'])->sum('valor');

        $hojeStr = now()->toDateString();
        $d7 = now()->addDays(7)->toDateString();
        $d15 = now()->addDays(15)->toDateString();
        $d30 = now()->addDays(30)->toDateString();
        $pendenteExpr = "CASE WHEN (valor_integral - COALESCE(valor_pago, 0)) > 0 THEN (valor_integral - COALESCE(valor_pago, 0)) ELSE 0 END";

        $recAgg = ContaReceber::selectRaw("
            COALESCE(SUM(CASE WHEN status = 0 THEN {$pendenteExpr} ELSE 0 END), 0) AS aberto,
            COALESCE(SUM(CASE WHEN status = 1 THEN valor_integral ELSE 0 END), 0) AS pago,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento >= ? AND data_vencimento <= ? THEN {$pendenteExpr} ELSE 0 END), 0) AS prev7,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento >= ? AND data_vencimento <= ? THEN {$pendenteExpr} ELSE 0 END), 0) AS prev15,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento >= ? AND data_vencimento <= ? THEN {$pendenteExpr} ELSE 0 END), 0) AS prev30
        ", [$hojeStr, $d7, $hojeStr, $d15, $hojeStr, $d30])->first();

        $pagAgg = ContaPagar::selectRaw("
            COALESCE(SUM(CASE WHEN status = 0 THEN {$pendenteExpr} ELSE 0 END), 0) AS aberto,
            COALESCE(SUM(CASE WHEN status = 1 THEN valor_integral ELSE 0 END), 0) AS pago,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento < ? THEN {$pendenteExpr} ELSE 0 END), 0) AS vencidas,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento <= ? THEN 1 ELSE 0 END), 0) AS a_vencer_7d,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento >= ? AND data_vencimento <= ? THEN {$pendenteExpr} ELSE 0 END), 0) AS prev7,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento >= ? AND data_vencimento <= ? THEN {$pendenteExpr} ELSE 0 END), 0) AS prev15,
            COALESCE(SUM(CASE WHEN status = 0 AND data_vencimento >= ? AND data_vencimento <= ? THEN {$pendenteExpr} ELSE 0 END), 0) AS prev30
        ", [$hojeStr, $d7, $hojeStr, $d7, $hojeStr, $d15, $hojeStr, $d30])->first();

        $totalReceberAberto = (float) ($recAgg->aberto ?? 0);
        $totalReceberPago = (float) ($recAgg->pago ?? 0);
        $totalPagarAberto = (float) ($pagAgg->aberto ?? 0);
        $totalPagarPago = (float) ($pagAgg->pago ?? 0);
        $aVencer = (int) ($pagAgg->a_vencer_7d ?? 0);
        $pagarVencidas = (float) ($pagAgg->vencidas ?? 0);
        $previsto7 = (float) ($recAgg->prev7 ?? 0) - (float) ($pagAgg->prev7 ?? 0);
        $previsto15 = (float) ($recAgg->prev15 ?? 0) - (float) ($pagAgg->prev15 ?? 0);
        $previsto30 = (float) ($recAgg->prev30 ?? 0) - (float) ($pagAgg->prev30 ?? 0);

        $dreDados = $erp->calcularDreCompetencia($ini, $fim);

        $porForma = $movPeriodo->where('tipo', 'entrada')
            ->groupBy('forma_pagamento')
            ->map(fn ($g) => round((float) $g->sum('valor'), 2));

        $despPorCat = $movPeriodo->where('tipo', 'saida')
            ->groupBy(fn ($m) => $m->categoria?->nome ?? 'Sem Categoria')
            ->map(fn ($g) => round((float) $g->sum('valor'), 2));

        $sessoesCaixa = FinanceiroCaixaSessao::orderByDesc('id')->limit(10)->get();
        try {
            $conciliacoes = ConciliacaoBancaria::orderByDesc('id')->limit(25)->get();
        } catch (\Throwable) {
            $conciliacoes = collect();
        }

        return view('financeiro.painel', [
            'receber' => $receber,
            'pagar' => $pagar,
            'status' => $status,
            'periodo' => $periodo,
            'dataInicio' => $iniStr,
            'dataFim' => $fimStr,
            'contaFiltro' => $contaFiltro,
            'dre' => $dreDados,
            'aVencer' => $aVencer,
            'pagarVencidas' => $pagarVencidas,
            'saldoRealizado' => $saldoTotalDisponivel !== 0.0 ? $saldoTotalDisponivel : ($totalReceberPago - $totalPagarPago),
            'saldoTotalDisponivel' => $saldoTotalDisponivel,
            'saldoFisico' => $saldoFisico,
            'saldoBancos' => $saldoBancos,
            'entradasRealizadas' => $entradasRealizadas,
            'saidasRealizadas' => $saidasRealizadas,
            'fluxoPeriodo' => $entradasRealizadas - $saidasRealizadas,
            'saldoPrevisto' => $saldoTotalDisponivel + $totalReceberAberto - $totalPagarAberto,
            'totalReceberAberto' => $totalReceberAberto,
            'totalPagarAberto' => $totalPagarAberto,
            'previsto7' => $previsto7,
            'previsto15' => $previsto15,
            'previsto30' => $previsto30,
            'contas' => $contas,
            'categorias' => $categorias,
            'centrosCusto' => $centrosCusto,
            'movimentacoes' => $movimentacoes,
            'formasPagamento' => FinanceiroErpService::FORMAS_PAGAMENTO,
            'gruposDre' => FinanceiroErpService::GRUPOS_DRE,
            'porForma' => $porForma,
            'despPorCat' => $despPorCat,
            'sessoesCaixa' => $sessoesCaixa,
            'conciliacoes' => $conciliacoes,
        ]);
    }

    public function lancarMovimentacao(Request $request, FinanceiroErpService $erp)
    {
        $erp->garantirEstruturaPadrao();
        $dados = $request->validate([
            'tipo' => ['required', 'in:entrada,saida,transferencia,sangria,reforco'],
            'descricao' => ['required', 'string', 'max:200'],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'conta_id' => ['required', 'integer'],
            'conta_destino_id' => ['nullable', 'integer'],
            'categoria_id' => ['nullable', 'integer'],
            'centro_custo_id' => ['nullable', 'integer'],
            'data_lancamento' => ['nullable', 'date'],
            'data_competencia' => ['nullable', 'date'],
            'data_efetiva' => ['nullable', 'date'],
            'forma_pagamento' => ['required', 'string', 'max:40'],
            'documento' => ['nullable', 'string', 'max:80'],
            'pessoa_nome' => ['nullable', 'string', 'max:150'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:efetivado,pendente'],
            'comprovante' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:4096'],
        ]);

        if ($request->hasFile('comprovante')) {
            $dados['comprovante_path'] = TenantStorage::put('financeiro', $request->file('comprovante'));
        }

        try {
            $erp->registrarMovimentacao($dados);
            return back()->with('flash_sucesso', 'Lançamento financeiro registrado com sucesso!');
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['financeiro' => $e->getMessage()]);
        }
    }

    public function estornarMovimentacao(Request $request, int $id, FinanceiroErpService $erp)
    {
        $dados = $request->validate(['motivo' => ['required', 'string', 'min:3', 'max:300']]);
        try {
            $erp->estornarMovimentacao($id, $dados['motivo']);
            return back()->with('flash_sucesso', 'Movimentação estornada com trilha de auditoria.');
        } catch (\Throwable $e) {
            return back()->withErrors(['financeiro' => $e->getMessage()]);
        }
    }

    public function criarConta(Request $request)
    {
        $dados = $request->validate([
            'tipo' => ['required', 'in:caixa_fisico,bancaria'],
            'nome' => ['required', 'string', 'max:120'],
            'banco' => ['nullable', 'string', 'max:80'],
            'agencia' => ['nullable', 'string', 'max:20'],
            'numero_conta' => ['nullable', 'string', 'max:40'],
            'tipo_conta' => ['nullable', 'string', 'max:30'],
            'titular' => ['nullable', 'string', 'max:120'],
            'saldo_inicial' => ['required', 'numeric'],
            'data_saldo_inicial' => ['nullable', 'date'],
        ]);

        FinanceiroConta::create(array_merge($dados, [
            'saldo_atual' => (float) $dados['saldo_inicial'],
            'ativo' => true,
        ]));

        return back()->with('flash_sucesso', 'Conta financeira cadastrada!');
    }

    public function fecharCaixa(Request $request, FinanceiroErpService $erp)
    {
        $dados = $request->validate([
            'conta_id' => ['required', 'integer'],
            'cedulas' => ['nullable', 'array'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ]);

        $sessao = $erp->fecharCaixa((int) $dados['conta_id'], $dados['cedulas'] ?? [], $dados['observacoes'] ?? null);
        $msg = $sessao->diferenca == 0.0
            ? 'Caixa fechado sem divergências!'
            : 'Caixa fechado com diferença de R$ ' . number_format((float) $sessao->diferenca, 2, ',', '.');

        return back()->with('flash_sucesso', $msg);
    }

    public function criarCategoria(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'in:receita,custo,despesa'],
            'grupo_dre' => ['required', 'string', 'max:40'],
            'codigo_contabil' => ['nullable', 'string', 'max:30'],
        ]);
        FinanceiroCategoria::create(array_merge($dados, ['ativo' => true]));
        return back()->with('flash_sucesso', 'Categoria financeira adicionada.');
    }

    public function criarCentroCusto(Request $request)
    {
        $dados = $request->validate(['nome' => ['required', 'string', 'max:100']]);
        FinanceiroCentroCusto::create(['nome' => $dados['nome'], 'ativo' => true]);
        return back()->with('flash_sucesso', 'Centro de custo adicionado.');
    }

    public function criarReceber(Request $request)
    {
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
            'data_competencia' => ['nullable', 'date'],
            'cliente_nome' => ['nullable', 'string', 'max:150'],
            'categoria_id' => ['nullable', 'integer'],
            'centro_custo_id' => ['nullable', 'integer'],
            'conta_id' => ['nullable', 'integer'],
            'forma_prevista' => ['nullable', 'string', 'max:40'],
            'documento' => ['nullable', 'string', 'max:60'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ]);

        ContaReceber::create(array_merge($dados, [
            'status' => 0,
            'valor_pago' => 0,
            'status_pagamento' => 'aberto',
            'data_emissao' => now()->toDateString(),
            'data_competencia' => $dados['data_competencia'] ?? now()->toDateString(),
        ]));
        return back()->with('flash_sucesso', 'Conta a receber lançada.');
    }

    public function receberParcial(Request $request, int $id, FinanceiroErpService $erp)
    {
        $erp->garantirEstruturaPadrao();
        $conta = ContaReceber::findOrFail($id);
        $dados = $request->validate([
            'valor' => ['required', 'numeric', 'min:0.01'],
            'conta_id' => ['required', 'integer'],
            'forma_pagamento' => ['required', 'string', 'max:40'],
            'data_recebimento' => ['nullable', 'date'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $erp->registrarRecebimentoConta($conta, $dados);
            return back()->with('flash_sucesso', 'Recebimento registrado e saldo atualizado!');
        } catch (\Throwable $e) {
            return back()->withErrors(['financeiro' => $e->getMessage()]);
        }
    }

    public function baixarReceber(int $id, FinanceiroErpService $erp)
    {
        $erp->garantirEstruturaPadrao();
        $conta = ContaReceber::findOrFail($id);
        $pendente = $conta->saldoPendente();
        if ($pendente > 0) {
            $contaDestinoId = $conta->conta_id ?: FinanceiroConta::orderBy('id')->value('id');
            if ($contaDestinoId) {
                $erp->registrarRecebimentoConta($conta, [
                    'valor' => $pendente,
                    'conta_id' => $contaDestinoId,
                    'forma_pagamento' => $conta->forma_prevista ?: 'pix',
                ]);
                return back()->with('flash_sucesso', 'Recebimento confirmado.');
            }
        }
        $conta->status = 1;
        $conta->status_pagamento = 'pago';
        $conta->save();
        return back()->with('flash_sucesso', 'Recebimento confirmado.');
    }

    public function criarPagar(Request $request)
    {
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
            'data_competencia' => ['nullable', 'date'],
            'fornecedor_nome' => ['nullable', 'string', 'max:150'],
            'categoria_id' => ['nullable', 'integer'],
            'centro_custo_id' => ['nullable', 'integer'],
            'conta_id' => ['nullable', 'integer'],
            'forma_prevista' => ['nullable', 'string', 'max:40'],
            'documento' => ['nullable', 'string', 'max:60'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ]);

        ContaPagar::create(array_merge($dados, [
            'status' => 0,
            'valor_pago' => 0,
            'status_pagamento' => 'aberto',
            'data_emissao' => now()->toDateString(),
            'data_competencia' => $dados['data_competencia'] ?? now()->toDateString(),
        ]));
        return back()->with('flash_sucesso', 'Conta a pagar lançada.');
    }

    public function pagarParcial(Request $request, int $id, FinanceiroErpService $erp)
    {
        $erp->garantirEstruturaPadrao();
        $conta = ContaPagar::findOrFail($id);
        $dados = $request->validate([
            'valor' => ['required', 'numeric', 'min:0.01'],
            'conta_id' => ['required', 'integer'],
            'forma_pagamento' => ['required', 'string', 'max:40'],
            'data_pagamento' => ['nullable', 'date'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $erp->registrarPagamentoConta($conta, $dados);
            return back()->with('flash_sucesso', 'Pagamento registrado e saldo atualizado!');
        } catch (\Throwable $e) {
            return back()->withErrors(['financeiro' => $e->getMessage()]);
        }
    }

    public function baixarPagar(int $id, FinanceiroErpService $erp)
    {
        $erp->garantirEstruturaPadrao();
        $conta = ContaPagar::findOrFail($id);
        $pendente = $conta->saldoPendente();
        if ($pendente > 0) {
            $contaOrigemId = $conta->conta_id ?: FinanceiroConta::orderBy('id')->value('id');
            if ($contaOrigemId) {
                $erp->registrarPagamentoConta($conta, [
                    'valor' => $pendente,
                    'conta_id' => $contaOrigemId,
                    'forma_pagamento' => $conta->forma_prevista ?: 'transferencia',
                ]);
                return back()->with('flash_sucesso', 'Pagamento confirmado.');
            }
        }
        $conta->status = 1;
        $conta->status_pagamento = 'pago';
        $conta->save();
        return back()->with('flash_sucesso', 'Pagamento confirmado.');
    }

    public function editarReceber(Request $request, int $id)
    {
        $conta = ContaReceber::findOrFail($id);
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
        ]);
        $conta->update($dados);
        app(FinanceiroErpService::class)->invalidarCacheFinanceiro();
        return back()->with('flash_sucesso', 'Conta a receber atualizada.');
    }

    public function excluirReceber(int $id)
    {
        ContaReceber::findOrFail($id)->delete();
        app(FinanceiroErpService::class)->invalidarCacheFinanceiro();
        return back()->with('flash_sucesso', 'Conta a receber excluída.');
    }

    public function editarPagar(Request $request, int $id)
    {
        $conta = ContaPagar::findOrFail($id);
        $dados = $request->validate([
            'referencia' => ['required', 'string', 'max:150'],
            'valor_integral' => ['required', 'numeric', 'min:0.01'],
            'data_vencimento' => ['required', 'date'],
        ]);
        $conta->update($dados);
        app(FinanceiroErpService::class)->invalidarCacheFinanceiro();
        return back()->with('flash_sucesso', 'Conta a pagar atualizada.');
    }

    public function excluirPagar(int $id)
    {
        ContaPagar::findOrFail($id)->delete();
        app(FinanceiroErpService::class)->invalidarCacheFinanceiro();
        return back()->with('flash_sucesso', 'Conta a pagar excluída.');
    }

    public function conciliar(Request $request, DreService $dre)
    {
        $request->validate(['extrato' => ['required', 'file', 'mimes:csv,txt,ofx', 'max:2048']]);
        $res = $dre->conciliarExtrato($request->file('extrato'));
        return back()->with('flash_sucesso', "{$res['importados']} lançamento(s) importado(s) para conciliação (sem duplicar saldos).");
    }

    public function conciliarMovimentacao(int $movId)
    {
        $mov = FinanceiroMovimentacao::findOrFail($movId);
        $mov->conciliado = !$mov->conciliado;
        $mov->save();
        return back()->with('flash_sucesso', $mov->conciliado ? 'Lançamento marcado como conciliado.' : 'Conciliação desmarcada.');
    }

    public function atualizarStatusConciliacao(Request $request, int $id)
    {
        $dados = $request->validate(['status_conciliacao' => ['required', 'in:pendente,conciliado,divergente,ignorado']]);
        $item = ConciliacaoBancaria::findOrFail($id);
        $item->status_conciliacao = $dados['status_conciliacao'];
        $item->save();
        return back()->with('flash_sucesso', 'Status de conciliação atualizado.');
    }

    public function exportarCsv(Request $request, FinanceiroErpService $erp)
    {
        $periodo = (string) $request->query('periodo', '30d');
        [$ini, $fim] = $erp->resolverPeriodo($periodo, $request->query('data_inicio'), $request->query('data_fim'));
        $dados = $erp->calcularDreCompetencia($ini, $fim);
        $linhas = ["Indicador;Valor (BRL)"];
        foreach ($dados as $k => $v) {
            $linhas[] = "{$k};" . number_format((float) $v, 2, '.', '');
        }
        return response(implode("\n", $linhas), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="dre-lughbier.csv"',
        ]);
    }

    public function exportarPdf(Request $request, FinanceiroErpService $erp)
    {
        $periodo = (string) $request->query('periodo', '30d');
        [$ini, $fim] = $erp->resolverPeriodo($periodo, $request->query('data_inicio'), $request->query('data_fim'));
        $dados = $erp->calcularDreCompetencia($ini, $fim);
        $rows = '';
        foreach ($dados as $k => $v) {
            $rows .= '<tr><td>' . e($k) . '</td><td>R$ ' . number_format((float) $v, 2, ',', '.') . '</td></tr>';
        }
        $html = '<html><body style="font-family:DejaVu Sans,sans-serif;"><h1>DRE Gerencial LughBier (' . e($periodo) . ')</h1><table border="1" cellpadding="6" cellspacing="0" width="100%">' . $rows . '</table></body></html>';
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="dre-lughbier.pdf"',
        ]);
    }
}