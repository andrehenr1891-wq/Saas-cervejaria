<?php

namespace App\Services;

use App\Models\ComissaoEvento;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\FinanceiroCaixaSessao;
use App\Models\FinanceiroCategoria;
use App\Models\FinanceiroCentroCusto;
use App\Models\FinanceiroConta;
use App\Models\FinanceiroMovimentacao;
use App\Models\ManutencaoChopeira;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\PedidoRevenda;
use App\Support\TenantCache;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinanceiroErpService
{
    public const FORMAS_PAGAMENTO = [
        'dinheiro' => 'Dinheiro em espécie',
        'pix' => 'PIX',
        'transferencia' => 'Transferência bancária',
        'ted' => 'TED',
        'doc' => 'DOC',
        'debito' => 'Cartão de débito',
        'credito' => 'Cartão de crédito',
        'boleto' => 'Boleto bancário',
        'deposito' => 'Depósito bancário',
        'outros' => 'Outros',
    ];

    public const GRUPOS_DRE = [
        'receita_bruta' => 'Receita Bruta de Vendas',
        'deducoes_receita' => '(-) Deduções / Impostos sobre Vendas',
        'cpv' => '(-) Custos dos Produtos Vendidos (CPV / Insumos)',
        'despesas_administrativas' => '(-) Despesas Administrativas',
        'despesas_comerciais' => '(-) Despesas Comerciais',
        'despesas_marketing' => '(-) Despesas com Marketing',
        'despesas_logistica' => '(-) Despesas com Logística e Distribuição',
        'despesas_pessoal' => '(-) Despesas com Pessoal',
        'receitas_financeiras' => '(+) Receitas Financeiras',
        'despesas_financeiras' => '(-) Despesas Financeiras / Tarifas',
        'tributos_lucro' => '(-) Tributos sobre o Lucro',
    ];

    public function garantirEstruturaPadrao(): void
    {
        $hasTenant = app(TenantContext::class)->hasTenant();
        if ($hasTenant && TenantCache::get('fin_estrutura_pronta')) {
            return;
        }

        if (!Schema::hasTable('financeiro_contas')) {
            return;
        }

        if (FinanceiroConta::where('tipo', 'caixa_fisico')->count() === 0) {
            FinanceiroConta::create([
                'tipo' => 'caixa_fisico',
                'nome' => 'Caixa Físico (Dinheiro em Espécie)',
                'saldo_inicial' => 0,
                'saldo_atual' => 0,
                'data_saldo_inicial' => now()->toDateString(),
                'ativo' => true,
            ]);
        }

        if (FinanceiroCentroCusto::count() === 0) {
            foreach (['Produção', 'Envase', 'Logística', 'Distribuição', 'Comercial', 'Marketing', 'Administração', 'Financeiro', 'Manutenção'] as $cc) {
                FinanceiroCentroCusto::create(['nome' => $cc, 'ativo' => true]);
            }
        }

        if (FinanceiroCategoria::count() === 0) {
            $cats = [
                ['nome' => 'Vendas de Chope & Eventos', 'tipo' => 'receita', 'grupo_dre' => 'receita_bruta', 'codigo_contabil' => '3.1.01'],
                ['nome' => 'Vendas B2B / Taproom', 'tipo' => 'receita', 'grupo_dre' => 'receita_bruta', 'codigo_contabil' => '3.1.02'],
                ['nome' => 'Rendimentos Financeiros', 'tipo' => 'receita', 'grupo_dre' => 'receitas_financeiras', 'codigo_contabil' => '3.2.01'],
                ['nome' => 'Impostos sobre Vendas', 'tipo' => 'despesa', 'grupo_dre' => 'deducoes_receita', 'codigo_contabil' => '3.1.90'],
                ['nome' => 'Matéria-prima (Malte, Lúpulo, Levedura)', 'tipo' => 'custo', 'grupo_dre' => 'cpv', 'codigo_contabil' => '4.1.01'],
                ['nome' => 'Embalagens (Garrafas, Latas, Barris)', 'tipo' => 'custo', 'grupo_dre' => 'cpv', 'codigo_contabil' => '4.1.02'],
                ['nome' => 'Energia, Água, Gás e Aluguel', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_administrativas', 'codigo_contabil' => '4.2.01'],
                ['nome' => 'Salários, Encargos e Pró-labore', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_pessoal', 'codigo_contabil' => '4.2.02'],
                ['nome' => 'Marketing e Divulgação', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_marketing', 'codigo_contabil' => '4.2.03'],
                ['nome' => 'Logística, Transporte e Combustível', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_logistica', 'codigo_contabil' => '4.2.04'],
                ['nome' => 'Comissões Comerciais', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_comerciais', 'codigo_contabil' => '4.2.05'],
                ['nome' => 'Tarifas Bancárias e Juros', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_financeiras', 'codigo_contabil' => '4.3.01'],
            ];
            foreach ($cats as $c) {
                FinanceiroCategoria::create(array_merge($c, ['ativo' => true]));
            }
        }

        if ($hasTenant) {
            TenantCache::put('fin_estrutura_pronta', true, 3600);
        }
    }

    public function invalidarCacheFinanceiro(): void
    {
        if (app(TenantContext::class)->hasTenant()) {
            TenantCache::put('fin_cache_ver', (int) TenantCache::get('fin_cache_ver', 1) + 1, 86400);
        }
    }

    public function resolverPeriodo(string $periodo, ?string $inicio = null, ?string $fim = null): array
    {
        $hoje = now();
        return match ($periodo) {
            'hoje' => [$hoje->copy()->startOfDay(), $hoje->copy()->endOfDay()],
            '7d' => [$hoje->copy()->subDays(7)->startOfDay(), $hoje->copy()->endOfDay()],
            'mes_atual' => [$hoje->copy()->startOfMonth(), $hoje->copy()->endOfMonth()],
            'mes_anterior' => [$hoje->copy()->subMonthNoOverflow()->startOfMonth(), $hoje->copy()->subMonthNoOverflow()->endOfMonth()],
            'trimestre' => [$hoje->copy()->subMonths(3)->startOfDay(), $hoje->copy()->endOfDay()],
            'semestre' => [$hoje->copy()->subMonths(6)->startOfDay(), $hoje->copy()->endOfDay()],
            'ano', '12m' => [$hoje->copy()->subMonths(12)->startOfDay(), $hoje->copy()->endOfDay()],
            'personalizado' => [
                $inicio ? Carbon::parse($inicio)->startOfDay() : $hoje->copy()->subDays(30)->startOfDay(),
                $fim ? Carbon::parse($fim)->endOfDay() : $hoje->copy()->endOfDay(),
            ],
            default => [$hoje->copy()->subDays(30)->startOfDay(), $hoje->copy()->endOfDay()],
        };
    }

    public function registrarMovimentacao(array $dados): FinanceiroMovimentacao
    {
        $valor = round((float) $dados['valor'], 2);
        if ($valor <= 0) {
            throw new \DomainException('O valor da movimentação deve ser maior que zero.');
        }

        $tipo = $dados['tipo'];
        if (!in_array($tipo, ['entrada', 'saida', 'transferencia', 'sangria', 'reforco'], true)) {
            throw new \DomainException('Tipo de movimentação inválido.');
        }

        return DB::transaction(function () use ($dados, $valor, $tipo) {
            $conta = FinanceiroConta::findOrFail($dados['conta_id']);
            $contaDestino = null;

            if ($tipo === 'transferencia') {
                if (empty($dados['conta_destino_id']) || (int) $dados['conta_destino_id'] === (int) $conta->id) {
                    throw new \DomainException('Selecione uma conta de destino diferente da origem.');
                }
                $contaDestino = FinanceiroConta::findOrFail($dados['conta_destino_id']);
            }

            $status = $dados['status'] ?? 'efetivado';
            $hoje = now()->toDateString();

            $mov = FinanceiroMovimentacao::create([
                'conta_id' => $conta->id,
                'conta_destino_id' => $contaDestino?->id,
                'categoria_id' => $dados['categoria_id'] ?? null,
                'centro_custo_id' => $dados['centro_custo_id'] ?? null,
                'conta_receber_id' => $dados['conta_receber_id'] ?? null,
                'conta_pagar_id' => $dados['conta_pagar_id'] ?? null,
                'tipo' => $tipo,
                'descricao' => $dados['descricao'],
                'valor' => $valor,
                'data_lancamento' => $dados['data_lancamento'] ?? $hoje,
                'data_competencia' => $dados['data_competencia'] ?? ($dados['data_lancamento'] ?? $hoje),
                'data_efetiva' => $status === 'efetivado' ? ($dados['data_efetiva'] ?? $hoje) : null,
                'forma_pagamento' => $dados['forma_pagamento'] ?? ($conta->tipo === 'caixa_fisico' ? 'dinheiro' : 'pix'),
                'documento' => $dados['documento'] ?? null,
                'pessoa_nome' => $dados['pessoa_nome'] ?? null,
                'observacoes' => $dados['observacoes'] ?? null,
                'comprovante_path' => $dados['comprovante_path'] ?? null,
                'status' => $status,
                'conciliado' => false,
                'origem_modulo' => $dados['origem_modulo'] ?? 'manual',
                'origem_id' => $dados['origem_id'] ?? null,
                'usuario_id' => get_id_user(),
                'responsavel_nome' => session('user_logged')['nome'] ?? 'Sistema',
            ]);

            if ($status === 'efetivado') {
                if (in_array($tipo, ['entrada', 'reforco'], true)) {
                    $conta->saldo_atual = round($conta->saldo_atual + $valor, 2);
                    $conta->save();
                } elseif (in_array($tipo, ['saida', 'sangria'], true)) {
                    $conta->saldo_atual = round($conta->saldo_atual - $valor, 2);
                    $conta->save();
                } elseif ($tipo === 'transferencia' && $contaDestino) {
                    $conta->saldo_atual = round($conta->saldo_atual - $valor, 2);
                    $conta->save();
                    $contaDestino->saldo_atual = round($contaDestino->saldo_atual + $valor, 2);
                    $contaDestino->save();
                }
            }

            AuditService::registrar('financeiro_movimentacao_' . $tipo, get_id_user(), $mov->empresa_id, 'financeiro_movimentacoes', $mov->id, [
                'valor' => $valor,
                'conta_id' => $conta->id,
            ]);

            $this->invalidarCacheFinanceiro();

            return $mov;
        });
    }

    public function registrarRecebimentoConta(ContaReceber $contaReceber, array $dados): FinanceiroMovimentacao
    {
        $pendente = $contaReceber->saldoPendente();
        $valor = round((float) $dados['valor'], 2);

        if ($valor <= 0 || $valor > $pendente + 0.001) {
            throw new \DomainException("Valor inválido. Saldo pendente para recebimento: R$ " . number_format($pendente, 2, ',', '.'));
        }

        return DB::transaction(function () use ($contaReceber, $dados, $valor) {
            $mov = $this->registrarMovimentacao([
                'conta_id' => $dados['conta_id'],
                'categoria_id' => $contaReceber->categoria_id,
                'centro_custo_id' => $contaReceber->centro_custo_id,
                'conta_receber_id' => $contaReceber->id,
                'tipo' => 'entrada',
                'descricao' => 'Recebimento: ' . $contaReceber->referencia,
                'valor' => $valor,
                'data_lancamento' => $dados['data_recebimento'] ?? now()->toDateString(),
                'data_competencia' => $contaReceber->data_competencia ?? ($contaReceber->data_emissao ?? now()->toDateString()),
                'data_efetiva' => $dados['data_recebimento'] ?? now()->toDateString(),
                'forma_pagamento' => $dados['forma_pagamento'] ?? 'pix',
                'pessoa_nome' => $contaReceber->cliente_nome,
                'documento' => $contaReceber->documento,
                'observacoes' => $dados['observacoes'] ?? null,
                'origem_modulo' => 'conta_receber',
                'origem_id' => $contaReceber->id,
            ]);

            $novoPago = round((float) ($contaReceber->valor_pago ?? 0) + $valor, 2);
            $contaReceber->valor_pago = $novoPago;
            $quitada = $novoPago >= ((float) $contaReceber->valor_integral - 0.001);
            $contaReceber->status = $quitada ? 1 : 0;
            $contaReceber->status_pagamento = $quitada ? 'pago' : 'parcial';
            $contaReceber->save();

            return $mov;
        });
    }

    public function registrarPagamentoConta(ContaPagar $contaPagar, array $dados): FinanceiroMovimentacao
    {
        $pendente = $contaPagar->saldoPendente();
        $valor = round((float) $dados['valor'], 2);

        if ($valor <= 0 || $valor > $pendente + 0.001) {
            throw new \DomainException("Valor inválido. Saldo pendente para pagamento: R$ " . number_format($pendente, 2, ',', '.'));
        }

        return DB::transaction(function () use ($contaPagar, $dados, $valor) {
            $mov = $this->registrarMovimentacao([
                'conta_id' => $dados['conta_id'],
                'categoria_id' => $contaPagar->categoria_id,
                'centro_custo_id' => $contaPagar->centro_custo_id,
                'conta_pagar_id' => $contaPagar->id,
                'tipo' => 'saida',
                'descricao' => 'Pagamento: ' . $contaPagar->referencia,
                'valor' => $valor,
                'data_lancamento' => $dados['data_pagamento'] ?? now()->toDateString(),
                'data_competencia' => $contaPagar->data_competencia ?? ($contaPagar->data_emissao ?? now()->toDateString()),
                'data_efetiva' => $dados['data_pagamento'] ?? now()->toDateString(),
                'forma_pagamento' => $dados['forma_pagamento'] ?? 'transferencia',
                'pessoa_nome' => $contaPagar->fornecedor_nome,
                'documento' => $contaPagar->documento,
                'observacoes' => $dados['observacoes'] ?? null,
                'origem_modulo' => 'conta_pagar',
                'origem_id' => $contaPagar->id,
            ]);

            $novoPago = round((float) ($contaPagar->valor_pago ?? 0) + $valor, 2);
            $contaPagar->valor_pago = $novoPago;
            $quitada = $novoPago >= ((float) $contaPagar->valor_integral - 0.001);
            $contaPagar->status = $quitada ? 1 : 0;
            $contaPagar->status_pagamento = $quitada ? 'pago' : 'parcial';
            $contaPagar->save();

            return $mov;
        });
    }

    public function estornarMovimentacao(int $movimentacaoId, string $motivo): FinanceiroMovimentacao
    {
        $orig = FinanceiroMovimentacao::findOrFail($movimentacaoId);
        if ($orig->status === 'estornado' || $orig->tipo === 'estorno') {
            throw new \DomainException('Esta movimentação já foi estornada.');
        }

        return DB::transaction(function () use ($orig, $motivo) {
            $conta = FinanceiroConta::findOrFail($orig->conta_id);

            if ($orig->status === 'efetivado') {
                if (in_array($orig->tipo, ['entrada', 'reforco'], true)) {
                    $conta->saldo_atual = round($conta->saldo_atual - $orig->valor, 2);
                    $conta->save();
                } elseif (in_array($orig->tipo, ['saida', 'sangria'], true)) {
                    $conta->saldo_atual = round($conta->saldo_atual + $orig->valor, 2);
                    $conta->save();
                } elseif ($orig->tipo === 'transferencia' && $orig->conta_destino_id) {
                    $conta->saldo_atual = round($conta->saldo_atual + $orig->valor, 2);
                    $conta->save();
                    $dest = FinanceiroConta::find($orig->conta_destino_id);
                    if ($dest) {
                        $dest->saldo_atual = round($dest->saldo_atual - $orig->valor, 2);
                        $dest->save();
                    }
                }
            }

            $orig->status = 'estornado';
            $orig->save();

            $estorno = FinanceiroMovimentacao::create([
                'conta_id' => $orig->conta_id,
                'conta_destino_id' => $orig->conta_destino_id,
                'estornado_de_id' => $orig->id,
                'tipo' => 'estorno',
                'descricao' => 'Estorno #' . $orig->id . ': ' . $orig->descricao,
                'valor' => $orig->valor,
                'data_lancamento' => now()->toDateString(),
                'data_competencia' => now()->toDateString(),
                'data_efetiva' => now()->toDateString(),
                'forma_pagamento' => $orig->forma_pagamento,
                'observacoes' => $motivo,
                'status' => 'efetivado',
                'origem_modulo' => 'estorno',
                'usuario_id' => get_id_user(),
                'responsavel_nome' => session('user_logged')['nome'] ?? 'Sistema',
            ]);

            AuditService::registrar('financeiro_estorno', get_id_user(), $orig->empresa_id, 'financeiro_movimentacoes', $orig->id, [
                'motivo' => $motivo,
            ]);

            $this->invalidarCacheFinanceiro();

            return $estorno;
        });
    }

    public function fecharCaixa(int $contaId, array $cedulasMoedas, ?string $observacoes = null): FinanceiroCaixaSessao
    {
        $conta = FinanceiroConta::where('tipo', 'caixa_fisico')->findOrFail($contaId);

        $contado = 0.0;
        foreach ([200, 100, 50, 20, 10, 5, 2, 1] as $den) {
            $qtd = max(0, (int) ($cedulasMoedas[(string) $den] ?? 0));
            $contado += $den * $qtd;
        }
        $contado += max(0.0, (float) ($cedulasMoedas['moedas'] ?? 0));
        $contado = round($contado, 2);

        $hoje = now()->toDateString();
        $entradas = (float) FinanceiroMovimentacao::where('conta_id', $conta->id)->where('status', 'efetivado')->where('tipo', 'entrada')->where('data_efetiva', $hoje)->sum('valor');
        $saidas = (float) FinanceiroMovimentacao::where('conta_id', $conta->id)->where('status', 'efetivado')->where('tipo', 'saida')->where('data_efetiva', $hoje)->sum('valor');
        $sangrias = (float) FinanceiroMovimentacao::where('conta_id', $conta->id)->where('status', 'efetivado')->where('tipo', 'sangria')->where('data_efetiva', $hoje)->sum('valor');
        $reforcos = (float) FinanceiroMovimentacao::where('conta_id', $conta->id)->where('status', 'efetivado')->where('tipo', 'reforco')->where('data_efetiva', $hoje)->sum('valor');

        $calculado = round((float) $conta->saldo_atual, 2);
        $diferenca = round($contado - $calculado, 2);

        $sessao = FinanceiroCaixaSessao::create([
            'conta_id' => $conta->id,
            'saldo_inicial' => $conta->saldo_inicial,
            'total_entradas' => $entradas,
            'total_saidas' => $saidas,
            'total_sangrias' => $sangrias,
            'total_reforcos' => $reforcos,
            'saldo_calculado' => $calculado,
            'saldo_contado' => $contado,
            'diferenca' => $diferenca,
            'cedulas_moedas' => $cedulasMoedas,
            'observacoes' => $observacoes,
            'status' => 'fechado',
            'usuario_fechamento_id' => get_id_user(),
            'fechado_em' => now(),
        ]);

        AuditService::registrar('financeiro_caixa_fechado', get_id_user(), $sessao->empresa_id, 'financeiro_caixas_sessoes', $sessao->id, [
            'calculado' => $calculado,
            'contado' => $contado,
            'diferenca' => $diferenca,
        ]);

        return $sessao;
    }

    public function calcularDreCompetencia(Carbon $inicio, Carbon $fim): array
    {
        $iniStr = $inicio->toDateString();
        $fimStr = $fim->toDateString();

        $compute = function () use ($inicio, $fim, $iniStr, $fimStr) {
            try {
                $movs = FinanceiroMovimentacao::with('categoria:id,grupo_dre')
                    ->where('status', 'efetivado')
                    ->whereIn('tipo', ['entrada', 'saida'])
                    ->whereBetween('data_competencia', [$iniStr, $fimStr])
                    ->get(['id', 'tipo', 'valor', 'categoria_id']);
            } catch (\Throwable) {
                $movs = collect();
            }

            $receitaBrutaMov = 0.0;
            $deducoes = 0.0;
            $cpvMov = 0.0;
            $despAdmin = 0.0;
            $despComercial = 0.0;
            $despMarketing = 0.0;
            $despLogistica = 0.0;
            $despPessoal = 0.0;
            $recFin = 0.0;
            $despFin = 0.0;
            $tributosLucro = 0.0;

            foreach ($movs as $m) {
                $grupo = $m->categoria?->grupo_dre;
                if ($m->tipo === 'entrada') {
                    if ($grupo === 'receitas_financeiras') {
                        $recFin += $m->valor;
                    } else {
                        $receitaBrutaMov += $m->valor;
                    }
                } else {
                    match ($grupo) {
                        'deducoes_receita' => $deducoes += $m->valor,
                        'cpv' => $cpvMov += $m->valor,
                        'despesas_comerciais' => $despComercial += $m->valor,
                        'despesas_marketing' => $despMarketing += $m->valor,
                        'despesas_logistica' => $despLogistica += $m->valor,
                        'despesas_pessoal' => $despPessoal += $m->valor,
                        'despesas_financeiras' => $despFin += $m->valor,
                        'tributos_lucro' => $tributosLucro += $m->valor,
                        default => $despAdmin += $m->valor,
                    };
                }
            }

            $receitaEventos = (float) PedidoEvento::whereIn('status', ['aprovado', 'reservado', 'entregue', 'retornado', 'finalizado'])
                ->whereBetween('created_at', [$inicio, $fim])
                ->sum('valor_total');
            $receitaRevenda = (float) PedidoRevenda::whereIn('status', ['aprovado', 'faturado', 'entregue'])
                ->whereBetween('created_at', [$inicio, $fim])
                ->sum('valor_total');
            $outrasReceitasLegacy = (float) ContaReceber::where('status', 1)
                ->whereBetween('created_at', [$inicio, $fim])
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('financeiro_movimentacoes')
                        ->whereColumn('financeiro_movimentacoes.conta_receber_id', 'conta_recebers.id');
                })
                ->sum('valor_integral');

            $custoProducao = (float) OrdemProducao::where('estagio', 'concluida')
                ->whereBetween('created_at', [$inicio, $fim])
                ->sum('custo_total');
            $despesasLegacy = (float) ContaPagar::where('status', 1)
                ->whereBetween('created_at', [$inicio, $fim])
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('financeiro_movimentacoes')
                        ->whereColumn('financeiro_movimentacoes.conta_pagar_id', 'conta_pagars.id');
                })
                ->sum('valor_integral');
            $comissoes = (float) ComissaoEvento::whereBetween('created_at', [$inicio, $fim])->sum('valor');
            $manutencoes = (float) ManutencaoChopeira::whereBetween('created_at', [$inicio, $fim])->sum('custo');

            $receitaBruta = $receitaBrutaMov + $receitaEventos + $receitaRevenda + $outrasReceitasLegacy;
            $receitaLiquida = $receitaBruta - $deducoes;
            $cpvTotal = $cpvMov + $custoProducao;
            $lucroBruto = $receitaLiquida - $cpvTotal;
            $despOperacionais = $despAdmin + $despComercial + $despMarketing + $despLogistica + $despPessoal + $despesasLegacy + $comissoes + $manutencoes;
            $resultadoOperacional = $lucroBruto - $despOperacionais;
            $resultadoFinanceiro = $recFin - $despFin;
            $lair = $resultadoOperacional + $resultadoFinanceiro;
            $resultadoLiquido = $lair - $tributosLucro;

            return [
                'receita_eventos' => $receitaEventos,
                'receita_revenda' => $receitaRevenda,
                'outras_receitas' => $receitaBrutaMov + $outrasReceitasLegacy,
                'receita_bruta' => $receitaBruta,
                'deducoes' => $deducoes,
                'receita_liquida' => $receitaLiquida,
                'cpv' => $cpvTotal,
                'custo_producao' => $custoProducao,
                'lucro_bruto' => $lucroBruto,
                'despesas_operacionais' => $despOperacionais,
                'despesas_administrativas' => $despAdmin + $despesasLegacy,
                'despesas_comerciais' => $despComercial + $comissoes,
                'despesas_marketing' => $despMarketing,
                'despesas_logistica' => $despLogistica,
                'despesas_pessoal' => $despPessoal,
                'despesas' => $despOperacionais,
                'comissoes' => $comissoes,
                'manutencoes' => $manutencoes,
                'resultado_operacional' => $resultadoOperacional,
                'receitas_financeiras' => $recFin,
                'despesas_financeiras' => $despFin,
                'resultado_financeiro' => $resultadoFinanceiro,
                'tributos_lucro' => $tributosLucro,
                'resultado_liquido' => $resultadoLiquido,
                'margem_bruta' => $receitaLiquida > 0 ? round(($lucroBruto / $receitaLiquida) * 100, 1) : 0.0,
                'margem_operacional' => $receitaLiquida > 0 ? round(($resultadoOperacional / $receitaLiquida) * 100, 1) : 0.0,
                'margem_liquida' => $receitaLiquida > 0 ? round(($resultadoLiquido / $receitaLiquida) * 100, 1) : 0.0,
                'receita_total' => $receitaBruta,
                'custo_total' => $cpvTotal + $despOperacionais + $despFin + $tributosLucro,
            ];
        };

        if (app(TenantContext::class)->hasTenant()) {
            $ver = (int) TenantCache::get('fin_cache_ver', 1);
            return TenantCache::remember("dre_v{$ver}_{$iniStr}_{$fimStr}", 60, $compute);
        }

        return $compute();
    }
}