<?php

namespace Tests\Feature;

use App\Models\Assinatura;
use App\Models\Empresa;
use App\Models\FaturaAssinatura;
use App\Models\Plano;
use App\Models\SaasCampanha;
use App\Models\SaasCupom;
use App\Models\SaasLead;
use App\Models\Usuario;
use App\Services\PasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFinanceiroMarketingTest extends TestCase
{
    use RefreshDatabase;

    private function criarSuperAdmin(): array
    {
        $empPlataforma = Empresa::create([
            'nome' => 'BrewFlow Plataforma',
            'razao_social' => 'BrewFlow Tecnologia',
            'cpf_cnpj' => '00000000000100',
            'email' => 'plat@brewflow.test',
            'telefone' => '31999990000',
            'cidade_id' => 1,
            'rua' => 'Av Central',
            'numero' => '1',
            'bairro' => 'Centro',
            'status' => 1,
            'eh_plataforma' => true,
            'permissao' => '[]',
            'hash' => 'hash-' . uniqid(),
        ]);

        $admin = Usuario::withoutGlobalScopes()->create([
            'empresa_id' => $empPlataforma->id,
            'nome' => 'Super Admin',
            'login' => 'super_' . uniqid(),
            'senha' => PasswordService::hash('Admin@1234'),
            'adm' => true,
            'super' => true,
            'ativo' => true,
        ]);

        return ['empresa' => $empPlataforma, 'usuario' => $admin];
    }

    public function test_admin_financeiro_manages_subscriptions_invoices_and_coupons(): void
    {
        $sa = $this->criarSuperAdmin();
        $sess = ['id' => $sa['usuario']->id, 'empresa' => $sa['empresa']->id, 'super' => 1, 'adm' => 1, 'nome' => 'Super Admin'];

        $plano = Plano::create(['nome' => 'Eventos', 'valor' => 150, 'intervalo_dias' => 30, 'visivel' => 1]);
        $cliente = Empresa::create([
            'nome' => 'Cervejaria Cliente',
            'razao_social' => 'Cervejaria Cliente Ltda',
            'cpf_cnpj' => '11222333000144',
            'email' => 'cliente@cervejaria.test',
            'telefone' => '31988887777',
            'cidade_id' => 1,
            'rua' => 'Rua B',
            'numero' => '2',
            'bairro' => 'Centro',
            'status' => 0,
            'eh_plataforma' => false,
            'permissao' => '[]',
            'hash' => 'hash-' . uniqid(),
        ]);

        $ass = Assinatura::create([
            'empresa_id' => $cliente->id,
            'plano_id' => $plano->id,
            'provedor' => 'asaas',
            'assinatura_externa_id' => 'sub_123',
            'status' => 'inadimplente',
            'valor_cobrado' => 150,
            'proxima_cobranca' => now()->toDateString(),
        ]);

        $fatura = FaturaAssinatura::create([
            'assinatura_id' => $ass->id,
            'empresa_id' => $cliente->id,
            'fatura_externa_id' => 'fat_123',
            'valor' => 150,
            'status' => 'pendente',
            'vencimento' => now()->toDateString(),
        ]);

        $this->withSession(['user_logged' => $sess])
            ->get('/admin/financeiro')
            ->assertStatus(200)
            ->assertSee('Cervejaria Cliente');

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/financeiro/faturas/' . $fatura->id . '/pagar-manual', ['_token' => 't'])
            ->assertRedirect();

        $this->assertSame('paga', $fatura->fresh()->status);
        $this->assertSame('ativa', $ass->fresh()->status);
        $this->assertSame(1, (int) $cliente->fresh()->status);

        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/financeiro/cupons', [
                '_token' => 't',
                'codigo' => 'volta20',
                'tipo' => 'percentual',
                'valor' => 20,
            ])->assertRedirect();

        $this->assertDatabaseHas('saas_cupons', ['codigo' => 'VOLTA20', 'valor' => 20]);
    }

    public function test_landing_lead_capture_winback_and_conversion(): void
    {
        $sa = $this->criarSuperAdmin();
        $sess = ['id' => $sa['usuario']->id, 'empresa' => $sa['empresa']->id, 'super' => 1, 'adm' => 1, 'nome' => 'Super Admin'];

        // Captura pública de lead na Landing Page
        $this->withSession(['_token' => 't'])->post('/leads/capturar', [
            '_token' => 't',
            'nome_cervejaria' => 'Serra Bier',
            'responsavel' => 'João',
            'whatsapp' => '31999991111',
            'email' => 'joao@serrabier.test',
            'origem_utm' => 'instagram',
        ])->assertRedirect();

        $lead = SaasLead::where('email', 'joao@serrabier.test')->firstOrFail();
        $this->assertSame('novo', $lead->status);

        // Cervejaria inadimplente aparece no Win-Back
        $inad = Empresa::create([
            'nome' => 'Inadimplente Bier',
            'razao_social' => 'Inadimplente Bier Ltda',
            'cpf_cnpj' => '22333444000155',
            'email' => 'inad@bier.test',
            'telefone' => '31977776666',
            'cidade_id' => 1,
            'rua' => 'Rua C',
            'numero' => '3',
            'bairro' => 'Centro',
            'status' => 0,
            'eh_plataforma' => false,
            'permissao' => '[]',
            'hash' => 'hash-' . uniqid(),
        ]);

        Assinatura::create([
            'empresa_id' => $inad->id,
            'plano_id' => 1,
            'provedor' => 'asaas',
            'assinatura_externa_id' => 'sub_inad',
            'status' => 'inadimplente',
            'valor_cobrado' => 99,
        ]);

        $this->withSession(['user_logged' => $sess])
            ->get('/admin/marketing')
            ->assertStatus(200)
            ->assertSee('Serra Bier')
            ->assertSee('Inadimplente Bier');

        // Criar e disparar campanha de Win-Back
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/marketing/campanhas', [
                '_token' => 't',
                'titulo' => 'Volta pro BrewFlow',
                'publico_alvo' => 'inadimplentes',
                'mensagem_template' => 'Volte hoje!',
            ])->assertRedirect();

        $camp = SaasCampanha::firstOrFail();
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/marketing/campanhas/' . $camp->id . '/disparar', ['_token' => 't'])
            ->assertRedirect();

        $this->assertSame(1, $camp->fresh()->disparos_count);

        // Converter Lead em Cervejaria Cliente
        $this->withSession(['user_logged' => $sess, '_token' => 't'])
            ->post('/admin/marketing/leads/' . $lead->id . '/converter', [
                '_token' => 't',
                'cpf_cnpj' => '33444555000166',
                'dono_login' => 'joao_serra',
                'dono_senha' => 'Trocar@1234',
                'plano_slug' => 'eventos',
            ])->assertRedirect();

        $this->assertSame('convertido', $lead->fresh()->status);
        $this->assertNotNull($lead->fresh()->empresa_id);
    }
}
