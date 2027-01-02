<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Plano;
use App\Models\SaasPedidoAdesao;
use App\Models\Scopes\TenantScope;
use App\Models\Usuario;
use App\Models\UsuarioAcesso;
use App\Services\CervejariaOnboardingService;
use App\Services\PasswordService;
use Database\Seeders\PlanosPadraoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): array
    {
        DB::table('cidades')->insert(['id' => 1, 'nome' => 'Belo Horizonte', 'uf' => 'MG']);
        $this->seed(PlanosPadraoSeeder::class);

        $onb = app(CervejariaOnboardingService::class);
        $plat = $onb->registrar([
            'razao_social' => 'LughBier Plataforma',
            'cpf_cnpj' => '99000000000199',
            'email' => 'plat_sec@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Super',
            'dono_login' => 'super_sec',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
            'troca_senha_obrigatoria' => false,
        ]);
        $plat['empresa']->update(['eh_plataforma' => true]);

        return [
            'super' => $plat['usuarioDono'],
            'sessSuper' => [
                'id' => $plat['usuarioDono']->id,
                'empresa' => $plat['empresa']->id,
                'super' => 1,
                'adm' => 1,
            ],
        ];
    }

    public function test_plano_basico_criado_pelo_superadmin_exige_troca_de_senha_no_primeiro_login(): void
    {
        $base = $this->seedBase();

        $this->withSession(['user_logged' => $base['sessSuper'], '_token' => 't'])
            ->post('/admin/cervejarias', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Basica LTDA',
                'nome_fantasia' => 'Basica Bier',
                'cpf_cnpj' => '11122233000144',
                'email' => 'basica@lughbier.test',
                'dono_nome' => 'Dono Basico',
                'dono_login' => 'dono_basico',
                'dono_senha' => 'Temp@1234',
                'plano_slug' => 'basico-gratuito',
            ])
            ->assertRedirect();

        $usr = Usuario::withoutGlobalScope(TenantScope::class)->where('login', 'dono_basico')->firstOrFail();
        $this->assertTrue((bool) $usr->troca_senha_obrigatoria);

        // Primeiro login redireciona para troca obrigatória
        $this->post('/login/request', [
            '_token' => 't',
            'login' => 'dono_basico',
            'senha' => 'Temp@1234',
        ])->assertRedirect('/auth/trocar-senha');

        // Tentativa de acessar módulo antes da troca é bloqueada e redirecionada
        $this->get('/produtos/painel')->assertRedirect('/auth/trocar-senha');

        // Tentativa de reutilizar a mesma senha temporária é rejeitada
        $this->post('/auth/trocar-senha', [
            '_token' => 't',
            'nova_senha' => 'Temp@1234',
            'nova_senha_confirmation' => 'Temp@1234',
        ])->assertSessionHasErrors('nova_senha');

        // Troca para nova senha forte libera o acesso
        $this->post('/auth/trocar-senha', [
            '_token' => 't',
            'nova_senha' => 'NovaSenha@2027',
            'nova_senha_confirmation' => 'NovaSenha@2027',
        ])->assertRedirect('/gestao/indicadores');

        $usr->refresh();
        $this->assertFalse((bool) $usr->troca_senha_obrigatoria);
        $this->assertDatabaseHas('audit_logs', [
            'acao' => 'senha_obrigatoria_alterada',
            'usuario_id' => $usr->id,
        ]);
    }

    public function test_planos_eventos_completo_e_enterprise_iot_permitem_autocadastro_sem_troca_obrigatoria(): void
    {
        $this->seedBase();

        foreach (['eventos', 'completo', 'enterprise-iot'] as $idx => $slug) {
            $plano = Plano::where('slug', $slug)->firstOrFail();
            $token = Str::random(40);
            SaasPedidoAdesao::create([
                'plano_id' => $plano->id,
                'razao_social' => "Cervejaria {$slug} LTDA",
                'nome_fantasia' => "Bier {$slug}",
                'cpf_cnpj' => "22000000000{$idx}99",
                'email' => "contato_{$slug}@lughbier.test",
                'whatsapp' => '3199999000' . $idx,
                'valor_final' => $plano->valor,
                'ciclo_meses' => 1,
                'status' => 'pagamento_confirmado',
                'token_ativacao' => $token,
            ]);

            $login = 'owner_' . str_replace('-', '_', $slug);
            $this->post("/ativar-conta/{$token}", [
                '_token' => 't',
                'dono_nome' => "Responsavel {$slug}",
                'login' => $login,
                'senha' => 'MinhaSenha@2027',
                'senha_confirmation' => 'MinhaSenha@2027',
            ])->assertRedirect('/login');

            $usr = Usuario::withoutGlobalScope(TenantScope::class)->where('login', $login)->firstOrFail();
            $this->assertFalse((bool) $usr->troca_senha_obrigatoria);

            // Login vai direto ao painel sem exigir troca obrigatória
            $this->post('/login/request', [
                '_token' => 't',
                'login' => $login,
                'senha' => 'MinhaSenha@2027',
            ])->assertRedirect('/gestao/indicadores');
        }
    }

    public function test_rbac_financeiro_revogacao_sessao_e_bloqueio_de_plano(): void
    {
        $this->seedBase();
        $planoBasico = Plano::where('slug', 'basico-gratuito')->firstOrFail();
        $planoCompleto = Plano::where('slug', 'completo')->firstOrFail();

        $onb = app(CervejariaOnboardingService::class);
        $empComp = $onb->registrar([
            'razao_social' => 'Cervejaria Completo',
            'cpf_cnpj' => '44000000000144',
            'email' => 'comp@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Dono Comp',
            'dono_login' => 'dono_comp',
            'dono_senha' => 'Senh@1234',
            'plano_id' => $planoCompleto->id,
            'plano_slug' => 'completo',
            'troca_senha_obrigatoria' => false,
        ]);

        // Usuário operacional sem permissão financeira (perfil produção, adm=0)
        $opProd = Usuario::withoutGlobalScopes()->create([
            'empresa_id' => $empComp['empresa']->id,
            'nome' => 'Mestre Cervejeiro',
            'login' => 'op_producao',
            'email' => 'prod@lughbier.test',
            'senha' => PasswordService::hash('Senh@1234'),
            'adm' => 0,
            'ativo' => 1,
            'troca_senha_obrigatoria' => false,
            'permissao' => json_encode(['/produtos', '/estoque', '/apontamentoProducao']),
        ]);

        // Sem permissão financeira recebe 403 em /financeiro/painel e /admin
        $this->withSession([
            'user_logged' => [
                'id' => $opProd->id,
                'empresa' => $empComp['empresa']->id,
                'adm' => 0,
                'super' => 0,
            ],
        ])->get('/financeiro/painel')->assertStatus(403);

        $this->withSession([
            'user_logged' => [
                'id' => $opProd->id,
                'empresa' => $empComp['empresa']->id,
                'adm' => 0,
                'super' => 0,
            ],
        ])->get('/admin')->assertStatus(403);

        // Sessão revogada é bloqueada
        $hash = Str::random(24);
        UsuarioAcesso::create([
            'empresa_id' => $empComp['empresa']->id,
            'usuario_id' => $opProd->id,
            'hash' => $hash,
            'status' => 1,
        ]);
        $this->withSession([
            'user_logged' => [
                'id' => $opProd->id,
                'empresa' => $empComp['empresa']->id,
                'adm' => 0,
                'super' => 0,
                'hash' => $hash,
            ],
        ])->get('/produtos/painel')->assertRedirect('/login');

        // Manipulação de plano: cervejaria no Plano Básico não acessa IoT (/tap-iot)
        $empBasica = $onb->registrar([
            'razao_social' => 'Cervejaria Basica',
            'cpf_cnpj' => '55000000000155',
            'email' => 'bas2@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Dono Bas2',
            'dono_login' => 'dono_bas2',
            'dono_senha' => 'Senh@1234',
            'plano_id' => $planoBasico->id,
            'plano_slug' => 'basico-gratuito',
            'troca_senha_obrigatoria' => false,
        ]);
        $this->withSession([
            'user_logged' => [
                'id' => $empBasica['usuarioDono']->id,
                'empresa' => $empBasica['empresa']->id,
                'adm' => 1,
                'super' => 0,
            ],
        ])->get('/tap-iot')->assertStatus(403);

        // Endpoint IoT sem token rejeita (401)
        $this->getJson('/api/iot/v1/status')->assertStatus(401);
    }
}
