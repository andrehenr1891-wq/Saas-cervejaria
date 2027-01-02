<?php

namespace App\Http\Middleware;

use App\Models\Scopes\TenantScope;
use App\Models\Usuario;
use App\Models\UsuarioAcesso;
use App\Support\TenantContext;
use Closure;

class VerificaEmpresa
{
    public function handle($request, Closure $next)
    {
        \App\Models\Plano::limparCacheMemoria();
        $value = session('user_logged');
        if (!$value) {
            return redirect('/login');
        }

        $usuario = Usuario::withoutGlobalScope(TenantScope::class)->with('empresa')->find($value['id']);
        if (!$usuario || !$usuario->ativo) {
            session()->forget('user_logged');
            return redirect('/login');
        }

        if (!empty($value['hash'])) {
            $revogada = UsuarioAcesso::where('usuario_id', $usuario->id)
                ->where('hash', $value['hash'])
                ->where('status', 1)
                ->exists();
            if ($revogada) {
                session()->forget('user_logged');
                session()->flash('flash_erro', 'Sua sessão foi encerrada ou revogada. Faça login novamente.');
                return redirect('/login');
            }
        }

        $ult = UsuarioAcesso::where('usuario_id', $usuario->id)->orderByDesc('id')->first();
        if ($ult && (!$ult->updated_at || $ult->updated_at->lt(now()->subMinutes(5)))) {
            $ult->updated_at = now();
            $ult->save();
        }

        if (!$usuario->empresa->status && ($value['super'] ?? 0) == 0) {
            $usuarioSessao = UsuarioAcesso::where('usuario_id', $usuario->id)
                ->where('status', 0)
                ->get();

            foreach ($usuarioSessao as $u) {
                $u->status = 1;
                $u->save();
            }

            session()->forget('user_logged');
            if ($usuario->empresa->mensagem_bloqueio != '') {
                session()->flash('flash_erro', $usuario->empresa->mensagem_bloqueio);
            } else {
                session()->flash('flash_erro', 'Empresa desativada');
            }
            return redirect('/login');
        }

        /** @var TenantContext $tenant */
        $tenant = app(TenantContext::class);
        $filialId = $request->input('filial_id') ?? ($usuario->local_padrao ?: null);
        $tenant->set((int) $usuario->empresa_id, $filialId ? (int) $filialId : null);
        $tenant->enforce(true);

        $request->merge(['empresa_id' => $usuario->empresa_id]);

        if (
            !empty($usuario->troca_senha_obrigatoria)
            && empty(session('impersonator_user_logged'))
            && !$request->is('auth/trocar-senha', 'login/logoff')
        ) {
            if ($request->expectsJson()) {
                return response()->json(['erro' => 'Troca de senha obrigatória no primeiro acesso.'], 403);
            }
            return redirect('/auth/trocar-senha');
        }

        return $next($request);
    }
}
