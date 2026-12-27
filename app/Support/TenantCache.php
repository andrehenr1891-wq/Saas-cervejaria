<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use RuntimeException;

class TenantCache
{
    public static function key(string $key, ?int $empresaId = null): string
    {
        $id = $empresaId ?? app(TenantContext::class)->empresaId();
        if (!$id || $id <= 0) {
            throw new RuntimeException('Tenant ativo obrigatório para operações de cache.');
        }

        return "tenant:{$id}:{$key}";
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::get(self::key($key), $default);
    }

    public static function put(string $key, mixed $value, int|\DateInterval $ttl): bool
    {
        return Cache::put(self::key($key), $value, $ttl);
    }

    public static function remember(string $key, int|\DateInterval $ttl, callable $callback): mixed
    {
        return Cache::remember(self::key($key), $ttl, $callback);
    }

    public static function forget(string $key): bool
    {
        return Cache::forget(self::key($key));
    }
}
