<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\UsuarioAcesso;
use App\Services\AuditService;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    public function showChallenge()
    {
        if (!session('2fa_pending_user_id')) {
            return redirect('/login');
        }

        return view('auth.two_factor_challenge');
    }

    public function verifyChallenge(Request $request)
    {
        $userId = session('2fa_pending_user_id');
        $pendingSession = session('2fa_pending_session');
        if (!$userId || !$pendingSession) {
            return redirect('/login');
        }

        $request->validate(['code' => ['required', 'string']]);
        $usr = Usuario::find($userId);

        if (!$usr || !$usr->two_factor_secret) {
            return redirect('/login');
        }

        $secret = decrypt($usr->two_factor_secret);
        if (!$this->twoFactor->verifyCode($secret, (string) $request->input('code'))) {
            AuditService::registrar('2fa_falha', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);
            return back()->withErrors(['code' => 'Código 2FA inválido.']);
        }

        UsuarioAcesso::create([
            'usuario_id' => $usr->id,
            'status' => 0,
            'hash' => $pendingSession['hash'],
            'ip_address' => $pendingSession['ip_address'],
        ]);

        $redirectUri = session('2fa_pending_redirect');
        session()->forget(['2fa_pending_user_id', '2fa_pending_session', '2fa_pending_redirect']);
        session(['user_logged' => $pendingSession]);
        $request->session()->regenerate();

        AuditService::registrar('2fa_sucesso', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);

        if ($redirectUri) {
            return redirect($redirectUri);
        }

        return redirect(env('ROTA_INICIAL', '/graficos'));
    }

    public function enable(Request $request)
    {
        $sessionUser = session('user_logged');
        if (!$sessionUser) {
            return redirect('/login');
        }

        $usr = Usuario::findOrFail($sessionUser['id']);
        $secret = $this->twoFactor->generateSecret();
        $usr->two_factor_secret = encrypt($secret);
        $usr->two_factor_confirmed_at = null;
        $usr->save();

        $uri = $this->twoFactor->getProvisioningUri(
            config('saas.nome_produto', 'Cervejaria SaaS'),
            $usr->login,
            $secret
        );

        AuditService::registrar('2fa_iniciado', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);

        return response()->json(['secret' => $secret, 'otpauth_uri' => $uri]);
    }

    public function confirm(Request $request)
    {
        $sessionUser = session('user_logged');
        if (!$sessionUser) {
            return redirect('/login');
        }

        $request->validate(['code' => ['required', 'string']]);
        $usr = Usuario::findOrFail($sessionUser['id']);
        $secret = $usr->two_factor_secret ? decrypt($usr->two_factor_secret) : '';

        if (!$secret || !$this->twoFactor->verifyCode($secret, (string) $request->input('code'))) {
            return response()->json(['message' => 'Código inválido'], 422);
        }

        $usr->two_factor_confirmed_at = now();
        $usr->save();

        AuditService::registrar('2fa_ativado', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);

        return response()->json(['message' => '2FA ativado com sucesso']);
    }
}
