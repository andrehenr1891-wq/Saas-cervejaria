<?php

namespace Tests\Feature;

use App\Models\Esp32Dispositivo;
use App\Models\Plano;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutResponsivoLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_design_system_responsivo_e_telas_publicas_funcionam(): void
    {
        $dsPath = public_path('css/brewops-ds.css');
        $this->assertFileExists($dsPath);
        $css = file_get_contents($dsPath);
        $this->assertStringContainsString('640px', $css);
        $this->assertStringContainsString('1024px', $css);
        $this->assertStringContainsString('.table-wrap', $css);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('width=device-width')
            ->assertSee('Taplist Digital')
            ->assertSee('Chopeira Inteligente ESP32')
            ->assertSee('Agenda Unificada')
            ->assertSee('Site Próprio em 5 Passos')
            ->assertSee('Como Funciona na Prática');

        $plano = Plano::create([
            'nome' => 'Plano Completo Layout',
            'slug' => 'completo-layout',
            'valor' => 299.00,
            'intervalo_dias' => 30,
            'visivel' => true,
            'modo_liberacao' => 'automatico_pagamento',
        ]);

        $cli = app(CervejariaOnboardingService::class)->registrar([
            'razao_social' => 'Cervejaria Layout', 'cpf_cnpj' => '90999999000190',
            'email' => 'lay@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'Lay', 'dono_login' => 'lay_usr', 'dono_senha' => 'Senh@1234',
            'plano_id' => $plano->id,
            'plano_slug' => 'enterprise-iot',
        ]);

        Esp32Dispositivo::withoutGlobalScopes()->create([
            'empresa_id' => $cli['empresa']->id,
            'codigo_hardware' => 'ESP32-LAY-01',
            'nome' => 'Torneira Layout',
            'token_hash' => hash('sha256', 'tok_lay'),
            'pulsos_por_litro' => 450,
            'preco_por_100ml' => 3.5,
            'ativo' => true,
        ]);

        $this->get('/login')->assertStatus(200);
        $this->get('/contratar/completo-layout')->assertStatus(200);
        $this->get('/s/' . $cli['siteConfig']->slug)->assertStatus(200);
        $this->get('/s/' . $cli['siteConfig']->slug . '/taplist')->assertStatus(200);
        $this->get('/autoatendimento/ESP32-LAY-01')->assertStatus(200);

        $sess = ['id' => $cli['usuarioDono']->id, 'empresa' => $cli['empresa']->id, 'super' => 0, 'adm' => 1];
        foreach (['/gestao/indicadores', '/site/editor', '/eventos/agenda', '/tap-iot/conectar'] as $url) {
            $this->withSession(['user_logged' => $sess])
                ->get($url)
                ->assertStatus(200);
        }
    }
}
