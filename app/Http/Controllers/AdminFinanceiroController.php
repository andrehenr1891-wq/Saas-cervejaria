<?php

namespace App\Http\Controllers;

use App\Models\Assinatura;
use App\Models\Empresa;
use App\Models\FaturaAssinatura;
use App\Models\SaasCupom;
use App\Services\AuditService;
use Illuminate\Http\Request;

class AdminFinanceiroController extends Controller
{
    private function assertSuperAdmin(): void
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403, 'Acesso restrito ao Super Admin.');
        }
    }

    public function index(Request $request)
    {
        $this->assertSuperAdmin();

        $clienteIds = Empresa::where('eh_plataforma', false)->pluck('id');

        $assQuery = Assinatura::with(['empresa', 'plano'])
            ->whereIn('empresa_id', $clienteIds)
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $assQuery->where('status', $request->string('status')->toString());
        }
        if ($request->filled('provedor')) {
            $assQuery->where('provedor', $request->string('provedor')->toString());
        }

        $assinaturas = $assQuery->paginate(15)->withQueryString();

        $fatQuery = FaturaAssinatura::whereIn('empresa_id', $clienteIds)->orderByDesc('id');
        if ($request->filled('fatura_status')) {
            $fatQuery->where('status', $request->string('fatura_status')->toString());
        }
        $faturas = $fatQuery->limit(30)->get();

        $todasAss = Assinatura::whereIn('empresa_id', $clienteIds)->get();
        $ativas = $todasAss->where('status', 'ativa');
        $inadimplentes = $todasAss->where('status', 'inadimplente');
        $canceladas = $todasAss->where('status', 'cancelada');

        $mrr = (float) $ativas->sum('valor_cobrado');
        $arr = $mrr * 12;
        $totalAss = max(1, $todasAss->count());
        $ativasCount = $ativas->count();
        $ticketMedio = $ativasCount > 0 ? round($mrr / $ativasCount, 2) : 0.0;
        $inadimplenciaPct = round(($inadimplentes->count() / $totalAss) * 100, 1);
        $churnPct = round(($canceladas->count() / $totalAss) * 100, 1);

        $inicioMes = now()->startOfMonth();
        $receitaRealizadaMes = (float) FaturaAssinatura::whereIn('empresa_id', $clienteIds)
            ->where('status', 'paga')
            ->where('paga_em', '>=', $inicioMes)
            ->sum('valor');
        $receitaPrevistaMes = $mrr + (float) FaturaAssinatura::whereIn('empresa_id', $clienteIds)
            ->where('status', 'pendente')
            ->sum('valor');

        $historico6Meses = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes = now()->subMonths($i);
            $valorMes = (float) FaturaAssinatura::whereIn('empresa_id', $clienteIds)
                ->where('status', 'paga')
                ->whereBetween('paga_em', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()])
                ->sum('valor');
            $historico6Meses[] = [
                'label' => $mes->format('m/Y'),
                'valor' => $valorMes,
            ];
        }

        $cupons = SaasCupom::orderByDesc('id')->get();

        return view('admin.financeiro', compact(
            'assinaturas', 'faturas', 'mrr', 'arr', 'ticketMedio',
            'receitaRealizadaMes', 'receitaPrevistaMes', 'inadimplenciaPct',
            'churnPct', 'historico6Meses', 'cupons'
        ));
    }

    public function concederCarencia(Request $request, int $assinaturaId)
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'dias' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        $ass = Assinatura::findOrFail($assinaturaId);
        $ass->carencia_ate = now()->addDays((int) $dados['dias'])->toDateString();
        $ass->save();

        Empresa::where('id', $ass->empresa_id)->where('eh_plataforma', false)->update(['status' => 1]);

        AuditService::registrar('assinatura_carencia', get_id_user(), $ass->empresa_id, 'assinaturas', $ass->id, ['dias' => $dados['dias']]);

        return back()->with('flash_sucesso', "Carência de {$dados['dias']} dias concedida.");
    }

    public function alterarStatusAssinatura(Request $request, int $assinaturaId)
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'status' => ['required', 'in:ativa,inadimplente,cancelada,pendente'],
        ]);

        $ass = Assinatura::findOrFail($assinaturaId);
        $ass->status = $dados['status'];
        $ass->save();

        $ativoEmpresa = $dados['status'] === 'ativa' ? 1 : 0;
        Empresa::where('id', $ass->empresa_id)->where('eh_plataforma', false)->update(['status' => $ativoEmpresa]);

        AuditService::registrar('assinatura_status_alterado', get_id_user(), $ass->empresa_id, 'assinaturas', $ass->id, ['status' => $dados['status']]);

        return back()->with('flash_sucesso', 'Status da assinatura atualizado.');
    }

    public function registrarPagamentoManual(int $faturaId)
    {
        $this->assertSuperAdmin();

        $fatura = FaturaAssinatura::findOrFail($faturaId);
        $ass = Assinatura::with('plano')->find($fatura->assinatura_id);
        if ($ass && $ass->plano && $ass->plano->ehGratuito()) {
            return back()->withErrors(['assinatura' => 'Planos gratuitos não podem ser renovados.']);
        }

        $fatura->status = 'paga';
        $fatura->paga_em = now();
        $fatura->save();

        if ($ass) {
            $meses = max(1, (int) ($ass->ciclo_meses ?: 1));
            $ass->status = 'ativa';
            $ass->proxima_cobranca = now()->addMonths($meses)->toDateString();
            $ass->save();
            Empresa::where('id', $ass->empresa_id)->where('eh_plataforma', false)->update(['status' => 1]);
        }

        AuditService::registrar('fatura_paga_manual', get_id_user(), $fatura->empresa_id, 'faturas_assinatura', $fatura->id, ['valor' => $fatura->valor]);

        return back()->with('flash_sucesso', 'Pagamento manual registrado e assinatura ativada.');
    }

    public function reprocessarCobranca(int $assinaturaId)
    {
        $this->assertSuperAdmin();

        $ass = Assinatura::findOrFail($assinaturaId);
        $fatura = FaturaAssinatura::create([
            'assinatura_id' => $ass->id,
            'empresa_id' => $ass->empresa_id,
            'fatura_externa_id' => 'rep_' . uniqid(),
            'valor' => $ass->valor_cobrado,
            'status' => 'pendente',
            'vencimento' => now()->addDays(3)->toDateString(),
        ]);

        AuditService::registrar('assinatura_cobranca_reprocessada', get_id_user(), $ass->empresa_id, 'faturas_assinatura', $fatura->id);

        return back()->with('flash_sucesso', 'Nova cobrança gerada para a assinatura.');
    }

    public function salvarCupom(Request $request)
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:40'],
            'tipo' => ['required', 'in:percentual,fixo'],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'validade_ate' => ['nullable', 'date'],
            'limite_usos' => ['nullable', 'integer', 'min:1'],
        ]);

        $codigo = strtoupper(trim($dados['codigo']));
        $cupom = SaasCupom::updateOrCreate(
            ['codigo' => $codigo],
            [
                'tipo' => $dados['tipo'],
                'valor' => $dados['valor'],
                'validade_ate' => $dados['validade_ate'] ?? null,
                'limite_usos' => $dados['limite_usos'] ?? null,
                'ativo' => true,
            ]
        );

        AuditService::registrar('cupom_saas_salvo', get_id_user(), null, 'saas_cupons', $cupom->id, ['codigo' => $codigo]);

        return back()->with('flash_sucesso', "Cupom {$codigo} salvo.");
    }

    public function toggleCupom(int $id)
    {
        $this->assertSuperAdmin();

        $cupom = SaasCupom::findOrFail($id);
        $cupom->ativo = !$cupom->ativo;
        $cupom->save();

        return back()->with('flash_sucesso', 'Status do cupom atualizado.');
    }

    public function excluirCupom(int $id)
    {
        $this->assertSuperAdmin();

        SaasCupom::findOrFail($id)->delete();
        AuditService::registrar('cupom_saas_excluido', get_id_user(), null, 'saas_cupons', $id);

        return back()->with('flash_sucesso', 'Cupom excluído.');
    }
}
