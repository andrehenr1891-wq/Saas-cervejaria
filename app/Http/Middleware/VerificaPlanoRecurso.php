<?php

namespace App\Http\Middleware;

use App\Models\Plano;
use Closure;
use Illuminate\Http\Request;

class VerificaPlanoRecurso
{
    public function handle(Request $request, Closure $next, string $recurso)
    {
        if (!Plano::tenantPermite($recurso)) {
            abort(403, 'Recurso não disponível no plano atual.');
        }

        return $next($request);
    }
}
