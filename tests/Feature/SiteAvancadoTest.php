<?php

namespace Tests\Feature;

use App\Models\Dominio;
use App\Models\Empresa;
use App\Models\Produto;
use App\Models\SiteBanner;
use App\Models\SiteConfig;
use App\Models\SiteDepoimento;
use App\Models\SiteGaleria;
use App\Models\SitePontoVenda;
use App\Models\Usuario;
use App\Support\TenantContext;
use App\Support\TenantStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SiteAvancadoTest extends TestCase
{
    use RefreshDatabase;

    private function criarTenant(string $nome, string $host): array
    {
        $empresa = Empresa::create([
            'nome' => $nome,
            'razao_social' => $nome . ' Ltda',
            'nome_fantasia' => $nome,
            'cpf_cnpj' => (string) random_int(10000000000000, 99999999999999),
            'email' => strtolower(str_replace(' ', '', $nome)) . '@teste.local',
            'telefone' => '31999999999',
            'cidade_id' => 1,
            'rua' => 'Rua A',
            'numero' => '1',
            'bairro' => 'Centro',
            'status' => 1,
            'permissao' => '[]',
            'hash' => 'hash-' . uniqid(),
        ]);

        $usuario = Usuario::withoutGlobalScopes()->create([
            'empresa_id' => $empresa->id,
            'nome' => 'Dono ' . $nome,
            'login' => 'dono_' . $empresa->id . '_' . uniqid(),
            'senha' => password_hash('Trocar@123', PASSWORD_BCRYPT),
            'adm' => true,
            'ativo' => true,
        ]);

        SiteConfig::withoutGlobalScopes()->create([
            'empresa_id' => $empresa->id,
            'slug' => 'cervejaria-' . $empresa->id,
            'titulo' => $nome,
            'modelo' => 'moderno',
            'ativo' => true,
            'config' => ['texto_inicio' => 'Bem-vindo à ' . $nome],
        ]);

        Dominio::withoutGlobalScopes()->create([
            'empresa_id' => $empresa->id,
            'host' => $host,
            'tipo' => 'proprio',
            'token_verificacao' => 'tok-' . uniqid(),
            'situacao' => 'verificado',
            'principal' => true,
            'redirecionar_www' => false,
        ]);

        return ['empresa' => $empresa, 'usuario' => $usuario];
    }

    public function test_editor_crud_banners_galerias_pdvs_e_depoimentos(): void
    {
        $a = $this->criarTenant('Cervejaria Alfa', 'www.alfa.test');
        $sess = ['id' => $a['usuario']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/site/banners', [
                '_token' => 't',
                'titulo' => 'Festival de Verão',
                'subtitulo' => 'Chope gelado no seu evento',
                'cta_texto' => 'Pedir agora',
                'cta_url' => '/orcamento',
                'imagem' => UploadedFile::fake()->image('banner.png', 1200, 500),
            ])->assertRedirect();

        $this->assertDatabaseHas('site_banners', [
            'empresa_id' => $a['empresa']->id,
            'titulo' => 'Festival de Verão',
        ]);

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/site/galerias', [
                '_token' => 't',
                'categoria' => 'evento',
                'titulo' => 'Casamento na Serra',
                'descricao' => '300L servidos',
                'imagem' => UploadedFile::fake()->image('evento.jpg', 800, 600),
            ])->assertRedirect();

        $this->assertDatabaseHas('site_galerias', [
            'empresa_id' => $a['empresa']->id,
            'categoria' => 'evento',
            'titulo' => 'Casamento na Serra',
        ]);

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/site/pontos-venda', [
                '_token' => 't',
                'nome' => 'Empório Central',
                'endereco' => 'Av. Brasil, 500',
                'cidade_uf' => 'Caeté - MG',
                'maps_url' => 'https://maps.google.com/?q=Caete',
            ])->assertRedirect();

        $this->assertDatabaseHas('site_pontos_venda', [
            'empresa_id' => $a['empresa']->id,
            'nome' => 'Empório Central',
        ]);

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/site/depoimentos', [
                '_token' => 't',
                'autor' => 'Mariana Silva',
                'tipo_evento' => 'Casamento',
                'texto' => 'Atendimento impecável!',
                'nota' => 5,
            ])->assertRedirect();

        $this->assertDatabaseHas('site_depoimentos', [
            'empresa_id' => $a['empresa']->id,
            'autor' => 'Mariana Silva',
        ]);

        $bannerId = SiteBanner::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->value('id');
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/site/banners/' . $bannerId, ['_token' => 't'])
            ->assertRedirect();

        $this->assertDatabaseMissing('site_banners', ['id' => $bannerId]);
    }

    public function test_public_site_renders_rich_sections_and_serves_tenant_media(): void
    {
        $a = $this->criarTenant('Cervejaria Beta', 'www.beta.test');

        $bannerPath = app(TenantContext::class)->runAs($a['empresa']->id, function () {
            $path = TenantStorage::put('site', UploadedFile::fake()->image('hero.png', 1000, 400));

            SiteBanner::create([
                'titulo' => 'Banner Beta Especial',
                'subtitulo' => 'Direto da fábrica',
                'imagem_path' => $path,
                'ativo' => true,
            ]);

            SiteGaleria::create([
                'categoria' => 'evento',
                'titulo' => 'Festa Corporativa Beta',
                'imagem_path' => $path,
            ]);

            SitePontoVenda::create([
                'nome' => 'Bar do Lúpulo',
                'endereco' => 'Rua das Flores, 10',
                'ativo' => true,
            ]);

            SiteDepoimento::create([
                'autor' => 'Carlos Souza',
                'texto' => 'Melhor IPA da região.',
                'nota' => 5,
                'ativo' => true,
            ]);

            Produto::create([
                'nome' => 'Beta IPA',
                'categoria_id' => 1,
                'valor_venda' => 22.50,
                'unidade_venda' => 'UN',
                'estilo' => 'American IPA',
                'abv' => 6.4,
                'ibu' => 58,
                'harmonizacao' => 'Burger artesanal',
                'destaque' => true,
                'imagem_path' => $path,
            ]);

            return $path;
        });

        $this->get('http://www.beta.test/')
            ->assertStatus(200)
            ->assertSee('Banner Beta Especial')
            ->assertSee('Beta IPA')
            ->assertSee('American IPA')
            ->assertSee('Carlos Souza');

        $this->get('http://www.beta.test/eventos')
            ->assertStatus(200)
            ->assertSee('Festa Corporativa Beta');

        $this->get('http://www.beta.test/pontos-de-venda')
            ->assertStatus(200)
            ->assertSee('Bar do Lúpulo');

        $this->get('http://www.beta.test/cervejas')
            ->assertStatus(200)
            ->assertSee('58 IBU')
            ->assertSee('Burger artesanal');

        $this->get('http://www.beta.test/midia/' . $bannerPath)
            ->assertStatus(200);
    }

    public function test_cross_tenant_isolation_on_media_and_editor_delete(): void
    {
        $a = $this->criarTenant('Tenant A', 'www.tenanta.test');
        $b = $this->criarTenant('Tenant B', 'www.tenantb.test');

        $dadosB = app(TenantContext::class)->runAs($b['empresa']->id, function () {
            $pathB = TenantStorage::put('site', UploadedFile::fake()->image('segredo-b.png', 400, 400));
            $bannerB = SiteBanner::create([
                'titulo' => 'Banner Secreto B',
                'imagem_path' => $pathB,
                'ativo' => true,
            ]);
            return ['path' => $pathB, 'banner_id' => $bannerB->id];
        });

        // Host do Tenant A não pode acessar mídia do Tenant B
        $this->get('http://www.tenanta.test/midia/' . $dadosB['path'])
            ->assertStatus(404);

        // Sessão do Tenant A não pode excluir banner do Tenant B
        $sessA = ['id' => $a['usuario']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/site/banners/' . $dadosB['banner_id'], ['_token' => 't'])
            ->assertStatus(404);

        $this->assertDatabaseHas('site_banners', ['id' => $dadosB['banner_id']]);
    }
}
