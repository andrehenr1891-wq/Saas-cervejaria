<?php

namespace Tests\Feature;

use App\Models\Plano;
use App\Models\SaasAdminAlerta;
use App\Models\SaasChatConversa;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminChatAlertasTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): array
    {
        DB::table('cidades')->insert(['id' => 1, 'nome' => 'Belo Horizonte', 'uf' => 'MG']);
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\PlanosPadraoSeeder']);

        $onb = app(CervejariaOnboardingService::class);
        $plat = $onb->registrar([
            'razao_social' => 'LughBier Plataforma',
            'cpf_cnpj' => '91000000000192',
            'email' => 'plat_chat@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Super',
            'dono_login' => 'super_chat',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);
        $plat['empresa']->update(['eh_plataforma' => true]);

        $cli = $onb->registrar([
            'razao_social' => 'Cervejaria Comum',
            'cpf_cnpj' => '22000000000122',
            'email' => 'cli_chat@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Cli',
            'dono_login' => 'cli_chat',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);

        return ['plat' => $plat, 'cli' => $cli];
    }

    public function test_demo_and_free_plan_requests_create_admin_chat_and_alert(): void
    {
        $base = $this->seedBase();

        $this->withSession(['_token' => 't'])
            ->post('/leads/capturar', [
                '_token' => 't',
                'nome_cervejaria' => 'Cervejaria Serra',
                'responsavel' => 'Lucas',
                'whatsapp' => '31999990000',
                'email' => 'lucas@serra.com.br',
                'cidade_uf' => 'BH/MG',
                'volume_mensal' => '4000L',
            ])
            ->assertRedirect();

        $this->withSession(['_token' => 't'])
            ->post('/contratar/basico-gratuito', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Vale Ltda',
                'nome_fantasia' => 'Vale Bier',
                'cpf_cnpj' => '33445566000177',
                'email' => 'contato@valebier.com.br',
                'whatsapp' => '31988887777',
                'cidade_uf' => 'Caeté/MG',
            ])
            ->assertRedirect();

        $this->assertSame(2, SaasChatConversa::count());
        $this->assertSame(2, SaasAdminAlerta::where('lido', false)->count());

        $cliSess = ['id' => $base['cli']['usuarioDono']->id, 'empresa' => $base['cli']['empresa']->id, 'super' => false];
        $this->withSession(['user_logged' => $cliSess])->get('/admin/chat')->assertStatus(403);

        $superSess = ['id' => $base['plat']['usuarioDono']->id, 'empresa' => $base['plat']['empresa']->id, 'super' => true, 'nome' => 'Super'];
        $this->withSession(['user_logged' => $superSess])
            ->get('/admin/chat')
            ->assertStatus(200)
            ->assertSee('Cervejaria Serra')
            ->assertSee('Vale Bier');

        $conv = SaasChatConversa::first();
        $this->withSession(['user_logged' => $superSess, '_token' => 't'])
            ->post('/admin/chat/' . $conv->id . '/responder', ['_token' => 't', 'mensagem' => 'Olá, vamos agendar!'])
            ->assertRedirect();

        $this->assertDatabaseHas('saas_chat_mensagens', [
            'conversa_id' => $conv->id,
            'remetente_tipo' => 'admin',
            'mensagem' => 'Olá, vamos agendar!',
        ]);
    }
}