<?php

namespace Tests\Feature;

use App\Models\Assinatura;
use App\Models\Plano;
use App\Models\PlanoEmpresa;
use App\Models\SaasConfig;
use App\Models\SaasLead;
use App\Models\SaasPedidoAdesao;
use App\Models\SaasWhatsappDisparo;
use App\Services\CervejariaOnboardingService;
use App\Services\WhatsappAutomacaoService;
use Database\Seeders\PlanosPadraoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhatsappAutomacaoTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): array
    {
        DB::table('cidades')->insert(['id' => 1, 'nome' => 'Belo Horizonte', 'uf' => 'MG']);
        $this->seed(PlanosPadraoSeeder::class);

        $onb = app(CervejariaOnboardingService::class);
        $plat = $onb->registrar([
            'razao_social' => 'LughBier Plataforma',
            'cpf_cnpj' => '99111222000199',
            'email' => 'plat_wa_auto@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Super',
            'dono_login' => 'super_wa_auto',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
            'troca_senha_obrigatoria' => false,
        ]);
        $plat['empresa']->update(['eh_plataforma' => true]);

        $cli = $onb->registrar([
            'razao_social' => 'Cervejaria Cliente',
            'cpf_cnpj' => '11222333000144',
            'email' => 'cli_wa_auto@lughbier.test',
            'cidade_id' => 1,
            'dono_nome' => 'Cli',
            'dono_login' => 'cli_wa_auto',
            'dono_senha' => 'Senh@1234',
            'plano_slug' => 'eventos',
            'troca_senha_obrigatoria' => false,
        ]);

        return [
            'sessSuper' => ['id' => $plat['usuarioDono']->id, 'empresa' => $plat['empresa']->id, 'super' => 1, 'adm' => 1],
            'sessCli' => ['id' => $cli['usuarioDono']->id, 'empresa' => $cli['empresa']->id, 'super' => 0, 'adm' => 1],
        ];
    }

    public function test_webhook_cria_lead_e_usuario_comum_recebe_403_no_admin_whatsapp(): void
    {
        $base = $this->seedBase();

        // Usuário comum recebe 403 em todas as rotas /admin/whatsapp*
        $this->withSession(['user_logged' => $base['sessCli'], '_token' => 't'])
            ->post('/admin/whatsapp/executar-regua', ['_token' => 't'])
            ->assertStatus(403);
        $this->withSession(['user_logged' => $base['sessCli'], '_token' => 't'])
            ->post('/admin/whatsapp/api', ['_token' => 't', 'provedor' => 'dry_run'])
            ->assertStatus(403);

        // Super Admin acessa painel e gera token webhook
        $this->withSession(['user_logged' => $base['sessSuper']])
            ->get('/admin/whatsapp')
            ->assertStatus(200)
            ->assertSee('Conector da API de WhatsApp Automatizado');

        $token = (string) SaasConfig::obter('wa_webhook_token');
        $this->assertNotEmpty($token);

        // Token inválido retorna 401
        $this->postJson('/webhooks/whatsapp/invalido', ['telefone' => '31999991111'])
            ->assertStatus(401);

        // Token válido cria lead, chat e disparo lead_boas_vindas
        $this->postJson("/webhooks/whatsapp/{$token}", [
            'telefone' => '31999991111',
            'nome' => 'Cervejaria Lead Auto',
            'mensagem' => 'Quero conhecer os planos',
        ])->assertStatus(200)->assertJson(['ok' => true, 'novo_lead' => true]);

        $this->assertDatabaseHas('saas_leads', ['whatsapp' => '5531999991111']);
        $this->assertDatabaseHas('saas_whatsapp_disparos', [
            'evento' => 'lead_boas_vindas',
            'telefone' => '5531999991111',
            'status' => 'simulado',
        ]);
    }

    public function test_disparo_automatico_plano_basico_mascara_senha_e_plano_pago_envia_boas_vindas(): void
    {
        $base = $this->seedBase();

        // Super Admin cria cervejaria Plano Básico com telefone -> dispara basico_ativado sem expor senha em texto puro
        $this->withSession(['user_logged' => $base['sessSuper'], '_token' => 't'])
            ->post('/admin/cervejarias', [
                '_token' => 't',
                'razao_social' => 'Cervejaria Basica WA',
                'cpf_cnpj' => '22333444000155',
                'email' => 'baswa@lughbier.test',
                'telefone' => '31988881111',
                'dono_nome' => 'Joao Basico',
                'dono_login' => 'joao_basico_wa',
                'dono_senha' => 'SegredoTemp@99',
                'plano_slug' => 'basico-gratuito',
            ])->assertRedirect();

        $disparoBasico = SaasWhatsappDisparo::where('evento', 'basico_ativado')->firstOrFail();
        $this->assertStringContainsString('joao_basico_wa', $disparoBasico->mensagem_resumo);
        $this->assertStringNotContainsString('SegredoTemp@99', $disparoBasico->mensagem_resumo);
        $this->assertStringContainsString('***', $disparoBasico->mensagem_resumo);

        // Ativação de plano pago (Eventos/Completo/Enterprise IoT) dispara plano_pago_boas_vindas
        $planoEnterprise = Plano::where('slug', 'enterprise-iot')->firstOrFail();
        $token = Str::random(40);
        SaasPedidoAdesao::create([
            'plano_id' => $planoEnterprise->id,
            'razao_social' => 'Cervejaria IoT WA',
            'nome_fantasia' => 'IoT WA',
            'cpf_cnpj' => '33444555000166',
            'email' => 'iotwa@lughbier.test',
            'whatsapp' => '31977772222',
            'valor_final' => $planoEnterprise->valor,
            'ciclo_meses' => 1,
            'status' => 'pagamento_confirmado',
            'token_ativacao' => $token,
        ]);

        $this->post("/ativar-conta/{$token}", [
            '_token' => 't',
            'dono_nome' => 'Maria IoT',
            'login' => 'maria_iot_wa',
            'senha' => 'MinhaSenha@2027',
            'senha_confirmation' => 'MinhaSenha@2027',
        ])->assertRedirect('/login');

        $disparoPago = SaasWhatsappDisparo::where('evento', 'plano_pago_boas_vindas')->firstOrFail();
        $this->assertSame('5531977772222', $disparoPago->telefone);
        $this->assertStringContainsString('maria_iot_wa', $disparoPago->mensagem_resumo);
        $this->assertStringNotContainsString('MinhaSenha@2027', $disparoPago->mensagem_resumo);
    }

    public function test_regua_d3_envia_basico_e_nao_recorrente_com_idempotencia(): void
    {
        $this->seedBase();
        $onb = app(CervejariaOnboardingService::class);
        $planoBasico = Plano::where('slug', 'basico-gratuito')->firstOrFail();
        $planoCompleto = Plano::where('slug', 'completo')->firstOrFail();

        // 1. Empresa no Plano Básico vencendo em 3 dias
        $empBas = $onb->registrar([
            'razao_social' => 'Basica D3 LTDA',
            'cpf_cnpj' => '44555666000177',
            'email' => 'basd3@lughbier.test',
            'telefone' => '31966661111',
            'cidade_id' => 1,
            'dono_nome' => 'Dono D3',
            'dono_login' => 'dono_d3_bas',
            'dono_senha' => 'Senh@1234',
            'plano_id' => $planoBasico->id,
            'plano_slug' => 'basico-gratuito',
            'expiracao' => now()->addDays(3)->toDateString(),
        ]);

        // 2. Assinatura paga NÃO recorrente vencendo em 3 dias (deve receber)
        $empNaoRec = $onb->registrar([
            'razao_social' => 'Nao Recorrente LTDA',
            'cpf_cnpj' => '55666777000188',
            'email' => 'naorec@lughbier.test',
            'telefone' => '31966662222',
            'cidade_id' => 1,
            'dono_nome' => 'Dono NR',
            'dono_login' => 'dono_nr',
            'dono_senha' => 'Senh@1234',
            'plano_id' => $planoCompleto->id,
            'plano_slug' => 'completo',
            'troca_senha_obrigatoria' => false,
        ]);
        Assinatura::create([
            'empresa_id' => $empNaoRec['empresa']->id,
            'plano_id' => $planoCompleto->id,
            'provedor' => 'stripe',
            'assinatura_externa_id' => 'sub_nr_1',
            'status' => 'ativa',
            'valor_cobrado' => 299.00,
            'ciclo_meses' => 1,
            'renovacao_automatica' => false,
            'proxima_cobranca' => now()->addDays(3)->toDateString(),
        ]);

        // 3. Assinatura paga RECORRENTE vencendo em 3 dias (NÃO deve receber)
        $empRec = $onb->registrar([
            'razao_social' => 'Recorrente LTDA',
            'cpf_cnpj' => '66777888000199',
            'email' => 'rec@lughbier.test',
            'telefone' => '31966663333',
            'cidade_id' => 1,
            'dono_nome' => 'Dono R',
            'dono_login' => 'dono_r',
            'dono_senha' => 'Senh@1234',
            'plano_id' => $planoCompleto->id,
            'plano_slug' => 'completo',
            'troca_senha_obrigatoria' => false,
        ]);
        Assinatura::create([
            'empresa_id' => $empRec['empresa']->id,
            'plano_id' => $planoCompleto->id,
            'provedor' => 'stripe',
            'assinatura_externa_id' => 'sub_r_1',
            'status' => 'ativa',
            'valor_cobrado' => 299.00,
            'ciclo_meses' => 1,
            'renovacao_automatica' => true,
            'proxima_cobranca' => now()->addDays(3)->toDateString(),
        ]);

        $svc = app(WhatsappAutomacaoService::class);
        $r1 = $svc->executarReguaD3();
        $this->assertSame(1, $r1['basico_enviados']);
        $this->assertSame(1, $r1['renovacao_enviados']);

        // Segunda execução imediata deve ser 0/0 (idempotência)
        $r2 = $svc->executarReguaD3();
        $this->assertSame(0, $r2['basico_enviados']);
        $this->assertSame(0, $r2['renovacao_enviados']);
    }
}
