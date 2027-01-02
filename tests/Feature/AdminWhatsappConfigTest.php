<?php

namespace Tests\Feature;

use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminWhatsappConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_configure_and_hide_whatsapp_button(): void
    {
        DB::table('cidades')->insert(['id' => 1, 'nome' => 'Belo Horizonte', 'uf' => 'MG']);
        $onb = app(CervejariaOnboardingService::class);
        $plat = $onb->registrar([
            'razao_social' => 'LughBier Plataforma', 'cpf_cnpj' => '91000000000194',
            'email' => 'plat_wa@lughbier.test', 'cidade_id' => 1, 'dono_nome' => 'Super', 'dono_login' => 'super_wa', 'dono_senha' => 'Senh@1234',
        ]);
        $plat['empresa']->update(['eh_plataforma' => true]);

        $cli = $onb->registrar([
            'razao_social' => 'Cervejaria Comum', 'cpf_cnpj' => '33000000000133',
            'email' => 'cli_wa@lughbier.test', 'cidade_id' => 1, 'dono_nome' => 'Cli', 'dono_login' => 'cli_wa', 'dono_senha' => 'Senh@1234',
        ]);

        $sessSuper = ['id' => $plat['usuarioDono']->id, 'empresa' => $plat['empresa']->id, 'super' => 1, 'adm' => 1];
        $sessCli = ['id' => $cli['usuarioDono']->id, 'empresa' => $cli['empresa']->id, 'super' => 0, 'adm' => 1];

        // Usuário comum recebe 403
        $this->withSession(['user_logged' => $sessCli, '_token' => 't'])
            ->get('/admin/whatsapp')
            ->assertStatus(403);
        $this->withSession(['user_logged' => $sessCli, '_token' => 't'])
            ->post('/admin/configuracoes/whatsapp', ['_token' => 't', 'whatsapp_numero' => '5511999999999'])
            ->assertStatus(403);

        // Super Admin vê o menu lateral e a tela dedicada
        $this->withSession(['user_logged' => $sessSuper])
            ->get('/admin/whatsapp')
            ->assertStatus(200)
            ->assertSee('WhatsApp &amp; Contato', false)
            ->assertSee('Botão e Ícone Flutuante do WhatsApp');

        // Por padrão, botão aparece na landing page
        $this->get('/')->assertStatus(200)->assertSee('Falar no WhatsApp');

        // Super Admin altera número e oculta o botão/ícone
        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/configuracoes/whatsapp', [
                '_token' => 't',
                'whatsapp_ativo' => '0',
                'whatsapp_numero' => '5531999998888',
                'whatsapp_exibicao' => '(31) 99999-8888',
                'whatsapp_mensagem' => 'Oi LughBier!',
            ])->assertRedirect();

        $this->get('/')->assertStatus(200)->assertDontSee('Falar no WhatsApp');

        // Super Admin reativa com novo número
        $this->withSession(['user_logged' => $sessSuper, '_token' => 't'])
            ->post('/admin/configuracoes/whatsapp', [
                '_token' => 't',
                'whatsapp_ativo' => '1',
                'whatsapp_numero' => '5531999998888',
                'whatsapp_exibicao' => '(31) 99999-8888',
                'whatsapp_mensagem' => 'Oi LughBier!',
            ])->assertRedirect();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Falar no WhatsApp')
            ->assertSee('5531999998888');
    }
}