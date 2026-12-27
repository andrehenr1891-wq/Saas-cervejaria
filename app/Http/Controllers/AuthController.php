<?php

namespace App\Http\Controllers;

use App\Models\Scopes\TenantScope;
use App\Models\Usuario;
use App\Models\UsuarioAcesso;
use App\Services\AuditService;
use App\Services\PasswordService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $dados = $request->validate([
            'login' => ['required', 'string'],
            'senha' => ['required', 'string'],
        ]);

        $usr = Usuario::withoutGlobalScope(TenantScope::class)
            ->where('login', trim($dados['login']))
            ->first();

        if (!$usr || !$usr->ativo || !PasswordService::verify($dados['senha'], $usr->senha)) {
            AuditService::registrar('login_falha', $usr?->id, $usr?->empresa_id, 'usuarios', $usr?->id, ['login' => $dados['login']]);
            return back()->withErrors(['login' => 'Credenciais inválidas.']);
        }

        if (PasswordService::needsRehash($usr->senha)) {
            $usr->senha = PasswordService::hash($dados['senha']);
            $usr->save();
        }

        $hash = Str::random(24);
        $session = [
            'id' => $usr->id,
            'nome' => $usr->nome,
            'adm' => (int) $usr->adm,
            'empresa' => $usr->empresa_id,
            'super' => isSuper($usr->login) ? 1 : 0,
            'hash' => $hash,
            'login' => $usr->login,
            'ip_address' => $request->ip(),
        ];

        if ($usr->two_factor_confirmed_at !== null && !empty($usr->two_factor_secret)) {
            session([
                '2fa_pending_user_id' => $usr->id,
                '2fa_pending_session' => $session,
                '2fa_pending_redirect' => '/gestao/indicadores',
            ]);
            AuditService::registrar('2fa_pendente', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);
            return redirect('/2fa/verificar');
        }

        UsuarioAcesso::create([
            'empresa_id' => $usr->empresa_id,
            'usuario_id' => $usr->id,
            'hash' => $hash,
            'ip_address' => $request->ip(),
            'status' => 0,
        ]);

        session(['user_logged' => $session]);
        $request->session()->regenerate();
        AuditService::registrar('login_sucesso', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);

        return redirect($session['super'] ? '/admin' : '/gestao/indicadores');
    }

    public function logout(Request $request)
    {
        $usr = session('user_logged');
        if ($usr) {
            AuditService::registrar('logout', $usr['id'], $usr['empresa'] ?? null);
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
