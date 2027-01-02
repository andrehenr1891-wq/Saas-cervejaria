<?php

use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\Esp32DeviceAuth;
use App\Http\Middleware\RelativeLocalRedirect;
use App\Http\Middleware\ResolveTenantByHost;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\VerificaEmpresa;
use App\Http\Middleware\VerificaFiscalValidado;
use App\Http\Middleware\VerificaPermissaoModulo;
use App\Http\Middleware\VerificaPlanoRecurso;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            RelativeLocalRedirect::class,
            SecurityHeadersMiddleware::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'webhooks/billing/*',
            'webhooks/whatsapp/*',
            'api/v1/*',
            'api/iot/*',
        ]);
        $middleware->alias([
            'apiToken' => ApiTokenAuth::class,
            'esp32Device' => Esp32DeviceAuth::class,
            'verificaEmpresa' => VerificaEmpresa::class,
            'resolveTenantHost' => ResolveTenantByHost::class,
            'planoRecurso' => VerificaPlanoRecurso::class,
            'fiscalValidado' => VerificaFiscalValidado::class,
            'permissao' => VerificaPermissaoModulo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->report(function (\Throwable $e) {
            error_log('[BREWOPS 500] ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        });
    })->create();

if (getenv('VERCEL') || is_dir('/var/task')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
