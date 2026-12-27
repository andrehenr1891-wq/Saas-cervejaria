<?php

namespace App\Http\Middleware;

use App\Models\Empresa;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

class VerificaFiscalValidado
{
    public function handle(Request $request, Closure $next)
    {
        $empresaId = app(TenantContext::class)->empresaId();
        $empresa = $empresaId ? Empresa::find($empresaId) : null;

        if (!$empresa || !$empresa->fiscal_validado_contador) {
            abort(403, 'Emissão fiscal (NF-e) bloqueada até validação por um contador.');
        }

        return $next($request);
    }
}
