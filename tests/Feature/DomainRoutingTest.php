<?php

namespace Tests\Feature;

use App\Models\Dominio;
use App\Models\Empresa;
use App\Models\SiteConfig;
use App\Models\SiteSolicitacao;
use App\Services\DnsVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainRoutingTest extends TestCase
{
    use RefreshDatabase;

    private function criarTenantComDominio(string $host, string $situacao = 'verificado', bool $redirecionarWww = true): array
    {
        $empresa = Empresa::create([
            'nome' => 'Cervejaria Teste',
            'razao_social' => 'Cervejaria Teste Ltda',
            'nome_fantasia' => 'Cervejaria Teste',
            'cpf_cnpj' => '12345678000190',
            'email' => 'teste@cervejaria.test',
            'telefone' => '31999999999',
            'cidade_id' => 1,
            'rua' => 'Rua A',
            'numero' => '1',
            'bairro' => 'Centro',
            'status' => 1,
            'permissao' => '[]',
            'hash' => 'hash-' . uniqid(),
        ]);

        SiteConfig::withoutGlobalScopes()->create([
            'empresa_id' => $empresa->id,
            'slug' => 'cervejaria-' . $empresa->id,
            'titulo' => 'Cervejaria Teste',
            'modelo' => 'artesanal',
            'ativo' => true,
            'config' => ['texto_inicio' => 'Bem-vindo'],
        ]);

        $dominio = Dominio::withoutGlobalScopes()->create([
            'empresa_id' => $empresa->id,
            'host' => $host,
            'tipo' => 'proprio',
            'token_verificacao' => 'token-dns-123',
            'situacao' => $situacao,
            'principal' => true,
            'redirecionar_www' => $redirecionarWww,
        ]);

        return [$empresa, $dominio];
    }

    public function test_unknown_host_returns_404(): void
    {
        $this->get('http://desconhecido.example.com/')->assertStatus(404);
        $this->get('http://desconhecido.example.com/sobre')->assertStatus(404);
    }

    public function test_platform_domain_lughbier_renders_landing_page(): void
    {
        config(['saas.dominio_plataforma' => 'lughbier.com.br']);

        $this->get('http://www.lughbier.com.br/')
            ->assertStatus(200)
            ->assertSee('LughBier');

        $this->get('http://lughbier.com.br/')
            ->assertStatus(200)
            ->assertSee('LughBier');
    }

    public function test_verified_host_renders_public_pages_and_seo(): void
    {
        $this->criarTenantComDominio('www.cervejariapiloto.com.br', 'verificado');

        $this->get('http://www.cervejariapiloto.com.br/')
            ->assertStatus(200)
            ->assertSee('Cervejaria Teste')
            ->assertSee('Beba com moderação');

        $this->get('http://www.cervejariapiloto.com.br/robots.txt')->assertStatus(200);
        $this->get('http://www.cervejariapiloto.com.br/sitemap.xml')->assertStatus(200);
    }

    public function test_redirects_between_root_and_www(): void
    {
        $this->criarTenantComDominio('www.cervejariapiloto.com.br', 'verificado', true);

        $this->get('http://cervejariapiloto.com.br/sobre')
            ->assertStatus(301)
            ->assertRedirect('http://www.cervejariapiloto.com.br/sobre');
    }

    public function test_caddy_ask_authorizes_only_verified_active_domains(): void
    {
        $this->criarTenantComDominio('www.ativa.com.br', 'verificado');
        $this->criarTenantComDominio('www.pendente.com.br', 'pendente');

        $this->get('/internal/caddy/ask?domain=www.ativa.com.br')->assertStatus(200);
        $this->get('/internal/caddy/ask?domain=www.pendente.com.br')->assertStatus(404);
        $this->get('/internal/caddy/ask?domain=naoexiste.com.br')->assertStatus(404);
    }

    public function test_dns_verification_marks_domain_as_verified(): void
    {
        [, $dominio] = $this->criarTenantComDominio('www.meudominio.com.br', 'pendente');

        $dns = new DnsVerificationService();
        $ok = $dns->verificar($dominio, fn () => [['txt' => 'token-dns-123']]);

        $this->assertTrue($ok);
        $this->assertSame('verificado', $dominio->fresh()->situacao);
    }

    public function test_public_budget_request_saves_under_host_tenant(): void
    {
        [$empresa] = $this->criarTenantComDominio('www.cervejariapiloto.com.br', 'verificado');

        $this->withSession(['_token' => 'test-csrf'])
            ->post('http://www.cervejariapiloto.com.br/orcamento', [
                '_token' => 'test-csrf',
                'nome' => 'Organizador Evento',
                'email' => 'evento@teste.com',
                'telefone' => '31988887777',
                'mensagem' => 'Quero 3 barris de 50L.',
            ])->assertRedirect();

        $this->assertDatabaseHas('site_solicitacoes', [
            'empresa_id' => $empresa->id,
            'tipo' => 'orcamento',
            'email' => 'evento@teste.com',
        ]);
    }
}
