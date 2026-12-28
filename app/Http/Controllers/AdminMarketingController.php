<?php

namespace App\Http\Controllers;

use App\Models\Assinatura;
use App\Models\Empresa;
use App\Models\SaasCampanha;
use App\Models\SaasCampanhaLog;
use App\Models\SaasCupom;
use App\Models\SaasLead;
use App\Services\AuditService;
use App\Services\CervejariaOnboardingService;
use App\Services\SaasChatService;
use Illuminate\Http\Request;

class AdminMarketingController extends Controller
{
    private function assertSuperAdmin(): void
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403, 'Acesso restrito ao Super Admin.');
        }
    }

    public function capturarLead(Request $request, SaasChatService $chat)
    {
        $dados = $request->validate([
            'nome_cervejaria' => ['required', 'string', 'max:150'],
            'responsavel' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
            'cidade_uf' => ['nullable', 'string', 'max:100'],
            'volume_mensal' => ['nullable', 'string', 'max:60'],
            'origem_utm' => ['nullable', 'string', 'max:120'],
        ]);

        $lead = SaasLead::create(array_merge($dados, ['status' => 'novo']));

        $msg = "Nova solicitação de demonstração/cadastro pela Landing Page:\n"
            . "Cervejaria: {$dados['nome_cervejaria']}\n"
            . "Responsável: {$dados['responsavel']}\n"
            . "WhatsApp: {$dados['whatsapp']}\n"
            . "E-mail: {$dados['email']}\n"
            . (!empty($dados['cidade_uf']) ? "Cidade/UF: {$dados['cidade_uf']}\n" : '')
            . (!empty($dados['volume_mensal']) ? "Volume mensal: {$dados['volume_mensal']}\n" : '')
            . (!empty($dados['origem_utm']) ? "Origem UTM: {$dados['origem_utm']}" : '');

        $chat->registrarSolicitacao([
            'tipo' => 'demonstracao',
            'referencia_id' => $lead->id,
            'nome_cervejaria' => $dados['nome_cervejaria'],
            'nome_contato' => $dados['responsavel'],
            'email' => $dados['email'],
            'whatsapp' => $dados['whatsapp'],
            'cidade_uf' => $dados['cidade_uf'] ?? null,
            'assunto' => 'Solicitação de Demonstração / Cadastro',
            'alerta_titulo' => 'Nova Demonstração / Cadastro: ' . $dados['nome_cervejaria'],
            'mensagem' => trim($msg),
        ]);

        return redirect('/#contato-saas')->with('flash_sucesso', 'Recebemos seu interesse! Nossa equipe entrará em contato pelo WhatsApp em breve.');
    }

    public function index(Request $request)
    {
        $this->assertSuperAdmin();

        $leadsQuery = SaasLead::orderByDesc('id');
        if ($request->filled('status')) {
            $leadsQuery->where('status', $request->string('status')->toString());
        }
        $leads = $leadsQuery->paginate(15)->withQueryString();

        $totalLeads = SaasLead::count();
        $convertidos = SaasLead::where('status', 'convertido')->count();
        $taxaConversao = $totalLeads > 0 ? round(($convertidos / $totalLeads) * 100, 1) : 0.0;

        $inadimplentesIds = Assinatura::whereIn('status', ['inadimplente', 'cancelada'])->pluck('empresa_id');
        $winBackEmpresas = Empresa::where('eh_plataforma', false)
            ->where(function ($q) use ($inadimplentesIds) {
                $q->where('status', false)->orWhereIn('id', $inadimplentesIds);
            })
            ->orderBy('id')
            ->get();

        $campanhas = SaasCampanha::with('cupom')->orderByDesc('id')->get();
        $cupons = SaasCupom::where('ativo', true)->get();
        $logs = SaasCampanhaLog::orderByDesc('id')->limit(20)->get();

        return view('admin.marketing', compact(
            'leads', 'totalLeads', 'convertidos', 'taxaConversao',
            'winBackEmpresas', 'campanhas', 'cupons', 'logs'
        ));
    }

    public function atualizarStatusLead(Request $request, int $id)
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'status' => ['required', 'in:novo,contato,trial,convertido,perdido'],
        ]);

        $lead = SaasLead::findOrFail($id);
        $lead->status = $dados['status'];
        $lead->save();

        return back()->with('flash_sucesso', 'Etapa do lead atualizada.');
    }

    public function converterLead(Request $request, int $id, CervejariaOnboardingService $onboarding)
    {
        $this->assertSuperAdmin();

        $lead = SaasLead::findOrFail($id);
        if ($lead->empresa_id) {
            return back()->with('flash_sucesso', 'Este lead já foi convertido em cervejaria.');
        }

        $dados = $request->validate([
            'cpf_cnpj' => ['required', 'string', 'max:20'],
            'dono_login' => ['required', 'string', 'max:60'],
            'dono_senha' => ['required', 'string', 'min:8'],
            'plano_slug' => ['nullable', 'in:vitrine,eventos,completo'],
        ]);

        $res = $onboarding->registrar([
            'razao_social' => $lead->nome_cervejaria,
            'nome_fantasia' => $lead->nome_cervejaria,
            'cpf_cnpj' => $dados['cpf_cnpj'],
            'email' => $lead->email,
            'telefone' => $lead->whatsapp,
            'cidade_id' => 1,
            'dono_nome' => $lead->responsavel,
            'dono_login' => $dados['dono_login'],
            'dono_senha' => $dados['dono_senha'],
            'plano_slug' => $dados['plano_slug'] ?? 'eventos',
        ]);

        $lead->status = 'convertido';
        $lead->empresa_id = $res['empresa']->id;
        $lead->save();

        AuditService::registrar('lead_saas_convertido', get_id_user(), $res['empresa']->id, 'saas_leads', $lead->id);

        return back()->with('flash_sucesso', "Lead {$lead->nome_cervejaria} convertido em cervejaria cliente!");
    }

    public function criarCampanha(Request $request)
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'publico_alvo' => ['required', 'in:leads,inadimplentes,canceladas,todos'],
            'cupom_id' => ['nullable', 'integer', 'exists:saas_cupons,id'],
            'mensagem_template' => ['required', 'string', 'max:1500'],
        ]);

        $campanha = SaasCampanha::create($dados);

        AuditService::registrar('campanha_saas_criada', get_id_user(), null, 'saas_campanhas', $campanha->id);

        return back()->with('flash_sucesso', 'Campanha de marketing criada.');
    }

    public function dispararCampanha(int $id)
    {
        $this->assertSuperAdmin();

        $campanha = SaasCampanha::findOrFail($id);
        $enviados = 0;

        if (in_array($campanha->publico_alvo, ['leads', 'todos'], true)) {
            $leads = SaasLead::whereIn('status', ['novo', 'contato', 'trial'])->get();
            foreach ($leads as $l) {
                SaasCampanhaLog::create([
                    'campanha_id' => $campanha->id,
                    'lead_id' => $l->id,
                    'canal' => 'whatsapp',
                    'status' => 'registrado',
                    'enviado_em' => now(),
                ]);
                $enviados++;
            }
        }

        if (in_array($campanha->publico_alvo, ['inadimplentes', 'canceladas', 'todos'], true)) {
            $statusFiltro = $campanha->publico_alvo === 'inadimplentes'
                ? ['inadimplente']
                : ($campanha->publico_alvo === 'canceladas' ? ['cancelada'] : ['inadimplente', 'cancelada']);

            $empresaIds = Assinatura::whereIn('status', $statusFiltro)->pluck('empresa_id')->unique();
            $empresas = Empresa::where('eh_plataforma', false)->whereIn('id', $empresaIds)->get();

            foreach ($empresas as $emp) {
                SaasCampanhaLog::create([
                    'campanha_id' => $campanha->id,
                    'empresa_id' => $emp->id,
                    'canal' => 'whatsapp',
                    'status' => 'registrado',
                    'enviado_em' => now(),
                ]);
                $enviados++;
            }
        }

        $campanha->disparos_count += $enviados;
        $campanha->ultimo_disparo_em = now();
        $campanha->save();

        AuditService::registrar('campanha_saas_disparada', get_id_user(), null, 'saas_campanhas', $campanha->id, ['enviados' => $enviados]);

        return back()->with('flash_sucesso', "Campanha processada: {$enviados} contatos registrados.");
    }

    public function excluirLead(int $id)
    {
        $this->assertSuperAdmin();
        SaasLead::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Lead removido.');
    }

    public function excluirCampanha(int $id)
    {
        $this->assertSuperAdmin();
        SaasCampanhaLog::where('campanha_id', $id)->delete();
        SaasCampanha::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Campanha removida.');
    }
}
