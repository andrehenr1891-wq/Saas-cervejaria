<?php

namespace App\Http\Controllers;

use App\Models\Scopes\TenantScope;
use App\Models\Usuario;
use App\Models\UsuarioAcesso;
use App\Services\AuditService;
use App\Services\CervejariaOnboardingService;
use App\Services\PasswordPolicyService;
use App\Services\PasswordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private function ensureSchemaMigrated(): void
    {
        if (!app()->runningUnitTests() && cache()->get('lughbier_schema_ok_v28')) {
            return;
        }

        DB::connection()->getPdo();
        if (
            !Schema::hasTable('usuarios')
            || !Schema::hasTable('saas_pedidos_adesao')
            || !Schema::hasTable('esp32_dispositivos')
            || !Schema::hasTable('tenant_alertas')
            || !Schema::hasTable('saas_chat_conversas')
            || !Schema::hasTable('saas_backups')
            || !Schema::hasTable('financeiro_contas')
            || !Schema::hasTable('saas_whatsapp_automacoes')
            || !Schema::hasTable('saas_whatsapp_disparos')
            || !Schema::hasColumn('esp32_dispositivos', 'hardware_config')
            || !Schema::hasColumn('usuarios', 'troca_senha_obrigatoria')
        ) {
            Artisan::call('migrate', ['--force' => true]);
            if (Schema::hasTable('cidades') && DB::table('cidades')->count() === 0) {
                Artisan::call('db:seed', ['--force' => true]);
            }
        }

        $bootLogin = trim((string) env('BOOTSTRAP_ADMIN_LOGIN', ''));
        $bootPass = (string) env('BOOTSTRAP_ADMIN_PASSWORD', '');
        if ($bootLogin !== '' && strlen($bootPass) >= 8 && !Usuario::withoutGlobalScopes()->where('login', $bootLogin)->exists()) {
            Artisan::call('saas:criar-admin', ['login' => $bootLogin, 'senha' => $bootPass]);
        }

        if (!app()->runningUnitTests()) {
            cache()->put('lughbier_schema_ok_v28', true, now()->addHours(6));
        }
    }

    public function showLogin()
    {
        try {
            if (Usuario::withoutGlobalScopes()->count() === 0) {
                $this->ensureSchemaMigrated();
                if (Usuario::withoutGlobalScopes()->count() === 0) {
                    return redirect('/setup');
                }
            }
        } catch (\Throwable $e) {
            try {
                $this->ensureSchemaMigrated();
                if (Usuario::withoutGlobalScopes()->count() === 0) {
                    return redirect('/setup');
                }
            } catch (\Throwable $inner) {
                error_log('AuthController::showLogin DB error: ' . $inner->getMessage());
                return view('auth.login')->withErrors([
                    'login' => 'Banco de dados ainda não configurado ou migrado neste ambiente.',
                ]);
            }
        }

        return view('auth.login');
    }

    public function showSetup()
    {
        try {
            $this->ensureSchemaMigrated();
        } catch (\Throwable $e) {
            error_log('AuthController::showSetup DB error: ' . $e->getMessage());
            abort(503, 'Banco de dados indisponível.');
        }

        if (Usuario::withoutGlobalScopes()->count() > 0) {
            abort(404);
        }
        return view('auth.setup');
    }

    public function storeSetup(Request $request, CervejariaOnboardingService $onboarding)
    {
        if (Usuario::withoutGlobalScopes()->count() > 0) {
            if (session('user_logged')) {
                return redirect('/admin');
            }
            return redirect('/login')->with('flash_sucesso', 'Plataforma já configurada! Faça login abaixo.');
        }

        $dados = $request->validate([
            'nome_fantasia' => ['required', 'string', 'max:150'],
            'cpf_cnpj' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:120'],
            'dono_nome' => ['required', 'string', 'max:120'],
            'dono_login' => ['required', 'string', 'max:60'],
            'dono_senha' => ['required', 'string', 'min:8'],
        ]);

        $res = $onboarding->registrar(array_merge($dados, [
            'razao_social' => $dados['nome_fantasia'],
            'cidade_id' => 1,
            'plano_slug' => 'completo',
        ]));

        $usr = $res['usuarioDono'];
        $res['empresa']->eh_plataforma = true;
        $res['empresa']->save();
        $envPath = base_path('.env');
        if (app()->environment('local') && is_file($envPath)) {
            $envContent = file_get_contents($envPath) ?: '';
            if (!preg_match('/^USERMASTER=/m', $envContent)) {
                file_put_contents($envPath, rtrim($envContent) . "\nUSERMASTER={$usr->login}\n");
            }
        }

        $hash = Str::random(24);
        UsuarioAcesso::create([
            'empresa_id' => $usr->empresa_id,
            'usuario_id' => $usr->id,
            'hash' => $hash,
            'ip_address' => $request->ip(),
            'status' => 0,
        ]);

        session(['user_logged' => [
            'id' => $usr->id,
            'nome' => $usr->nome,
            'adm' => 1,
            'empresa' => $usr->empresa_id,
            'super' => 1,
            'hash' => $hash,
            'login' => $usr->login,
            'ip_address' => $request->ip(),
        ]]);
        $request->session()->regenerate();

        return redirect('/admin')->with('flash_sucesso', 'Plataforma configurada com sucesso!');
    }

    public function login(Request $request)
    {
        $dados = $request->validate([
            'login' => ['required', 'string'],
            'senha' => ['required', 'string'],
        ]);

        try {
            $usr = Usuario::withoutGlobalScope(TenantScope::class)
                ->where('login', trim($dados['login']))
                ->first();
        } catch (\Throwable $e) {
            error_log('AuthController::login error: ' . $e->getMessage());
            return back()->withErrors([
                'login' => 'Banco de dados ainda não configurado ou migrado neste ambiente.',
            ]);
        }

        if (!$usr || !$usr->ativo || !PasswordService::verify($dados['senha'], $usr->senha)) {
            try {
                AuditService::registrar('login_falha', $usr?->id, $usr?->empresa_id, 'usuarios', $usr?->id, ['login' => $dados['login']]);
            } catch (\Throwable $e) {
            }
            return back()->withErrors(['login' => 'Credenciais inválidas.']);
        }

        if (PasswordService::needsRehash($usr->senha)) {
            $usr->senha = PasswordService::hash($dados['senha']);
            $usr->save();
        }

        $exigeTroca = !empty($usr->troca_senha_obrigatoria);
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
            'troca_senha_obrigatoria' => $exigeTroca,
        ];

        $destino = $exigeTroca
            ? '/auth/trocar-senha'
            : ($session['super'] ? '/admin' : '/gestao/indicadores');

        if ($usr->two_factor_confirmed_at !== null && !empty($usr->two_factor_secret)) {
            session([
                '2fa_pending_user_id' => $usr->id,
                '2fa_pending_session' => $session,
                '2fa_pending_redirect' => $destino,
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

        if (Schema::hasColumn('usuarios', 'ultimo_login_em')) {
            $usr->ultimo_login_em = now();
            $usr->ultimo_ip = $request->ip();
            $usr->save();
        }

        session(['user_logged' => $session]);
        $request->session()->regenerate();
        AuditService::registrar('login_sucesso', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);

        return redirect($destino);
    }

    public function showTrocaSenhaObrigatoria()
    {
        $sess = session('user_logged');
        if (!$sess) {
            return redirect('/login');
        }

        $usr = Usuario::withoutGlobalScope(TenantScope::class)->findOrFail($sess['id']);
        if (empty($usr->troca_senha_obrigatoria)) {
            return redirect(!empty($sess['super']) ? '/admin' : '/gestao/indicadores');
        }

        return view('auth.trocar_senha', ['usuario' => $usr]);
    }

    public function salvarTrocaSenhaObrigatoria(Request $request)
    {
        $sess = session('user_logged');
        if (!$sess) {
            return redirect('/login');
        }

        $usr = Usuario::withoutGlobalScope(TenantScope::class)->findOrFail($sess['id']);

        $dados = $request->validate([
            'nova_senha' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($erro = PasswordPolicyService::validar($dados['nova_senha'])) {
            return back()->withErrors(['nova_senha' => $erro]);
        }

        if (PasswordService::verify($dados['nova_senha'], $usr->senha)) {
            return back()->withErrors(['nova_senha' => 'A nova senha não pode ser igual à senha temporária/atual.']);
        }

        $usr->senha = PasswordService::hash($dados['nova_senha']);
        $usr->troca_senha_obrigatoria = false;
        if (Schema::hasColumn('usuarios', 'senha_alterada_em')) {
            $usr->senha_alterada_em = now();
        }
        $usr->save();

        UsuarioAcesso::where('usuario_id', $usr->id)
            ->where('hash', '!=', $sess['hash'] ?? '')
            ->where('status', 0)
            ->update(['status' => 1]);

        $sess['troca_senha_obrigatoria'] = false;
        session(['user_logged' => $sess]);

        AuditService::registrar('senha_obrigatoria_alterada', $usr->id, $usr->empresa_id, 'usuarios', $usr->id);

        return redirect(!empty($sess['super']) ? '/admin' : '/gestao/indicadores')
            ->with('flash_sucesso', 'Senha atualizada com sucesso! Acesso liberado.');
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
