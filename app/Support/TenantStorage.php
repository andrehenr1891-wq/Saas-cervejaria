<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class TenantStorage
{
    public static function basePrefix(?int $empresaId = null): string
    {
        $id = $empresaId ?? app(TenantContext::class)->empresaId();
        if (!$id || $id <= 0) {
            throw new RuntimeException('Tenant ativo obrigatório para operações de arquivo.');
        }

        return "tenants/{$id}";
    }

    public static function put(string $folder, UploadedFile|string $content, ?string $filename = null): string
    {
        $folder = trim($folder, '/\\');
        $prefix = self::basePrefix();

        if ($content instanceof UploadedFile) {
            $ext = $content->getClientOriginalExtension();
            $name = $filename ?: (Str::uuid() . ($ext ? ".{$ext}" : ''));
            $relative = "{$folder}/{$name}";
            Storage::disk('local')->putFileAs("{$prefix}/{$folder}", $content, $name);
            return $relative;
        }

        $name = $filename ?: (string) Str::uuid();
        $relative = "{$folder}/{$name}";
        Storage::disk('local')->put("{$prefix}/{$relative}", $content);
        return $relative;
    }

    public static function exists(string $relativePath): bool
    {
        return Storage::disk('local')->exists(self::resolveKey($relativePath));
    }

    public static function get(string $relativePath): string
    {
        return Storage::disk('local')->get(self::resolveKey($relativePath));
    }

    public static function delete(string $relativePath): bool
    {
        return Storage::disk('local')->delete(self::resolveKey($relativePath));
    }

    public static function absolutePath(string $relativePath): string
    {
        return Storage::disk('local')->path(self::resolveKey($relativePath));
    }

    private static function resolveKey(string $relativePath): string
    {
        $clean = str_replace(['..', '\\'], ['', '/'], ltrim($relativePath, '/'));
        return self::basePrefix() . '/' . $clean;
    }
}
