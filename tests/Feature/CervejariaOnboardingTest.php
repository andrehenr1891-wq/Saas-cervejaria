<?php

namespace Tests\Feature;

use App\Models\PerfilAcesso;
use App\Models\Plano;
use App\Models\SiteConfig;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CervejariaOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_brewery_owner_profiles_plan_and_initial_site_in_single_flow(): void
    {
        $plano = Plano::create([
            'nome' => 'Eventos',
            'valor' => 0,
            'maximo_clientes' => 100,
            'maximo_produtos' => 100,
            'maximo_fornecedores' => 100,
            'maximo_nfes' => 100,
            'maximo_nfces' => 100,
            'maximo_cte' => 0,
            'maximo_mdfe' => 0,
            'maximo_evento' => 100,
            'maximo_usuario' => 10,
            'delivery' => 0,
            'perfil_id' => 1,
            'descricao' => 'Plano Eventos',
            'img' => '',
            'intervalo_dias' => 30,
            'visivel' => 1,
            'maximo_usuario_simultaneo' => 5,
            'armazenamento' => 1000,
            'api_sieg' => 0,
        ]);

        $service = app(CervejariaOnboardingService::class);
        $res = $service->registrar([
            'razao_social' => 'Cervejaria Piloto Ltda',
            'nome_fantasia' => 'Cervejaria Piloto',
            'cpf_cnpj' => '12.345.678/0001-90',
            'email' => 'contato@piloto.test',
            'cidade_id' => 1,
            'dono_nome' => 'Dono Piloto',
            'dono_login' => 'dono_piloto',
            'dono_senha' => 'Senh@Forte123',
            'plano_id' => $plano->id,
            'plano_slug' => 'eventos',
        ]);

        $this->assertNotNull($res['empresa']->id);
        $this->assertNotSame(md5('Senh@Forte123'), $res['usuarioDono']->senha);
        $this->assertSame(6, PerfilAcesso::withoutGlobalScopes()->where('empresa_id', $res['empresa']->id)->count());
        $this->assertSame('cervejaria-piloto', SiteConfig::withoutGlobalScopes()->where('empresa_id', $res['empresa']->id)->value('slug'));
    }
}
