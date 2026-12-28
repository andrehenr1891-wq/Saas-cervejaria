<?php

namespace App\Http\Middleware;

use App\Models\Esp32Dispositivo;
use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

class Esp32DeviceAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) $request->header('X-Device-Token', '');
        if ($token === '') {
            return response()->json(['erro' => 'Token do dispositivo ausente.'], 401);
        }

        $hash = hash('sha256', $token);
        $dispositivo = Esp32Dispositivo::withoutGlobalScope(TenantScope::class)
            ->where('token_hash', $hash)
            ->where('ativo', true)
            ->first();

        if (!$dispositivo) {
            return response()->json(['erro' => 'Dispositivo não autorizado.'], 401);
        }

        $request->attributes->set('esp32_dispositivo', $dispositivo);

        return app(TenantContext::class)->runAs((int) $dispositivo->empresa_id, function () use ($request, $next) {
            return $next($request);
        });
    }
}
