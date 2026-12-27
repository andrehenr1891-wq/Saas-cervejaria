<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Services\CervejariaOnboardingService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PainelCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_delete_own_client_but_not_other_tenants_client(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $a = $onboarding->registrar([
            'razao_social' => 'Cervejaria A', 'cpf_cnpj' => '11111111000111',
            'email' => 'a@t.com', 'cidade_id' => 1, 'dono_nome' => 'A', 'dono_login' => 'dono_a', 'dono_senha' => 'Senh@1234',
        ]);
        $b = $onboarding->registrar([
            'razao_social' => 'Cervejaria B', 'cpf_cnpj' => '22222222000122',
            'email' => 'b@t.com', 'cidade_id' => 1, 'dono_nome' => 'B', 'dono_login' => 'dono_b', 'dono_senha' => 'Senh@1234',
        ]);

        $clienteA = app(TenantContext::class)->runAs($a['empresa']->id, fn () => Cliente::create([
            'razao_social' => 'Cliente A', 'cidade_id' => 1, 'consumidor_final' => 1, 'contribuinte' => 0,
        ]));
        $clienteB = app(TenantContext::class)->runAs($b['empresa']->id, fn () => Cliente::create([
            'razao_social' => 'Cliente B', 'cidade_id' => 1, 'consumidor_final' => 1, 'contribuinte' => 0,
        ]));

        $sess = ['id' => $a['usuarioDono']->id, 'empresa' => $a['empresa']->id, 'super' => 0, 'adm' => 1];

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/clientes/painel/' . $clienteB->id, ['_token' => 't'])
            ->assertStatus(404);

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/clientes/painel/' . $clienteA->id, ['_token' => 't'])
            ->assertRedirect();

        $this->assertNull(Cliente::withoutGlobalScopes()->find($clienteA->id));
        $this->assertNotNull(Cliente::withoutGlobalScopes()->find($clienteB->id));
    }

    public function test_super_admin_can_delete_other_brewery(): void
    {
        $onboarding = app(CervejariaOnboardingService::class);
        $admin = $onboarding->registrar([
            'razao_social' => 'Matriz Admin', 'cpf_cnpj' => '33333333000133',
            'email' => 'm@t.com', 'cidade_id' => 1, 'dono_nome' => 'Admin', 'dono_login' => 'super_adm', 'dono_senha' => 'Senh@1234',
        ]);
        $alvo = $onboarding->registrar([
            'razao_social' => 'Cervejaria Alvo', 'cpf_cnpj' => '44444444000144',
            'email' => 'alvo@t.com', 'cidade_id' => 1, 'dono_nome' => 'Alvo', 'dono_login' => 'alvo_usr', 'dono_senha' => 'Senh@1234',
        ]);

        $sess = ['id' => $admin['usuarioDono']->id, 'empresa' => $admin['empresa']->id, 'super' => 1, 'adm' => 1];

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->delete('/admin/cervejarias/' . $alvo['empresa']->id, ['_token' => 't'])
            ->assertRedirect();

        $this->assertNull(Empresa::find($alvo['empresa']->id));
        $this->assertNull(Usuario::withoutGlobalScopes()->find($alvo['usuarioDono']->id));
    }
}
