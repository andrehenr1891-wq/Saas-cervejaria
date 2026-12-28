<?php

namespace App\Http\Controllers;

use App\Models\SaasAdminAlerta;
use App\Models\SaasChatConversa;
use App\Models\SaasChatMensagem;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminChatController extends Controller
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

        $tipo = trim((string) $request->query('tipo', ''));
        $status = trim((string) $request->query('status', ''));
        $conversaId = (int) $request->query('conversa', 0);

        $conversas = Schema::hasTable('saas_chat_conversas')
            ? SaasChatConversa::when($tipo !== '', fn ($q) => $q->where('tipo', $tipo))
                ->when($status !== '', fn ($q) => $q->where('status', $status))
                ->orderByDesc('ultima_mensagem_em')
                ->orderByDesc('id')
                ->get()
            : collect();

        $ativa = null;
        if ($conversas->isNotEmpty()) {
            $ativa = $conversaId > 0
                ? $conversas->firstWhere('id', $conversaId)
                : $conversas->first();
        }

        if ($ativa) {
            if ($ativa->nao_lidas_admin > 0) {
                $ativa->nao_lidas_admin = 0;
                $ativa->save();
            }
            SaasChatMensagem::where('conversa_id', $ativa->id)
                ->where('lida_admin', false)
                ->update(['lida_admin' => true]);

            if (Schema::hasTable('saas_admin_alertas')) {
                SaasAdminAlerta::where('link', '/admin/chat?conversa=' . $ativa->id)
                    ->where('lido', false)
                    ->update(['lido' => true]);
            }
            $ativa->load('mensagens');
        }

        $alertas = Schema::hasTable('saas_admin_alertas')
            ? SaasAdminAlerta::orderByDesc('id')->limit(15)->get()
            : collect();

        return view('admin.chat', compact('conversas', 'ativa', 'alertas', 'tipo', 'status'));
    }

    public function responder(Request $request, int $id)
    {
        $this->assertSuperAdmin();
        $dados = $request->validate([
            'mensagem' => ['required', 'string', 'max:3000'],
        ]);

        $conversa = SaasChatConversa::findOrFail($id);
        $usr = session('user_logged');

        SaasChatMensagem::create([
            'conversa_id' => $conversa->id,
            'remetente_tipo' => 'admin',
            'remetente_nome' => $usr['nome'] ?? 'Super Admin',
            'mensagem' => $dados['mensagem'],
            'lida_admin' => true,
        ]);

        $conversa->status = $conversa->status === 'aberto' ? 'em_atendimento' : $conversa->status;
        $conversa->nao_lidas_admin = 0;
        $conversa->ultima_mensagem_em = now();
        $conversa->save();

        AuditService::registrar('chat_admin_respondeu', get_id_user(), null, 'saas_chat_conversas', $conversa->id);

        return redirect('/admin/chat?conversa=' . $conversa->id)->with('flash_sucesso', 'Mensagem registrada no chat!');
    }

    public function alterarStatus(Request $request, int $id)
    {
        $this->assertSuperAdmin();
        $dados = $request->validate([
            'status' => ['required', 'in:aberto,em_atendimento,resolvido'],
        ]);

        $conversa = SaasChatConversa::findOrFail($id);
        $conversa->status = $dados['status'];
        $conversa->save();

        return redirect('/admin/chat?conversa=' . $conversa->id)->with('flash_sucesso', 'Status da conversa atualizado.');
    }

    public function lerTodosAlertas()
    {
        $this->assertSuperAdmin();
        if (Schema::hasTable('saas_admin_alertas')) {
            SaasAdminAlerta::where('lido', false)->update(['lido' => true]);
        }
        return back()->with('flash_sucesso', 'Todos os alertas marcados como lidos.');
    }

    public function excluir(int $id)
    {
        $this->assertSuperAdmin();
        $conversa = SaasChatConversa::findOrFail($id);
        SaasChatMensagem::where('conversa_id', $conversa->id)->delete();
        $conversa->delete();

        return redirect('/admin/chat')->with('flash_sucesso', 'Conversa removida.');
    }
}