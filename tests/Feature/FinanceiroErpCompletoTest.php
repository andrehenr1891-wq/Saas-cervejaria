<?php

namespace Tests\Feature;

use App\Models\ContaReceber;
use App\Models\FinanceiroCategoria;
use App\Models\FinanceiroConta;
use App\Services\CervejariaOnboardingService;
use App\Services\FinanceiroErpService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceiroErpCompletoTest extends TestCase
{
    use RefreshDatabase;

    private function seedTenants(): array
    {
        DB::table('cidades')->insert(['id' => 1, 'nome' => 'Belo Horizonte', 'uf' => 'MG']);
        $onb = app(CervejariaOnboardingService::class);
        $a = $onb->registrar([
            'razao_social' => 'Cervejaria Fin A', 'cpf_cnpj' => '11222333000144',
            'email' => 'fina@lughbier.test', 'cidade_id' => 1, 'dono_nome' => 'FinA', 'dono_login' => 'fin_a', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);
        $b = $onb->registrar([
            'razao_social' => 'Cervejaria Fin B', 'cpf_cnpj' => '22333444000155',
            'email' => 'finb@lughbier.test', 'cidade_id' => 1, 'dono_nome' => 'FinB', 'dono_login' => 'fin_b', 'dono_senha' => 'Senh@1234',
            'plano_slug' => 'completo',
        ]);

        return ['a' => $a, 'b' => $b];
    }

    public function test_todos_os_9_cenarios_do_modulo_financeiro_erp(): void
    {
        $t = $this->seedTenants();
        $sessA = ['id' => $t['a']['usuarioDono']->id, 'empresa' => $t['a']['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => 'FinA'];
        $sessB = ['id' => $t['b']['usuarioDono']->id, 'empresa' => $t['b']['empresa']->id, 'super' => 0, 'adm' => 1, 'nome' => 'FinB'];

        // Inicializa painel financeiro (cria Caixa Físico + categorias padrão)
        $this->withSession(['user_logged' => $sessA])->get('/financeiro/painel')->assertStatus(200);

        $caixa = FinanceiroConta::withoutGlobalScopes()->where('empresa_id', $t['a']['empresa']->id)->where('tipo', 'caixa_fisico')->firstOrFail();

        // Cria conta bancária
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/contas', ['_token' => 't', 'tipo' => 'bancaria', 'nome' => 'Banco Inter', 'saldo_inicial' => 0])
            ->assertRedirect();
        $banco = FinanceiroConta::withoutGlobalScopes()->where('empresa_id', $t['a']['empresa']->id)->where('tipo', 'bancaria')->firstOrFail();

        // Cenário 1 — Recebimento em dinheiro (+500 no caixa físico)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'entrada', 'descricao' => 'Venda Balcão', 'valor' => 500,
                'conta_id' => $caixa->id, 'forma_pagamento' => 'dinheiro',
            ])->assertRedirect();
        $this->assertSame(500.0, (float) $caixa->fresh()->saldo_atual);

        // Cenário 2 — Recebimento bancário via PIX (+1500 no banco)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'entrada', 'descricao' => 'Evento PIX', 'valor' => 1500,
                'conta_id' => $banco->id, 'forma_pagamento' => 'pix',
            ])->assertRedirect();
        $this->assertSame(1500.0, (float) $banco->fresh()->saldo_atual);

        // Cenário 3 — Pagamento em espécie (-200 no caixa físico -> 300)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'saida', 'descricao' => 'Gelo Evento', 'valor' => 200,
                'conta_id' => $caixa->id, 'forma_pagamento' => 'dinheiro',
            ])->assertRedirect();
        $this->assertSame(300.0, (float) $caixa->fresh()->saldo_atual);

        // Cenário 4 — Pagamento bancário por transferência (-800 no banco -> 700)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'saida', 'descricao' => 'Fornecedor Malte', 'valor' => 800,
                'conta_id' => $banco->id, 'forma_pagamento' => 'transferencia',
            ])->assertRedirect();
        $this->assertSame(700.0, (float) $banco->fresh()->saldo_atual);

        // Cenário 5 — Transferência entre contas (1000? primeiro deposita +500 no banco -> 1200, transfere 1000 banco -> caixa)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'entrada', 'descricao' => 'Aporte', 'valor' => 500,
                'conta_id' => $banco->id, 'forma_pagamento' => 'pix',
            ])->assertRedirect();
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'transferencia', 'descricao' => 'Saque para Caixa', 'valor' => 1000,
                'conta_id' => $banco->id, 'conta_destino_id' => $caixa->id, 'forma_pagamento' => 'transferencia',
            ])->assertRedirect();
        $this->assertSame(200.0, (float) $banco->fresh()->saldo_atual);
        $this->assertSame(1300.0, (float) $caixa->fresh()->saldo_atual);

        // Cenário 6 — Recebimento parcial (3000 -> recebe 1000 -> 2000 pendente)
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/receber', [
                '_token' => 't', 'referencia' => 'Festa 3k', 'valor_integral' => 3000, 'data_vencimento' => now()->addDays(10)->toDateString(),
            ])->assertRedirect();
        $cr = ContaReceber::withoutGlobalScopes()->where('empresa_id', $t['a']['empresa']->id)->where('referencia', 'Festa 3k')->firstOrFail();

        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/receber/' . $cr->id . '/receber', [
                '_token' => 't', 'valor' => 1000, 'conta_id' => $banco->id, 'forma_pagamento' => 'pix',
            ])->assertRedirect();
        $cr->refresh();
        $this->assertSame(1000.0, (float) $cr->valor_pago);
        $this->assertSame(2000.0, $cr->saldoPendente());
        $this->assertSame('parcial', $cr->status_pagamento);

        // Cenário 7 — DRE por competência (em Tenant B isolado: receita 10.000 - despesa 6.000 = 4.000)
        $this->withSession(['user_logged' => $sessB])->get('/financeiro/painel')->assertStatus(200);
        $caixaB = FinanceiroConta::withoutGlobalScopes()->where('empresa_id', $t['b']['empresa']->id)->where('tipo', 'caixa_fisico')->firstOrFail();
        $catDespB = FinanceiroCategoria::withoutGlobalScopes()->where('empresa_id', $t['b']['empresa']->id)->where('tipo', 'despesa')->firstOrFail();

        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'entrada', 'descricao' => 'Venda B', 'valor' => 10000,
                'conta_id' => $caixaB->id, 'forma_pagamento' => 'pix', 'data_competencia' => now()->toDateString(),
            ])->assertRedirect();
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/financeiro/lancamentos', [
                '_token' => 't', 'tipo' => 'saida', 'descricao' => 'Despesa B', 'valor' => 6000,
                'conta_id' => $caixaB->id, 'categoria_id' => $catDespB->id, 'forma_pagamento' => 'pix', 'data_competencia' => now()->toDateString(),
            ])->assertRedirect();

        app(TenantContext::class)->runAs($t['b']['empresa']->id, function () {
            $dre = app(FinanceiroErpService::class)->calcularDreCompetencia(now()->startOfMonth(), now()->endOfMonth());
            $this->assertSame(4000.0, $dre['resultado_liquido']);
        });

        // Cenário 8 — Conciliação (importa CSV sem duplicar saldo do banco)
        $saldoAntes = (float) $banco->fresh()->saldo_atual;
        $csv = UploadedFile::fake()->createWithContent('ext.csv', "data;descricao;valor\n2027-01-02;PIX;1500.00\n");
        $this->withSession(['user_logged' => $sessA, '_token' => 't'])
            ->post('/financeiro/conciliar', ['_token' => 't', 'extrato' => $csv])
            ->assertRedirect();
        $this->assertSame($saldoAntes, (float) $banco->fresh()->saldo_atual);

        // Cenário 9 — Isolamento (Tenant B não pode movimentar nem receber conta de Tenant A)
        $this->withSession(['user_logged' => $sessB, '_token' => 't'])
            ->post('/financeiro/receber/' . $cr->id . '/receber', [
                '_token' => 't', 'valor' => 100, 'conta_id' => $caixaB->id, 'forma_pagamento' => 'dinheiro',
            ])->assertStatus(404);
    }
}