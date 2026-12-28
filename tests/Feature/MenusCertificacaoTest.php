<?php

namespace Tests\Feature;

use App\Models\Plano;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenusCertificacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_todos_os_menus_super_admin_cervejaria_e_publicos_retornam_200(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Plataforma BREWOPS', 'cpf_cnpj' => '95000000000195',
            'email' => 'plat_menus@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_menus', 'dono_senha' => 'Senh@1234',
        ]);
        $admin['empresa']->eh_plataforma = true;
        $admin['empresa']->save();

        $plano = Plano::create([
            'nome' => 'Plano Completo Menus',
            'slug' => 'completo-menus',
            'valor' => 299.00,
            'intervalo_dias' => 30,
            'visivel' => true,
            'modo_liberacao' => 'automatico_pagamento',
        ]);

        $cervejaria = $onboarding->registrar([
            'razao_social' => 'Cervejaria Certificada', 'cpf_cnpj' => '95111111000195',
            'email' => 'cert@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Dono', 'dono_login' => 'dono_menus', 'dono_senha' => 'Senh@1234',
            'plano_id' => $plano->id,
            'plano_slug' => 'completo',
        ]);

        $sessSuper = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];
        $sessTenant = ['id' => $cervejaria['usuarioDono']->id, 'empresa' => $cervejaria['empresa']->id, 'super' => 0, 'adm' => 1];

        // 1. Fluxos Públicos
        foreach (['/', '/login', '/termos-de-uso', '/privacidade-plataforma', '/contratar/completo-menus', '/s/' . $cervejaria['siteConfig']->slug, '/s/' . $cervejaria['siteConfig']->slug . '/taplist'] as $url) {
            $this->get($url)->assertStatus(200);
        }

        // 2. Menus do Super Admin
        foreach (['/admin', '/admin/solicitacoes', '/admin/financeiro', '/admin/marketing', '/admin/iot-hardware'] as $url) {
            $this->withSession(['user_logged' => $sessSuper])
                ->get($url)
                ->assertStatus(200);
        }

        // 3. Menus do Painel da Cervejaria
        $menusTenant = [
            '/gestao/indicadores',
            '/gestao/alertas',
            '/producao/painel',
            '/producao/insumos',
            '/producao/precificacao',
            '/produtos/painel',
            '/eventos/painel',
            '/eventos/agenda',
            '/eventos/entregas',
            '/taplist',
            '/tap-iot',
            '/tap-iot/conectar',
            '/tap-iot/montagem',
            '/clientes/painel',
            '/clientes/crm',
            '/revendedores/painel',
            '/financeiro/painel',
            '/site/editor',
            '/site/solicitacoes',
            '/dominios/painel',
            '/equipe/painel',
            '/perfil',
        ];

        foreach ($menusTenant as $url) {
            $this->withSession(['user_logged' => $sessTenant])
                ->get($url)
                ->assertStatus(200);
        }
    }
}
