@extends('layouts.painel')
@section('title', 'Financeiro & Fluxo de Caixa')
@section('content')
<div class="grid">
    <div class="card"><div>Saldo Realizado</div><h2 style="color:#15803d;">R$ {{ number_format($saldoRealizado, 2, ',', '.') }}</h2></div>
    <div class="card"><div>Saldo Previsto</div><h2 style="color:#b45309;">R$ {{ number_format($saldoPrevisto, 2, ',', '.') }}</h2></div>
    <div class="card"><div>A Receber (Aberto)</div><h2 style="color:#0369a1;">R$ {{ number_format($totalReceberAberto, 2, ',', '.') }}</h2></div>
    <div class="card"><div>A Pagar (Aberto)</div><h2 style="color:#b91c1c;">R$ {{ number_format($totalPagarAberto, 2, ',', '.') }}</h2></div>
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
                    <td>{{ $r->referencia }}</td>
                    <td>{{ $r->data_vencimento }}</td>
                    <td>R$ {{ number_format($r->valor_integral, 2, ',', '.') }}</td>
                    <td><span class="badge">{{ $r->status ? 'Pago' : 'Aberto' }}</span></td>
                    <td>
                        @if(!$r->status)
                            <form method="POST" action="/financeiro/receber/{{ $r->id }}/baixar">@csrf<button type="submit" class="btn-secondary">Receber</button></form>
                        @else
                            OK
                        @endif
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
                    <td>{{ $p->referencia }}</td>
                    <td>{{ $p->data_vencimento }}</td>
                    <td>R$ {{ number_format($p->valor_integral, 2, ',', '.') }}</td>
                    <td><span class="badge">{{ $p->status ? 'Pago' : 'Aberto' }}</span></td>
                    <td>
                        @if(!$p->status)
                            <form method="POST" action="/financeiro/pagar/{{ $p->id }}/baixar">@csrf<button type="submit" class="btn-secondary">Pagar</button></form>
                        @else
                            OK
                        @endif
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
