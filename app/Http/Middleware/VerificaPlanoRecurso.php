<?php

namespace App\Http\Middleware;

use App\Models\SiteConfig;
use Closure;
use Illuminate\Http\Request;

class VerificaPlanoRecurso
{
    public function handle(Request $request, Closure $next, string $recurso)
    {
        $site = SiteConfig::first();
        $planoSlug = $site->config['plano_slug'] ?? 'completo';
        $recursos = config("saas.planos.{$planoSlug}.recursos", []);

        if (!in_array($recurso, $recursos, true)) {
            abort(403, 'Recurso não disponível no plano atual.');
        }

        return $next($request);
    }
}
