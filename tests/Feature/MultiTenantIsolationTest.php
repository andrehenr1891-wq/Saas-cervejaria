<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Receita;
use App\Models\SiteConfig;
use App\Models\Usuario;
use App\Support\TenantCache;
use App\Support\TenantContext;
use App\Support\TenantStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_scope_isolates_models_and_prevents_cross_tenant_id_access(): void
    {
        $context = app(TenantContext::class);

        $clienteB = $context->runAs(2, function () {
            return Cliente::create([
                'razao_social' => 'Cervejaria B Cliente',
                'nome_fantasia' => 'Cliente B',
                'cpf_cnpj' => '11111111000191',
                'rua' => 'Rua B',
                'numero' => '10',
                'bairro' => 'Centro',
                'cep' => '34800-000',
                'cidade_id' => 1,
                'consumidor_final' => 1,
                'contribuinte' => 0,
            ]);
        });

        $receitaB = $context->runAs(2, function () {
            return Receita::create([
                'produto_id' => 1,
                'descricao' => 'IPA Secreta B',
                'rendimento' => 100,
                'tempo_preparo' => 60,
                'pizza' => 0,
                'pedacos' => 0,
            ]);
        });

        $context->runAs(1, function () use ($clienteB, $receitaB) {
            $this->assertNull(Cliente::find($clienteB->id));
            $this->assertNull(Receita::find($receitaB->id));
            $this->assertSame(0, Cliente::where('id', $clienteB->id)->update(['razao_social' => 'Hackeado']));
        });
    }

    public function test_strict_context_without_tenant_fails_closed(): void
    {
        $context = app(TenantContext::class);
        $context->clear();
        $context->enforce(true);

        $this->assertCount(0, SiteConfig::all());
    }

    public function test_tenant_storage_and_cache_are_isolated(): void
    {
        $context = app(TenantContext::class);

        $pathB = $context->runAs(20, fn () => TenantStorage::put('certificados', 'segredo-b', 'cert.pfx'));
        $context->runAs(20, fn () => TenantCache::put('resumo', 'dados-b', 60));

        $context->runAs(10, function () use ($pathB) {
            $this->assertFalse(TenantStorage::exists($pathB));
            $this->assertNull(TenantCache::get('resumo'));
        });
    }

    public function test_tenant_file_download_returns_404_for_other_tenant(): void
    {
        $emp1 = Empresa::create([
            'nome' => 'Cervejaria A',
            'razao_social' => 'Cervejaria A Ltda',
            'cpf_cnpj' => '11111111000111',
            'email' => 'a@teste.com',
            'status' => 1,
            'hash' => 'hash-a',
        ]);
        $usr = Usuario::withoutGlobalScopes()->create([
            'empresa_id' => $emp1->id,
            'nome' => 'User A',
            'login' => 'user_a',
            'senha' => 'hash',
            'adm' => 1,
            'ativo' => 1,
        ]);

        $context = app(TenantContext::class);
        $context->runAs(2, fn () => TenantStorage::put('logos', 'conteudo-b', 'logo-b.png'));

        $this->withSession(['user_logged' => ['id' => $usr->id, 'empresa' => $emp1->id, 'super' => 0, 'adm' => 1]])
            ->get('/tenant-files/logos/logo-b.png')
            ->assertStatus(404);
    }
}
