<?php

namespace App\Http\Middleware;

use App\Models\Scopes\TenantScope;
use App\Models\Usuario;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;

class VerificaPermissaoModulo
{
    private const MAPA_PERMISSOES = [
        'financeiro' => ['financeiro', '/financeiro', '/contaPagar', '/contaReceber', '/fluxoCaixa', '/dre'],
        'producao' => ['producao', '/producao', '/produtos', '/estoque', '/apontamentoProducao'],
        'eventos' => ['eventos', '/eventos', '/clientes', '/vendas', '/locacao'],
    ];

    public function handle(Request $request, Closure $next, string $modulo)
    {
        $sess = session('user_logged');
        if (!$sess) {
            return redirect('/login');
        }

        if (!empty($sess['super']) || !empty($sess['adm'])) {
            return $next($request);
        }

        $usuario = Usuario::withoutGlobalScope(TenantScope::class)->find($sess['id']);
        if (!$usuario) {
            abort(403, 'Usuário não encontrado.');
        }

        $perms = json_decode((string) ($usuario->permissao ?? '[]'), true);
        if (!is_array($perms)) {
            $perms = [];
        }

        if (in_array('*', $perms, true)) {
            return $next($request);
        }

        $aceitas = self::MAPA_PERMISSOES[$modulo] ?? [$modulo];
        foreach ($aceitas as $p) {
            if (in_array($p, $perms, true)) {
                return $next($request);
            }
        }

        AuditService::registrar('acesso_negado_rbac', $usuario->id, $usuario->empresa_id, 'rbac', null, [
            'modulo' => $modulo,
            'path' => $request->path(),
        ]);

        abort(403, 'Seu perfil de acesso não possui permissão para este módulo.');
    }
}
