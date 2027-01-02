<?php

namespace Tests\Feature;

use App\Models\Dominio;
use App\Models\SiteConfig;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteEditorCompletoTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_editor_preview_publicacao_e_dominios_funcionam_com_isolamento(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria Editor A', 'cpf_cnpj' => '94111111000194',
            'email' => 'ed_a@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'EdA', 'dono_login' => 'ed_a', 'dono_senha' => 'Senh@1234',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria Editor B', 'cpf_cnpj' => '94222222000194',
            'email' => 'ed_b@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'EdB', 'dono_login' => 'ed_b', 'dono_senha' => 'Senh@1234',
        ]);

        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $sessB = ['id' => $b['usuarioDono']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1];

        $this->withSession(['user_logged' => $sessA])
            ->get('/site/editor')
            ->assertStatus(200)
            ->assertSee('Checklist de Publicação');

        $this->withSession(['user_logged' => $sessA])
            ->get('/dominios/painel')
            ->assertStatus(200);

        $slugA = $a['siteConfig']->slug;

        // Publicar / Despublicar site
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/site/editor/publicar', ['_token' => 't'])
            ->assertRedirect();
        $this->assertFalse((bool) $a['siteConfig']->fresh()->ativo);

        // Visitante externo recebe 404 quando site está em rascunho
        $this->flushSession();
        $this->get('/s/' . $slugA)->assertStatus(404);

        // Publica novamente e visitante acessa HTTP 200
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/site/editor/publicar', ['_token' => 't'])
            ->assertRedirect();
        $this->assertTrue((bool) $a['siteConfig']->fresh()->ativo);

        $this->get('/s/' . $slugA)
            ->assertStatus(200)
            ->assertSee('Cervejaria Editor A');

        // Domínio criado no fluxo e isolado entre tenants
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/dominios', ['_token' => 't', 'host' => 'www.cervejariaa.com.br'])
            ->assertRedirect();

        $domA = Dominio::withoutGlobalScopes()->where('host', 'www.cervejariaa.com.br')->firstOrFail();

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/dominios/' . $domA->id, ['_token' => 't'])
            ->assertStatus(404);
    }
}
