<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $plain = (string) ($request->header('X-Api-Token') ?? $request->bearerToken() ?? '');
        if ($plain === '') {
            return response()->json(['error' => 'Token de API obrigatório'], 401);
        }

        $hash = hash('sha256', $plain);
        $token = ApiToken::withoutGlobalScope(TenantScope::class)->where('token_hash', $hash)->first();
        if (!$token) {
            return response()->json(['error' => 'Token inválido'], 401);
        }

        $token->ultimo_uso_em = now();
        $token->save();

        /** @var TenantContext $context */
        $context = app(TenantContext::class);
        $context->set((int) $token->empresa_id);
        $context->enforce(true);

        return $next($request);
    }
}
