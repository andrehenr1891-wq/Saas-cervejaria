<?php

namespace Tests\Feature;

use App\Models\Plano;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuatroPlanosComerciaisTest extends TestCase
{
    use RefreshDatabase;

    public function test_quatro_planos_padrao_permissoes_edicao_exclusao_e_landing(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Plataforma BREWOPS', 'cpf_cnpj' => '87000000000187',
            'email' => 'plat_4p@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_4p', 'dono_senha' => 'Senh@1234',
        ]);
        $admin['empresa']->eh_plataforma = true;
        $admin['empresa']->save();

        $sessSuper = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];

        // 1. Criar os 4 planos padrão via botão no /admin
        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/planos/seed-padrao', ['_token' => 't'])
            ->assertRedirect();

        $basico = Plano::where('slug', 'basico-gratuito')->firstOrFail();
        $eventos = Plano::where('slug', 'eventos')->firstOrFail();
        $completo = Plano::where('slug', 'completo')->firstOrFail();
        $enterprise = Plano::where('slug', 'enterprise-iot')->firstOrFail();

        $this->assertSame(0.0, (float) $basico->valor);
        $this->assertSame('aprovacao_admin', $basico->modo_liberacao);

        // 2. Restrições reais por plano
        $cliBasico = $onboarding->registrar([
            'razao_social' => 'Cervejaria Básica', 'cpf_cnpj' => '87111111000187',
            'email' => 'b4p@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'B', 'dono_login' => 'b4p_usr', 'dono_senha' => 'Senh@1234',
            'plano_id' => $basico->id,
        ]);
        $sessBas = ['id' => $cliBasico['usuarioDono']->id, 'empresa' => $cliBasico['empresa']->id, 'super' => 0, 'adm' => 1];

        $this->withSession(['user_logged' => $sessBas])->get('/site/editor')->assertStatus(200);
        $this->withSession(['user_logged' => $sessBas])->get('/taplist')->assertStatus(200);
        $this->withSession(['user_logged' => $sessBas])->get('/eventos/painel')->assertStatus(403);
        $this->withSession(['user_logged' => $sessBas])->get('/producao/painel')->assertStatus(403);
        $this->withSession(['user_logged' => $sessBas])->get('/tap-iot')->assertStatus(403);

        $cliEnt = $onboarding->registrar([
            'razao_social' => 'Cervejaria Enterprise', 'cpf_cnpj' => '87222222000187',
            'email' => 'e4p@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'E', 'dono_login' => 'e4p_usr', 'dono_senha' => 'Senh@1234',
            'plano_id' => $enterprise->id,
        ]);
        $sessEnt = ['id' => $cliEnt['usuarioDono']->id, 'empresa' => $cliEnt['empresa']->id, 'super' => 0, 'adm' => 1];
        $this->withSession(['user_logged' => $sessEnt])->get('/tap-iot')->assertStatus(200);
        $this->withSession(['user_logged' => $sessEnt])->get('/producao/painel')->assertStatus(200);

        // 3. Super Admin edita e exclui plano livremente
        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->put('/admin/planos/' . $eventos->id, [
                '_token' => 't',
                'nome' => 'Eventos Plus',
                'valor' => 179.90,
                'intervalo_dias' => 30,
                'modulos_presentes' => '1',
                'modulos' => ['site_publico' => '1', 'eventos_barris' => '1'],
            ])->assertRedirect();
        $this->assertSame('Eventos Plus', $eventos->fresh()->nome);
        $this->assertSame(179.90, (float) $eventos->fresh()->valor);

        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->delete('/admin/planos/' . $completo->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(Plano::find($completo->id));

        // 4. Landing Page exibe os planos ativos
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Básico Gratuito')
            ->assertSee('Eventos Plus')
            ->assertSee('Enterprise IoT');
    }
}
