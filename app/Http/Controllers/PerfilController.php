<?php

namespace App\Http\Controllers;

use App\Models\Assinatura;
use App\Models\Usuario;
use App\Services\AuditService;
use App\Services\PasswordService;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function show()
    {
        $userId = session('user_logged')['id'] ?? null;
        if (!$userId) {
            return redirect('/login');
        }

        $usuario = Usuario::withoutGlobalScopes()->findOrFail($userId);
        $assinatura = Assinatura::with('plano')
            ->where('empresa_id', $usuario->empresa_id)
            ->orderByDesc('id')
            ->first();

        return view('perfil.show', [
            'usuario' => $usuario,
            'assinatura' => $assinatura,
        ]);
    }

    public function update(Request $request)
    {
        $userId = session('user_logged')['id'] ?? null;
        if (!$userId) {
            return redirect('/login');
        }

        $usuario = Usuario::withoutGlobalScopes()->findOrFail($userId);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'senha_atual' => ['nullable', 'string'],
            'nova_senha' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $usuario->nome = $dados['nome'];

        if (!empty($dados['nova_senha'])) {
            if (empty($dados['senha_atual']) || !PasswordService::verify($dados['senha_atual'], $usuario->senha)) {
                return back()->withErrors(['senha_atual' => 'Senha atual incorreta.']);
            }
            $usuario->senha = PasswordService::hash($dados['nova_senha']);
        }

        $usuario->save();

        $sess = session('user_logged');
        $sess['nome'] = $usuario->nome;
        session(['user_logged' => $sess]);

        AuditService::registrar('usuario.perfil_atualizado', $usuario->id, $usuario->empresa_id, 'usuarios', $usuario->id);

        return redirect()->route('perfil.show')->with('flash_sucesso', 'Dados da conta atualizados com sucesso.');
    }

    public function toggleRenovacao(Request $request)
    {
        $sess = session('user_logged');
        if (!$sess || empty($sess['adm'])) {
            abort(403, 'Apenas o proprietário pode alterar a renovação automática.');
        }

        $ass = Assinatura::with('plano')
            ->where('empresa_id', $sess['empresa'])
            ->orderByDesc('id')
            ->firstOrFail();

        if ($ass->plano && $ass->plano->ehGratuito()) {
            return back()->withErrors(['assinatura' => 'Planos gratuitos não possuem renovação automática.']);
        }

        $ass->renovacao_automatica = !$ass->renovacao_automatica;
        $ass->save();

        AuditService::registrar('assinatura_renovacao_alterada', $sess['id'], $sess['empresa'], 'assinaturas', $ass->id, [
            'renovacao_automatica' => $ass->renovacao_automatica,
        ]);

        return back()->with('flash_sucesso', $ass->renovacao_automatica ? 'Renovação automática ativada.' : 'Renovação automática desativada.');
    }
}
