<?php

namespace Tests\Feature;

use App\Support\TenantContext;
use App\Support\TenantStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComercialVercelReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_legal_pages_are_available(): void
    {
        $this->get('/termos-de-uso')
            ->assertStatus(200)
            ->assertSee('Termos de Uso')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $this->get('/privacidade-plataforma')
            ->assertStatus(200)
            ->assertSee('Lei nº 13.709/2018');
    }

    public function test_tenant_storage_supports_s3_disk_for_vercel(): void
    {
        Storage::fake('s3');
        config(['saas.storage_disk' => 's3']);

        $relative = app(TenantContext::class)->runAs(77, function () {
            return TenantStorage::put('site', 'conteudo-svg', 'logo.svg');
        });

        Storage::disk('s3')->assertExists('tenants/77/' . $relative);

        $exists = app(TenantContext::class)->runAs(77, fn () => TenantStorage::exists($relative));
        $this->assertTrue($exists);

        // Outro tenant não enxerga o arquivo no S3
        $existsOther = app(TenantContext::class)->runAs(88, fn () => TenantStorage::exists($relative));
        $this->assertFalse($existsOther);
    }

    public function test_saas_deploy_check_command_succeeds(): void
    {
        $this->artisan('saas:deploy-check', ['--migrate' => true])
            ->assertExitCode(0);
    }

    public function test_tenant_storage_supports_vercel_blob(): void
    {
        config(['saas.storage_disk' => 'vercel_blob', 'saas.vercel_blob_token' => 'tok_test']);
        Http::fake([
            'https://blob.vercel-storage.com/tenants/12/site/logo.png' => Http::response(['url' => 'https://blob.example/tenants/12/site/logo.png'], 200),
            'https://blob.vercel-storage.com*' => Http::response([
                'blobs' => [['pathname' => 'tenants/12/site/logo.png', 'url' => 'https://blob.example/tenants/12/site/logo.png']],
            ], 200),
        ]);

        $rel = app(TenantContext::class)->runAs(12, fn () => TenantStorage::put('site', 'png-bytes', 'logo.png'));
        $this->assertSame('site/logo.png', $rel);

        $exists = app(TenantContext::class)->runAs(12, fn () => TenantStorage::exists($rel));
        $this->assertTrue($exists);
    }
}
