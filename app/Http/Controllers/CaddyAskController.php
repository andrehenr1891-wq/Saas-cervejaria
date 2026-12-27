<?php

namespace App\Http\Controllers;

use App\Models\Dominio;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CaddyAskController extends Controller
{
    /**
     * Endpoint interno para autorização de TLS sob demanda pelo Caddy.
     * Retorna 200 apenas para o domínio da plataforma ou domínios verificados de empresas ativas.
     */
    public function __invoke(Request $request): Response
    {
        $domain = strtolower(trim((string) $request->query('domain', '')));
        if ($domain === '') {
            return response('Domain required', 400);
        }

        $plataformaHost = strtolower((string) config('saas.dominio_plataforma', 'localhost'));
        if ($domain === "app.{$plataformaHost}" || $domain === $plataformaHost) {
            return response('OK', 200);
        }

        $altDomain = str_starts_with($domain, 'www.') ? substr($domain, 4) : "www.{$domain}";

        $dominio = Dominio::withoutGlobalScopes()
            ->where('situacao', 'verificado')
            ->whereIn('host', [$domain, $altDomain])
            ->first();

        if (!$dominio) {
            return response('Not Found', 404);
        }

        $empresaAtiva = Empresa::where('id', $dominio->empresa_id)->where('status', true)->exists();
        if (!$empresaAtiva) {
            return response('Inactive', 404);
        }

        return response('OK', 200);
    }
}
