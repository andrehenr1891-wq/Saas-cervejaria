@extends('layouts.painel')
@section('title', 'Financeiro, DRE & Conciliação')
@section('content')

@if(($aVencer ?? 0) > 0 || ($pagarVencidas ?? 0) > 0)
<div class="card" style="border-left:4px solid #d97706;">
    <strong>Alertas Financeiros:</strong>
    @if(($aVencer ?? 0) > 0) {{ $aVencer }} conta(s) a pagar vencem nos próximos 7 dias. @endif
    @if(($pagarVencidas ?? 0) > 0) · Vencidas em aberto: <strong>R$ {{ number_format($pagarVencidas, 2, ',', '.') }}</strong>. @endif
</div>
@endif

<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
    <form method="GET" action="/financeiro/painel" style="display:flex;gap:.45rem;flex-wrap:wrap;align-items:center;margin:0;">
        <select name="periodo" style="margin:0;width:auto;">
            <option value="hoje" {{ $periodo === 'hoje' ? 'selected' : '' }}>Hoje</option>
            <option value="7d" {{ $periodo === '7d' ? 'selected' : '' }}>Últimos 7 dias</option>
            <option value="30d" {{ $periodo === '30d' ? 'selected' : '' }}>Últimos 30 dias</option>
            <option value="mes_atual" {{ $periodo === 'mes_atual' ? 'selected' : '' }}>Mês atual</option>
            <option value="mes_anterior" {{ $periodo === 'mes_anterior' ? 'selected' : '' }}>Mês anterior</option>
            <option value="trimestre" {{ $periodo === 'trimestre' ? 'selected' : '' }}>Trimestre</option>
            <option value="semestre" {{ $periodo === 'semestre' ? 'selected' : '' }}>Semestre</option>
            <option value="ano" {{ $periodo === 'ano' ? 'selected' : '' }}>Ano (12m)</option>
            <option value="personalizado" {{ $periodo === 'personalizado' ? 'selected' : '' }}>Personalizado</option>
        </select>
        <input type="date" name="data_inicio" value="{{ $dataInicio }}" style="margin:0;width:auto;">
        <input type="date" name="data_fim" value="{{ $dataFim }}" style="margin:0;width:auto;">
        <select name="conta_id" style="margin:0;width:auto;">
            <option value="">Todas as contas</option>
            @foreach($contas as $ct)
                <option value="{{ $ct->id }}" {{ (string)$contaFiltro === (string)$ct->id ? 'selected' : '' }}>{{ $ct->nome }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-secondary">Filtrar</button>
    </form>
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
        <a href="#novo-lancamento" class="btn">+ Novo Lançamento</a>
        <a class="btn-secondary btn" href="/financeiro/exportar/csv?periodo={{ $periodo }}&data_inicio={{ $dataInicio }}&data_fim={{ $dataFim }}">Exportar CSV</a>
        <a class="btn-secondary btn" href="/financeiro/exportar/pdf?periodo={{ $periodo }}&data_inicio={{ $dataInicio }}&data_fim={{ $dataFim }}" target="_blank">Exportar PDF</a>
    </div>
</div>

<div class="grid">
    <div class="card"><div class="muted">Saldo Total Disponível</div><h2 style="margin:.2rem 0;color:#4EA038;">R$ {{ number_format($saldoTotalDisponivel, 2, ',', '.') }}</h2><small class="muted">Previsto: R$ {{ number_format($saldoPrevisto, 2, ',', '.') }}</small></div>
    <div class="card"><div class="muted">Caixa Físico (Espécie)</div><h2 style="margin:.2rem 0;">R$ {{ number_format($saldoFisico, 2, ',', '.') }}</h2><small class="muted">Dinheiro em mãos</small></div>
    <div class="card"><div class="muted">Contas Bancárias</div><h2 style="margin:.2rem 0;">R$ {{ number_format($saldoBancos, 2, ',', '.') }}</h2><small class="muted">{{ $contas->where('tipo', 'bancaria')->count() }} conta(s)</small></div>
    <div class="card"><div class="muted">Fluxo Realizado ({{ $periodo }})</div><h2 style="margin:.2rem 0;color:{{ $fluxoPeriodo >= 0 ? '#4EA038' : '#dc2626' }};">R$ {{ number_format($fluxoPeriodo, 2, ',', '.') }}</h2><small class="muted">Entradas: R$ {{ number_format($entradasRealizadas, 2, ',', '.') }} · Saídas: R$ {{ number_format($saidasRealizadas, 2, ',', '.') }}</small></div>
    <div class="card"><div class="muted">A Receber / A Pagar</div><div style="font-weight:700;margin-top:.3rem;color:#0369a1;">Receber: R$ {{ number_format($totalReceberAberto, 2, ',', '.') }}</div><div style="font-weight:700;color:#dc2626;">Pagar: R$ {{ number_format($totalPagarAberto, 2, ',', '.') }}</div></div>
    <div class="card"><div class="muted">Previsão 7 / 15 / 30 dias</div><div style="font-size:.86rem;margin-top:.35rem;">7d: <strong>R$ {{ number_format($previsto7, 2, ',', '.') }}</strong><br>15d: <strong>R$ {{ number_format($previsto15, 2, ',', '.') }}</strong><br>30d: <strong>R$ {{ number_format($previsto30, 2, ',', '.') }}</strong></div></div>
    <div class="card"><div class="muted">Resultado DRE (Competência)</div><h2 style="margin:.2rem 0;color:{{ $dre['resultado_liquido'] >= 0 ? '#4EA038' : '#dc2626' }};">R$ {{ number_format($dre['resultado_liquido'], 2, ',', '.') }}</h2><small class="muted">Margem Líq.: {{ $dre['margem_liquida'] }}%</small></div>
</div>

<div class="grid">
    <div class="card">
        <h3>Receitas vs. Despesas (Competência)</h3>
        <canvas id="chartDre" height="140"></canvas>
    </div>
    <div class="card">
        <h3>Entradas por Forma de Recebimento</h3>
        <canvas id="chartFormas" height="140"></canvas>
    </div>
</div>

<div id="novo-lancamento" class="card">
    <h3>+ Novo Lançamento Manual (Caixa, Banco ou Transferência)</h3>
    <form method="POST" action="/financeiro/lancamentos" enctype="multipart/form-data" class="grid">
        @csrf
        <div>
            <label>Tipo de Movimentação</label>
            <select name="tipo" required>
                <option value="entrada">Entrada (Receita / Recebimento)</option>
                <option value="saida">Saída (Despesa / Pagamento)</option>
                <option value="transferencia">Transferência entre Contas</option>
                <option value="reforco">Reforço de Caixa</option>
                <option value="sangria">Sangria de Caixa</option>
            </select>
        </div>
        <div><label>Descrição</label><input type="text" name="descricao" required placeholder="Ex.: Venda Taproom / Compra Malte"></div>
        <div><label>Valor (R$)</label><input type="number" step="0.01" min="0.01" name="valor" required></div>
        <div>
            <label>Conta de Origem / Movimentação</label>
            <select name="conta_id" required>
                @foreach($contas as $ct)
                    <option value="{{ $ct->id }}">{{ $ct->nome }} (R$ {{ number_format($ct->saldo_atual, 2, ',', '.') }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Conta Destino (para Transferência)</label>
            <select name="conta_destino_id">
                <option value="">— Apenas se for transferência —</option>
                @foreach($contas as $ct)
                    <option value="{{ $ct->id }}">{{ $ct->nome }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Forma de Pagamento / Recebimento</label>
            <select name="forma_pagamento" required>
                @foreach($formasPagamento as $k => $lbl)
                    <option value="{{ $k }}">{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Categoria Financeira</label>
            <select name="categoria_id">
                <option value="">Sem categoria</option>
                @foreach($categorias as $cat)
                    <option value="{{ $cat->id }}">[{{ strtoupper($cat->tipo) }}] {{ $cat->nome }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Centro de Custo</label>
            <select name="centro_custo_id">
                <option value="">Geral</option>
                @foreach($centrosCusto as $cc)
                    <option value="{{ $cc->id }}">{{ $cc->nome }}</option>
                @endforeach
            </select>
        </div>
        <div><label>Data Competência</label><input type="date" name="data_competencia" value="{{ now()->toDateString() }}"></div>
        <div><label>Data Efetiva</label><input type="date" name="data_efetiva" value="{{ now()->toDateString() }}"></div>
        <div><label>Cliente / Fornecedor</label><input type="text" name="pessoa_nome" placeholder="Opcional"></div>
        <div><label>Documento / Comprovante</label><input type="file" name="comprovante" accept=".pdf,.png,.jpg,.jpeg,.webp"></div>
        <div style="grid-column:1/-1;"><button type="submit">Salvar Lançamento</button></div>
    </form>
</div>

<div class="card">
    <h3>Livro-Razão de Movimentações ({{ $movimentacoes->total() }})</h3>
    <table>
        <thead><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Conta</th><th>Forma</th><th>Valor</th><th>Conciliado</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($movimentacoes as $m)
            <tr>
                <td>{{ $m->data_efetiva ?: $m->data_lancamento }}</td>
                <td><span class="badge {{ $m->tipo === 'saida' || $m->tipo === 'sangria' ? 'badge-amber' : '' }}">{{ strtoupper($m->tipo) }}</span></td>
                <td><strong>{{ $m->descricao }}</strong>@if($m->status === 'estornado') <span class="badge" style="background:#fee2e2;color:#991b1b;">ESTORNADO</span>@endif</td>
                <td>{{ $m->conta?->nome ?? '-' }} @if($m->contaDestino) → {{ $m->contaDestino->nome }} @endif</td>
                <td>{{ $formasPagamento[$m->forma_pagamento] ?? $m->forma_pagamento }}</td>
                <td><strong>R$ {{ number_format($m->valor, 2, ',', '.') }}</strong></td>
                <td>
                    <form method="POST" action="/financeiro/lancamentos/{{ $m->id }}/conciliar" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-secondary">{{ $m->conciliado ? 'Conciliado' : 'Marcar' }}</button>
                    </form>
                </td>
                <td>
                    @if($m->status !== 'estornado' && $m->tipo !== 'estorno')
                    <form method="POST" action="/financeiro/lancamentos/{{ $m->id }}/estornar" style="display:flex;gap:.25rem;margin:0;">
                        @csrf
                        <input type="text" name="motivo" required placeholder="Motivo estorno" style="width:120px;margin:0;padding:.25rem;">
                        <button type="submit" class="btn-danger">Estornar</button>
                    </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8">Nenhuma movimentação no período selecionado.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:.65rem;">{{ $movimentacoes->links() }}</div>
</div>

<div class="grid">
    <div class="card">
        <h3>DRE Gerencial por Competência ({{ $periodo }})</h3>
        <table>
            <tbody>
                <tr><td>Receita Bruta Total</td><td><strong>R$ {{ number_format($dre['receita_bruta'], 2, ',', '.') }}</strong></td></tr>
                <tr><td>(-) Deduções e Impostos</td><td>R$ {{ number_format($dre['deducoes'], 2, ',', '.') }}</td></tr>
                <tr><td>(=) Receita Líquida</td><td><strong>R$ {{ number_format($dre['receita_liquida'], 2, ',', '.') }}</strong></td></tr>
                <tr><td>(-) CPV (Produção + Insumos)</td><td>R$ {{ number_format($dre['cpv'], 2, ',', '.') }}</td></tr>
                <tr><td>(=) Lucro Bruto ({{ $dre['margem_bruta'] }}%)</td><td><strong>R$ {{ number_format($dre['lucro_bruto'], 2, ',', '.') }}</strong></td></tr>
                <tr><td>(-) Despesas Operacionais</td><td>R$ {{ number_format($dre['despesas_operacionais'], 2, ',', '.') }}</td></tr>
                <tr><td>(=) Resultado Operacional ({{ $dre['margem_operacional'] }}%)</td><td><strong>R$ {{ number_format($dre['resultado_operacional'], 2, ',', '.') }}</strong></td></tr>
                <tr><td>(+/-) Resultado Financeiro</td><td>R$ {{ number_format($dre['resultado_financeiro'], 2, ',', '.') }}</td></tr>
                <tr><th>(=) Resultado Líquido ({{ $dre['margem_liquida'] }}%)</th><th>R$ {{ number_format($dre['resultado_liquido'], 2, ',', '.') }}</th></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Conciliação Bancária (CSV / OFX &amp; Manual)</h3>
        <form method="POST" action="/financeiro/conciliar" enctype="multipart/form-data">
            @csrf
            <label>Arquivo de Extrato (.csv ou .ofx)</label>
            <input type="file" name="extrato" accept=".csv,.txt,.ofx" required>
            <button type="submit">Importar Extrato para Conferência</button>
        </form>
        <p class="muted" style="font-size:.8rem;">Importar extrato não duplica lançamentos de caixa/banco. Formato CSV: <code>data;descricao;valor</code>.</p>
        @if($conciliacoes->isNotEmpty())
        <table>
            <thead><tr><th>Descrição</th><th>Valor</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($conciliacoes->take(8) as $c)
                <tr>
                    <td>{{ $c->descricao }}</td>
                    <td>R$ {{ number_format((float)$c->valor, 2, ',', '.') }}</td>
                    <td>
                        <form method="POST" action="/financeiro/conciliacao/extrato/{{ $c->id }}/status" style="margin:0;">
                            @csrf
                            <select name="status_conciliacao" onchange="this.form.submit()" style="margin:0;width:auto;padding:.25rem;">
                                @foreach(['pendente','conciliado','divergente','ignorado'] as $st)
                                    <option value="{{ $st }}" {{ ($c->status_conciliacao ?? 'pendente') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

<div class="grid">
    <div class="card">
        <h3>Contas Bancárias &amp; Caixas ({{ $contas->count() }})</h3>
        <form method="POST" action="/financeiro/contas" style="margin-bottom:1rem;">
            @csrf
            <label>Tipo</label>
            <select name="tipo"><option value="bancaria">Conta Bancária</option><option value="caixa_fisico">Caixa Físico</option></select>
            <label>Nome / Banco</label><input type="text" name="nome" required placeholder="Ex.: Banco Inter Cervejaria">
            <label>Saldo Inicial (R$)</label><input type="number" step="0.01" name="saldo_inicial" value="0" required>
            <button type="submit">Adicionar Conta</button>
        </form>
        <table>
            <thead><tr><th>Conta</th><th>Tipo</th><th>Saldo Atual</th></tr></thead>
            <tbody>
            @foreach($contas as $ct)
                <tr><td>{{ $ct->nome }}</td><td>{{ $ct->tipo }}</td><td><strong>R$ {{ number_format($ct->saldo_atual, 2, ',', '.') }}</strong></td></tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Fechamento de Caixa Físico (Cédulas &amp; Moedas)</h3>
        <form method="POST" action="/financeiro/caixa/fechar">
            @csrf
            <label>Caixa Físico</label>
            <select name="conta_id" required>
                @foreach($contas->where('tipo', 'caixa_fisico') as $cx)
                    <option value="{{ $cx->id }}">{{ $cx->nome }} (Calculado: R$ {{ number_format($cx->saldo_atual, 2, ',', '.') }})</option>
                @endforeach
            </select>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.4rem;">
                @foreach([200,100,50,20,10,5,2,1] as $den)
                    <div><label>R$ {{ $den }}</label><input type="number" min="0" name="cedulas[{{ $den }}]" value="0" style="margin:0;"></div>
                @endforeach
            </div>
            <label style="margin-top:.5rem;">Moedas (R$)</label><input type="number" step="0.01" min="0" name="cedulas[moedas]" value="0">
            <button type="submit">Fechar &amp; Conferir Caixa</button>
        </form>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h3>Nova Conta a Receber</h3>
        <form method="POST" action="/financeiro/receber">
            @csrf
            <label>Descrição / Referência</label><input type="text" name="referencia" required placeholder="Evento Casamento">
            <label>Cliente</label><input type="text" name="cliente_nome" placeholder="Opcional">
            <label>Valor Total (R$)</label><input type="number" step="0.01" name="valor_integral" required>
            <label>Vencimento</label><input type="date" name="data_vencimento" required>
            <button type="submit">Lançar Conta a Receber</button>
        </form>
    </div>
    <div class="card">
        <h3>Nova Conta a Pagar</h3>
        <form method="POST" action="/financeiro/pagar">
            @csrf
            <label>Descrição / Referência</label><input type="text" name="referencia" required placeholder="Compra Malte / Energia">
            <label>Fornecedor</label><input type="text" name="fornecedor_nome" placeholder="Opcional">
            <label>Valor Total (R$)</label><input type="number" step="0.01" name="valor_integral" required>
            <label>Vencimento</label><input type="date" name="data_vencimento" required>
            <button type="submit">Lançar Conta a Pagar</button>
        </form>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h3>Contas a Receber</h3>
        <table>
            <thead><tr><th>Referência</th><th>Pendente</th><th>Status</th><th>Registrar Recebimento</th></tr></thead>
            <tbody>
            @forelse($receber as $r)
                <tr>
                    <td><strong>{{ $r->referencia }}</strong><br><small class="muted">Venc.: {{ $r->data_vencimento }} · Total: R$ {{ number_format((float)$r->valor_integral, 2, ',', '.') }}</small></td>
                    <td>R$ {{ number_format($r->saldoPendente(), 2, ',', '.') }}</td>
                    <td>{{ $r->status ? 'Recebido' : ($r->valor_pago > 0 ? 'Parcial' : 'Em aberto') }}</td>
                    <td>
                        @if(!$r->status)
                        <form method="POST" action="/financeiro/receber/{{ $r->id }}/receber" style="display:flex;gap:.25rem;flex-wrap:wrap;margin-bottom:.35rem;">
                            @csrf
                            <input type="number" step="0.01" name="valor" value="{{ $r->saldoPendente() }}" required style="width:85px;margin:0;padding:.25rem;">
                            <select name="conta_id" style="width:120px;margin:0;padding:.25rem;">
                                @foreach($contas as $ct)<option value="{{ $ct->id }}">{{ $ct->nome }}</option>@endforeach
                            </select>
                            <select name="forma_pagamento" style="width:95px;margin:0;padding:.25rem;">
                                @foreach($formasPagamento as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                            </select>
                            <button type="submit">Receber</button>
                        </form>
                        @endif
                        <form method="POST" action="/financeiro/receber/{{ $r->id }}" onsubmit="return confirm('Excluir conta?');" style="display:inline;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhuma conta a receber.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:.5rem;">{{ $receber->links() }}</div>
    </div>

    <div class="card">
        <h3>Contas a Pagar</h3>
        <table>
            <thead><tr><th>Referência</th><th>Pendente</th><th>Status</th><th>Registrar Pagamento</th></tr></thead>
            <tbody>
            @forelse($pagar as $p)
                <tr>
                    <td><strong>{{ $p->referencia }}</strong><br><small class="muted">Venc.: {{ $p->data_vencimento }} · Total: R$ {{ number_format((float)$p->valor_integral, 2, ',', '.') }}</small></td>
                    <td>R$ {{ number_format($p->saldoPendente(), 2, ',', '.') }}</td>
                    <td>{{ $p->status ? 'Pago' : ($p->valor_pago > 0 ? 'Parcial' : 'Em aberto') }}</td>
                    <td>
                        @if(!$p->status)
                        <form method="POST" action="/financeiro/pagar/{{ $p->id }}/pagar" style="display:flex;gap:.25rem;flex-wrap:wrap;margin-bottom:.35rem;">
                            @csrf
                            <input type="number" step="0.01" name="valor" value="{{ $p->saldoPendente() }}" required style="width:85px;margin:0;padding:.25rem;">
                            <select name="conta_id" style="width:120px;margin:0;padding:.25rem;">
                                @foreach($contas as $ct)<option value="{{ $ct->id }}">{{ $ct->nome }}</option>@endforeach
                            </select>
                            <select name="forma_pagamento" style="width:95px;margin:0;padding:.25rem;">
                                @foreach($formasPagamento as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                            </select>
                            <button type="submit">Pagar</button>
                        </form>
                        @endif
                        <form method="POST" action="/financeiro/pagar/{{ $p->id }}" onsubmit="return confirm('Excluir conta?');" style="display:inline;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhuma conta a pagar.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:.5rem;">{{ $pagar->links() }}</div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('chartDre'), {
        type: 'bar',
        data: {
            labels: ['Receita Bruta', 'CPV', 'Despesas Op.', 'Resultado Líq.'],
            datasets: [{ label: 'R$', data: [{{ $dre['receita_bruta'] }}, {{ $dre['cpv'] }}, {{ $dre['despesas_operacionais'] }}, {{ $dre['resultado_liquido'] }}], backgroundColor: ['#4EA038', '#d97706', '#dc2626', '#162B1D'] }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
    new Chart(document.getElementById('chartFormas'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($porForma->keys()->values()) !!},
            datasets: [{ data: {!! json_encode($porForma->values()->values()) !!}, backgroundColor: ['#4EA038', '#162B1D', '#5CB842', '#0369a1', '#d97706'] }]
        },
        options: { responsive: true }
    });
});
</script>
@endsection