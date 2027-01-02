<?php

namespace Tests\Feature;

use App\Models\AgendaCompromisso;
use App\Models\Dominio;
use App\Models\TenantAlerta;
use App\Services\CervejariaOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaUnificadaAlertasTest extends TestCase
{
    use RefreshDatabase;

    public function test_orcamento_site_gera_alerta_e_aparece_na_agenda_unificada_com_isolamento(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria Agenda A', 'cpf_cnpj' => '97111111000197',
            'email' => 'ag_a@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'AgA', 'dono_login' => 'ag_a', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria Agenda B', 'cpf_cnpj' => '97222222000197',
            'email' => 'ag_b@brewops.test', 'cidade_id' => 1, 'dono_nome' => 'AgB', 'dono_login' => 'ag_b', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);

        Dominio::create([
            'empresa_id' => $a['empresa']->id,
            'host' => 'agendaa.test',
            'token_verificacao' => 'tok-agenda-' . uniqid(),
            'principal' => true,
            'verificado' => true,
            'ssl_ativo' => true,
        ]);

        // Envio de orçamento pelo site público do Tenant A
        $this->withSession(['_token' => 't'])
            ->post('http://agendaa.test/orcamento', [
                '_token' => 't',
                'nome' => 'Casamento Silva',
                'email' => 'silva@evento.test',
                'telefone' => '31999991234',
                'data_evento' => now()->addDays(2)->toDateString(),
                'publico_estimado' => 120,
                'mensagem' => 'Precisamos de 200L de Pilsen.',
            ])->assertRedirect();

        $alerta = TenantAlerta::withoutGlobalScopes()->where('empresa_id', $a['empresa']->id)->where('categoria', 'pedido_site')->firstOrFail();
        $this->assertFalse($alerta->lido);

        $sessA = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];
        $sessB = ['id' => $b['usuarioDono']->id, 'empresa' => $b['empresa']->id, 'super' => 0, 'adm' => 1];

        // Aparece na Agenda Unificada e na Central de Alertas do Tenant A
        $this->withSession(['user_logged' => $sessA])
            ->get('/eventos/agenda')
            ->assertStatus(200)
            ->assertSee('Casamento Silva');

        $this->withSession(['user_logged' => $sessA])
            ->get('/gestao/alertas')
            ->assertStatus(200)
            ->assertSee('Casamento Silva');

        $this->withSession(['user_logged' => $sessA])
            ->get('/site/solicitacoes')
            ->assertStatus(200)
            ->assertSee('Casamento Silva');

        // Tenant B não vê alerta nem compromisso do Tenant A
        $this->withSession(['user_logged' => $sessB])
            ->get('/eventos/agenda')
            ->assertStatus(200)
            ->assertDontSee('Casamento Silva');

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/gestao/alertas/' . $alerta->id . '/lido', ['_token' => 't'])
            ->assertStatus(404);

        // Tenant A marca alerta como lido
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/gestao/alertas/' . $alerta->id . '/lido', ['_token' => 't'])
            ->assertRedirect();
        $this->assertTrue($alerta->fresh()->lido);

        // CRUD de AgendaCompromisso + .ICS + alerta automático de compromisso próximo
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/eventos/agenda', [
                '_token' => 't',
                'titulo' => 'Reunião Fornecedor Malte',
                'tipo' => 'geral',
                'data_hora_inicio' => now()->addHours(2)->format('Y-m-d H:i:s'),
                'prioridade' => 'alta',
                'alerta_antecedencia_horas' => 24,
            ])->assertRedirect();

        $comp = AgendaCompromisso::withoutGlobalScopes()->where('titulo', 'Reunião Fornecedor Malte')->firstOrFail();

        $this->withSession(['user_logged' => $sessA])
            ->get('/eventos/agenda/' . $comp->id . '/ics')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->delete('/eventos/agenda/' . $comp->id, ['_token' => 't'])
            ->assertStatus(404);

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/eventos/agenda/' . $comp->id . '/concluir', ['_token' => 't'])
            ->assertRedirect();
        $this->assertSame('concluido', $comp->fresh()->status);

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->delete('/eventos/agenda/' . $comp->id, ['_token' => 't'])
            ->assertRedirect();
        $this->assertNull(AgendaCompromisso::withoutGlobalScopes()->find($comp->id));
    }
}
