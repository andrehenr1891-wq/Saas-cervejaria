@extends('layouts.painel')
@section('title', 'Financeiro, DRE & Conciliação')
@section('content')
@if(($aVencer ?? 0) > 0)
<div class="card" style="border-left:4px solid #d97706;background:#fffbeb;">
    <strong>Alerta Financeiro:</strong> {{ $aVencer }} conta(s) a pagar vencem nos próximos 7 dias.
</div>
@endif

<div class="grid">
    <div class="card"><div>Saldo Realizado</div><h2 style="color:#15803d;">R$ {{ number_format($saldoRealizado, 2, ',', '.') }}</h2></div>
    <div class="card"><div>Saldo Previsto</div><h2 style="color:#b45309;">R$ {{ number_format($saldoPrevisto, 2, ',', '.') }}</h2></div>
    <div class="card"><div>A Receber (Aberto)</div><h2 style="color:#0369a1;">R$ {{ number_format($totalReceberAberto, 2, ',', '.') }}</h2></div>
    <div class="card"><div>A Pagar (Aberto)</div><h2 style="color:#b91c1c;">R$ {{ number_format($totalPagarAberto, 2, ',', '.') }}</h2></div>
</div>

<div class="grid">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
            <h3 style="margin:0;">DRE Gerencial ({{ $periodo }})</h3>
            <div style="display:flex;gap:.35rem;">
                <a class="btn-secondary btn" href="/financeiro/exportar/csv?periodo={{ $periodo }}">Exportar CSV</a>
                <a class="btn" href="/financeiro/exportar/pdf?periodo={{ $periodo }}" target="_blank">Exportar PDF</a>
            </div>
        </div>
        <table>
            <tbody>
                <tr><td>Receita de Eventos</td><td>R$ {{ number_format($dre['receita_eventos'], 2, ',', '.') }}</td></tr>
                <tr><td>Receita de Revenda</td><td>R$ {{ number_format($dre['receita_revenda'], 2, ',', '.') }}</td></tr>
                <tr><td>Outras Receitas</td><td>R$ {{ number_format($dre['outras_receitas'], 2, ',', '.') }}</td></tr>
                <tr><td>(-) Custos de Produção</td><td>R$ {{ number_format($dre['custo_producao'], 2, ',', '.') }}</td></tr>
                <tr><td>(-) Despesas Pagas</td><td>R$ {{ number_format($dre['despesas'], 2, ',', '.') }}</td></tr>
                <tr><td>(-) Comissões &amp; Manutenções</td><td>R$ {{ number_format($dre['comissoes'] + $dre['manutencoes'], 2, ',', '.') }}</td></tr>
                <tr><th>Resultado Líquido</th><th>R$ {{ number_format($dre['resultado_liquido'], 2, ',', '.') }}</th></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Conciliação Bancária (CSV / OFX)</h3>
        <form method="POST" action="/financeiro/conciliar" enctype="multipart/form-data">
            @csrf
            <label>Arquivo de Extrato (.csv ou .ofx)</label>
            <input type="file" name="extrato" accept=".csv,.txt,.ofx" required>
            <button type="submit">Importar e Conciliar</button>
        </form>
        <p style="font-size:.8rem;color:#64748b;">Formato CSV: <code>data;descricao;valor</code> (positivo = receita, negativo = despesa).</p>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h3>Nova Conta a Receber</h3>
        <form method="POST" action="/financeiro/receber">
            @csrf
            <label>Descrição / Referência</label><input type="text" name="referencia" required placeholder="Evento Casamento">
            <label>Valor (R$)</label><input type="number" step="0.01" name="valor_integral" required>
            <label>Vencimento</label><input type="date" name="data_vencimento" required>
            <button type="submit">Lançar Receita</button>
        </form>
    </div>
    <div class="card">
        <h3>Nova Conta a Pagar</h3>
        <form method="POST" action="/financeiro/pagar">
            @csrf
            <label>Descrição / Referência</label><input type="text" name="referencia" required placeholder="Compra Malte / Energia">
            <label>Valor (R$)</label><input type="number" step="0.01" name="valor_integral" required>
            <label>Vencimento</label><input type="date" name="data_vencimento" required>
            <button type="submit">Lançar Despesa</button>
        </form>
    </div>
</div>

<div class="grid">
    <div class="card">
        <h3>Contas a Receber</h3>
        <table>
            <thead><tr><th>Referência</th><th>Vencimento</th><th>Valor</th><th>Status</th><th>Ação</th></tr></thead>
            <tbody>
            @forelse($receber as $r)
                <tr>
                    <td colspan="3">
                        <form method="POST" action="/financeiro/receber/{{ $r->id }}" style="display:flex;gap:.3rem;flex-wrap:wrap;align-items:center;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="referencia" value="{{ $r->referencia }}" required style="width:130px;margin:0;padding:.25rem .45rem;">
                            <input type="date" name="data_vencimento" value="{{ $r->data_vencimento }}" required style="width:125px;margin:0;padding:.25rem .45rem;">
                            <input type="number" step="0.01" name="valor_integral" value="{{ $r->valor_integral }}" required style="width:85px;margin:0;padding:.25rem .45rem;">
                            <button type="submit" class="btn-secondary">Salvar</button>
                        </form>
                    </td>
                    <td><span class="badge">{{ $r->status ? 'Pago' : 'Aberto' }}</span></td>
                    <td style="display:flex;gap:.3rem;flex-wrap:wrap;">
                        @if(!$r->status)
                            <form method="POST" action="/financeiro/receber/{{ $r->id }}/baixar">@csrf<button type="submit" class="btn-secondary">Receber</button></form>
                        @endif
                        <form method="POST" action="/financeiro/receber/{{ $r->id }}" onsubmit="return confirm('Excluir conta a receber?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Sem lançamentos.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:.5rem;">{{ $receber->links() }}</div>
    </div>

    <div class="card">
        <h3>Contas a Pagar</h3>
        <table>
            <thead><tr><th>Referência</th><th>Vencimento</th><th>Valor</th><th>Status</th><th>Ação</th></tr></thead>
            <tbody>
            @forelse($pagar as $p)
                <tr>
                    <td colspan="3">
                        <form method="POST" action="/financeiro/pagar/{{ $p->id }}" style="display:flex;gap:.3rem;flex-wrap:wrap;align-items:center;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="referencia" value="{{ $p->referencia }}" required style="width:130px;margin:0;padding:.25rem .45rem;">
                            <input type="date" name="data_vencimento" value="{{ $p->data_vencimento }}" required style="width:125px;margin:0;padding:.25rem .45rem;">
                            <input type="number" step="0.01" name="valor_integral" value="{{ $p->valor_integral }}" required style="width:85px;margin:0;padding:.25rem .45rem;">
                            <button type="submit" class="btn-secondary">Salvar</button>
                        </form>
                    </td>
                    <td><span class="badge">{{ $p->status ? 'Pago' : 'Aberto' }}</span></td>
                    <td style="display:flex;gap:.3rem;flex-wrap:wrap;">
                        @if(!$p->status)
                            <form method="POST" action="/financeiro/pagar/{{ $p->id }}/baixar">@csrf<button type="submit" class="btn-secondary">Pagar</button></form>
                        @endif
                        <form method="POST" action="/financeiro/pagar/{{ $p->id }}" onsubmit="return confirm('Excluir conta a pagar?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Sem lançamentos.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:.5rem;">{{ $pagar->links() }}</div>
    </div>
</div>
@endsection
