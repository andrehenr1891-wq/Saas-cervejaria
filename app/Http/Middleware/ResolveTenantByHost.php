<?php

namespace App\Http\Middleware;

use App\Models\Dominio;
use App\Models\Empresa;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

class ResolveTenantByHost
{
    public function handle(Request $request, Closure $next)
    {
        $host = strtolower($request->getHost());
        $plataformaHost = strtolower((string) config('saas.dominio_plataforma', 'localhost'));
        $basePlataforma = preg_replace('/^www\./', '', $plataformaHost);

        // Host do painel administrativo/plataforma (e preview do Codespaces/Vercel) não resolve como site público
        $isCodespacesPreview = app()->environment('local') && str_ends_with($host, '.app.github.dev');
        $isVercelPreview = (getenv('VERCEL') || str_ends_with($plataformaHost, '.vercel.app')) && str_ends_with($host, '.vercel.app');
        $plataformaHosts = array_unique([
            $plataformaHost,
            $basePlataforma,
            "www.{$basePlataforma}",
            "app.{$basePlataforma}",
            'localhost',
            '127.0.0.1',
        ]);
        if ($isCodespacesPreview || $isVercelPreview || in_array($host, $plataformaHosts, true)) {
            return $next($request);
        }

        $dominio = Dominio::withoutGlobalScopes()
            ->where('host', $host)
            ->where('situacao', 'verificado')
            ->first();

        if (!$dominio) {
            $altHost = str_starts_with($host, 'www.') ? substr($host, 4) : "www.{$host}";
            $altDominio = Dominio::withoutGlobalScopes()
                ->where('host', $altHost)
                ->where('situacao', 'verificado')
                ->where('redirecionar_www', true)
                ->first();

            if ($altDominio) {
                $scheme = $request->getScheme();
                $uri = $request->getRequestUri();
                return redirect()->away("{$scheme}://{$altDominio->host}{$uri}", 301);
            }

            abort(404);
        }

        $empresaAtiva = Empresa::where('id', $dominio->empresa_id)->where('status', true)->exists();
        if (!$empresaAtiva) {
            abort(404);
        }

        /** @var TenantContext $tenant */
        $tenant = app(TenantContext::class);
        $tenant->set((int) $dominio->empresa_id);
        $tenant->enforce(true);

        $request->attributes->set('site_dominio', $dominio);

        return $next($request);
    }
}
