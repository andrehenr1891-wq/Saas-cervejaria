<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class TenantStorage
{
    public static function disk(): string
    {
        return (string) config('saas.storage_disk', 'local');
    }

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

            if (self::disk() === 'vercel_blob') {
                self::blobPut("{$prefix}/{$relative}", file_get_contents($content->getRealPath()), $content->getMimeType() ?: 'application/octet-stream');
                return $relative;
            }

            Storage::disk(self::disk())->putFileAs("{$prefix}/{$folder}", $content, $name);
            return $relative;
        }

        $name = $filename ?: (string) Str::uuid();
        $relative = "{$folder}/{$name}";

        if (self::disk() === 'vercel_blob') {
            self::blobPut("{$prefix}/{$relative}", $content, 'application/octet-stream');
            return $relative;
        }

        Storage::disk(self::disk())->put("{$prefix}/{$relative}", $content);
        return $relative;
    }

    public static function exists(string $relativePath): bool
    {
        $key = self::resolveKey($relativePath);
        if (self::disk() === 'vercel_blob') {
            return self::blobFindUrl($key) !== null;
        }

        return Storage::disk(self::disk())->exists($key);
    }

    public static function get(string $relativePath): string
    {
        $key = self::resolveKey($relativePath);
        if (self::disk() === 'vercel_blob') {
            $url = self::blobFindUrl($key);
            if (!$url) {
                throw new RuntimeException('Arquivo não encontrado no Vercel Blob.');
            }
            return (string) Http::withToken(self::blobToken())->get($url)->body();
        }

        return Storage::disk(self::disk())->get($key);
    }

    public static function delete(string $relativePath): bool
    {
        $key = self::resolveKey($relativePath);
        if (self::disk() === 'vercel_blob') {
            $url = self::blobFindUrl($key);
            if (!$url) {
                return false;
            }
            $resp = Http::withToken(self::blobToken())->post('https://blob.vercel-storage.com/delete', ['urls' => [$url]]);
            return $resp->successful();
        }

        return Storage::disk(self::disk())->delete($key);
    }

    public static function absolutePath(string $relativePath): string
    {
        return Storage::disk(self::disk())->path(self::resolveKey($relativePath));
    }

    public static function response(string $relativePath)
    {
        $disk = self::disk();
        $key = self::resolveKey($relativePath);

        if ($disk === 'local') {
            return response()->file(self::absolutePath($relativePath));
        }

        if ($disk === 'vercel_blob') {
            $url = self::blobFindUrl($key);
            if (!$url) {
                abort(404);
            }
            $resp = Http::withToken(self::blobToken())->get($url);
            if (!$resp->successful()) {
                abort(404);
            }
            return response($resp->body(), 200, [
                'Content-Type' => $resp->header('Content-Type') ?: 'application/octet-stream',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        return Storage::disk($disk)->response($key);
    }

    private static function resolveKey(string $relativePath): string
    {
        $clean = ltrim(str_replace('..', '', $relativePath), '/\\');
        return self::basePrefix() . '/' . $clean;
    }

    private static function blobToken(): string
    {
        $token = (string) config('saas.vercel_blob_token', '');
        if ($token === '') {
            throw new RuntimeException('BLOB_READ_WRITE_TOKEN não configurado.');
        }
        return $token;
    }

    private static function blobPut(string $pathname, string $bytes, string $contentType): void
    {
        $resp = Http::withToken(self::blobToken())
            ->withHeaders([
                'x-api-version' => '7',
                'x-add-random-suffix' => '0',
                'content-type' => $contentType,
            ])
            ->withBody($bytes, $contentType)
            ->put('https://blob.vercel-storage.com/' . ltrim($pathname, '/'));

        if (!$resp->successful()) {
            throw new RuntimeException('Falha ao gravar arquivo no Vercel Blob: HTTP ' . $resp->status());
        }
    }

    private static function blobFindUrl(string $pathname): ?string
    {
        $resp = Http::withToken(self::blobToken())->get('https://blob.vercel-storage.com', [
            'prefix' => ltrim($pathname, '/'),
            'limit' => 1,
        ]);
        if (!$resp->successful()) {
            return null;
        }
        $blobs = $resp->json('blobs', []);
        foreach ($blobs as $blob) {
            if (($blob['pathname'] ?? '') === ltrim($pathname, '/')) {
                return $blob['url'] ?? null;
            }
        }
        return null;
    }
}
