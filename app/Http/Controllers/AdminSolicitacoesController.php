<?php

namespace App\Http\Controllers;

use App\Mail\CredenciaisAcessoMail;
use App\Models\SaasBloqueioGratuito;
use App\Models\SaasPedidoAdesao;
use App\Services\AuditService;
use App\Services\CervejariaOnboardingService;
use App\Services\WhatsappAutomacaoService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminSolicitacoesController extends Controller
{
    private function assertSuperAdmin(): void
    {
        if (empty(session('user_logged')['super'])) {
            abort(403, 'Acesso exclusivo do Super Admin.');
        }
    }

    public function index(Request $request)
    {
        $this->assertSuperAdmin();

        $status = (string) $request->query('status', '');
        if (!Schema::hasTable('saas_pedidos_adesao')) {
            $pedidos = new LengthAwarePaginator([], 0, 20);
            $bloqueios = collect();
            return view('admin.solicitacoes', compact('pedidos', 'status', 'bloqueios'))
                ->withErrors(['migracao' => 'Tabela saas_pedidos_adesao ainda não migrada no banco. Execute php artisan migrate --force.']);
        }

        $pedidos = SaasPedidoAdesao::with('plano')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $bloqueios = Schema::hasTable('saas_bloqueios_gratuito')
            ? SaasBloqueioGratuito::orderByDesc('id')->limit(30)->get()
            : collect();

        return view('admin.solicitacoes', compact('pedidos', 'status', 'bloqueios'));
    }

    public function aprovar(int $id, CervejariaOnboardingService $onboarding, WhatsappAutomacaoService $waService)
    {
        $this->assertSuperAdmin();

        $pedido = SaasPedidoAdesao::with('plano')->findOrFail($id);
        if ($pedido->status === 'ativo') {
            return back()->with('flash_sucesso', 'Solicitação já está ativa.');
        }

        $baseLogin = Str::slug($pedido->nome_fantasia ?: $pedido->razao_social, '');
        $login = substr($baseLogin ?: 'cervejaria', 0, 20) . '_' . $pedido->id;
        $senhaTemporaria = 'Brew@' . Str::random(8);

        $res = $onboarding->registrar([
            'razao_social' => $pedido->razao_social,
            'nome_fantasia' => $pedido->nome_fantasia ?: $pedido->razao_social,
            'cpf_cnpj' => $pedido->cpf_cnpj,
            'email' => $pedido->email,
            'telefone' => $pedido->whatsapp,
            'cidade_id' => 1,
            'dono_nome' => $pedido->nome_fantasia ?: $pedido->razao_social,
            'dono_login' => $login,
            'dono_email' => $pedido->email,
            'dono_senha' => $senhaTemporaria,
            'plano_id' => $pedido->plano_id,
            'plano_slug' => $pedido->plano?->slug ?? 'gratuito',
            'troca_senha_obrigatoria' => true,
        ]);

        $pedido->empresa_id = $res['empresa']->id;
        $pedido->aprovado_por_usuario_id = get_id_user();
        $pedido->status = 'ativo';
        $pedido->ativado_em = now();
        $pedido->save();

        Mail::to($pedido->email)->send(new CredenciaisAcessoMail(
            $pedido->razao_social,
            $pedido->plano?->nome ?? 'LughBier',
            $login,
            $senhaTemporaria,
            url('/login'),
        ));

        AuditService::registrar('solicitacao_plano_aprovada', get_id_user(), $res['empresa']->id, 'saas_pedidos_adesao', $pedido->id);

        $waService->disparar('basico_ativado', $pedido->whatsapp, [
            'nome' => $pedido->nome_fantasia ?: $pedido->razao_social,
            'cervejaria' => $pedido->nome_fantasia ?: $pedido->razao_social,
            'plano' => $pedido->plano?->nome ?? 'Básico Gratuito',
            'login' => $login,
            'senha_temporaria' => $senhaTemporaria,
            'link_acesso' => url('/login'),
        ], ['empresa_id' => $res['empresa']->id], "basico_ativado_ped_{$pedido->id}");

        return back()->with('flash_sucesso', "Solicitação aprovada! Cervejaria criada e credenciais enviadas para {$pedido->email}.");
    }

    public function confirmarPagamento(int $id)
    {
        $this->assertSuperAdmin();

        $pedido = SaasPedidoAdesao::findOrFail($id);
        $pedido->status = 'pagamento_confirmado';
        $pedido->aprovado_por_usuario_id = get_id_user();
        $pedido->save();

        AuditService::registrar('solicitacao_pagamento_confirmado', get_id_user(), $pedido->empresa_id, 'saas_pedidos_adesao', $pedido->id);

        return back()->with('flash_sucesso', 'Pagamento confirmado. O cliente já pode criar login e senha no link de ativação.');
    }

    public function recusar(Request $request, int $id)
    {
        $this->assertSuperAdmin();

        $pedido = SaasPedidoAdesao::findOrFail($id);
        $pedido->status = 'recusado';
        $pedido->observacao_admin = (string) $request->input('observacao_admin', 'Solicitação recusada pelo administrador.');
        $pedido->aprovado_por_usuario_id = get_id_user();
        $pedido->save();

        AuditService::registrar('solicitacao_plano_recusada', get_id_user(), null, 'saas_pedidos_adesao', $pedido->id);

        return back()->with('flash_sucesso', 'Solicitação marcada como recusada.');
    }

    public function excluir(int $id)
    {
        $this->assertSuperAdmin();

        SaasPedidoAdesao::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Solicitação removida.');
    }

    public function liberarExcecaoBloqueio(int $id)
    {
        $this->assertSuperAdmin();

        $bloq = SaasBloqueioGratuito::findOrFail($id);
        $bloq->excecao_liberada = true;
        $bloq->save();

        AuditService::registrar('gratuito_excecao_liberada', get_id_user(), null, 'saas_bloqueios_gratuito', $bloq->id);

        return back()->with('flash_sucesso', 'Exceção liberada para o registro anti-abuso.');
    }
}
