@extends('layouts.painel')
@section('title', 'Plataforma — Financeiro & Assinaturas')
@section('content')
<div class="grid">
    <div class="card"><div>MRR</div><h2 style="color:#15803d;">R$ {{ number_format($mrr, 2, ',', '.') }}</h2></div>
    <div class="card"><div>ARR Projetado</div><h2 style="color:#0369a1;">R$ {{ number_format($arr, 2, ',', '.') }}</h2></div>
    <div class="card"><div>Ticket Médio</div><h2 style="color:#b45309;">R$ {{ number_format($ticketMedio, 2, ',', '.') }}</h2></div>
    <div class="card"><div>Realizado / Previsto (Mês)</div><h3 style="margin:.4rem 0;">R$ {{ number_format($receitaRealizadaMes, 2, ',', '.') }} / R$ {{ number_format($receitaPrevistaMes, 2, ',', '.') }}</h3></div>
    <div class="card"><div>Inadimplência / Churn</div><h2 style="color:#dc2626;">{{ $inadimplenciaPct }}% / {{ $churnPct }}%</h2></div>
</div>

<div class="card">
    <h3>Receita Realizada nos Últimos 6 Meses</h3>
    <canvas id="chartReceitaSaas" height="90"></canvas>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartReceitaSaas'), {
    type: 'bar',
    data: {
        labels: @json(array_column($historico6Meses, 'label')),
        datasets: [{ label: 'Receita (R$)', data: @json(array_column($historico6Meses, 'valor')), backgroundColor: '#08C6D1' }]
    },
    options: { responsive: true }
});
</script>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
        <h3 style="margin:0">Assinaturas Recorrentes</h3>
        <form method="GET" action="/admin/financeiro" style="display:flex;gap:8px;flex-wrap:wrap">
            <select name="status" style="margin:0;width:auto">
                <option value="">Todos Status</option>
                <option value="ativa" @selected(request('status') === 'ativa')>Ativa</option>
                <option value="inadimplente" @selected(request('status') === 'inadimplente')>Inadimplente</option>
                <option value="cancelada" @selected(request('status') === 'cancelada')>Cancelada</option>
                <option value="pendente" @selected(request('status') === 'pendente')>Pendente</option>
            </select>
            <select name="provedor" style="margin:0;width:auto">
                <option value="">Todos Gateways</option>
                <option value="asaas" @selected(request('provedor') === 'asaas')>Asaas</option>
                <option value="mercadopago" @selected(request('provedor') === 'mercadopago')>Mercado Pago</option>
                <option value="stripe" @selected(request('provedor') === 'stripe')>Stripe</option>
                <option value="pagarme" @selected(request('provedor') === 'pagarme')>Pagar.me</option>
            </select>
            <button type="submit">Filtrar</button>
        </form>
    </div>

    <table>
        <thead><tr><th>Cervejaria</th><th>Plano</th><th>Gateway</th><th>Valor</th><th>Status</th><th>Próx. Cobrança / Carência</th><th>Ações</th></tr></thead>
        <tbody>
            @forelse($assinaturas as $a)
                <tr>
                    <td>{{ $a->empresa?->nome_fantasia ?? $a->empresa?->razao_social ?? ('Empresa #' . $a->empresa_id) }}</td>
                    <td>{{ $a->plano?->nome ?? '-' }}</td>
                    <td>{{ strtoupper($a->provedor) }}</td>
                    <td>R$ {{ number_format($a->valor_cobrado, 2, ',', '.') }}</td>
                    <td><span class="badge">{{ ucfirst($a->status) }}</span></td>
                    <td>
                        {{ $a->proxima_cobranca?->format('d/m/Y') ?? '-' }}
                        @if($a->carencia_ate)
                            <br><small>Carência até {{ $a->carencia_ate->format('d/m/Y') }}</small>
                        @endif
                    </td>
                    <td style="display:flex;gap:6px;flex-wrap:wrap">
                        <form method="POST" action="/admin/financeiro/assinaturas/{{ $a->id }}/carencia" style="display:flex;gap:4px">
                            @csrf
                            <input type="number" name="dias" value="7" min="1" max="90" style="width:60px;margin:0;padding:.3rem">
                            <button type="submit" class="btn-secondary">+Carência</button>
                        </form>
                        <form method="POST" action="/admin/financeiro/assinaturas/{{ $a->id }}/reprocessar">
                            @csrf
                            <button type="submit" class="btn-secondary">Reprocessar</button>
                        </form>
                        <form method="POST" action="/admin/financeiro/assinaturas/{{ $a->id }}/status">
                            @csrf
                            <input type="hidden" name="status" value="{{ $a->status === 'ativa' ? 'cancelada' : 'ativa' }}">
                            <button type="submit" class="{{ $a->status === 'ativa' ? 'btn-danger' : '' }}">{{ $a->status === 'ativa' ? 'Suspender' : 'Reativar' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Nenhuma assinatura encontrada.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div style="margin-top:10px">{{ $assinaturas->links() }}</div>
</div>

<div class="grid">
    <div class="card">
        <h3>Faturas Recentes</h3>
        <table>
            <thead><tr><th>ID</th><th>Empresa</th><th>Valor</th><th>Vencimento</th><th>Status</th><th>Ação</th></tr></thead>
            <tbody>
                @forelse($faturas as $f)
                    <tr>
                        <td>#{{ $f->id }}</td>
                        <td>Empresa #{{ $f->empresa_id }}</td>
                        <td>R$ {{ number_format((float) $f->valor, 2, ',', '.') }}</td>
                        <td>{{ $f->vencimento }}</td>
                        <td>{{ ucfirst($f->status) }}</td>
                        <td>
                            @if($f->status !== 'paga')
                                <form method="POST" action="/admin/financeiro/faturas/{{ $f->id }}/pagar-manual">
                                    @csrf
                                    <button type="submit" class="btn-secondary">Baixar Manual</button>
                                </form>
                            @else
                                Pago
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Nenhuma fatura registrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Cupons de Retenção &amp; Aquisição</h3>
        <form method="POST" action="/admin/financeiro/cupons">
            @csrf
            <div class="grid">
                <div><label>Código</label><input type="text" name="codigo" required placeholder="VOLTA20"></div>
                <div>
                    <label>Tipo</label>
                    <select name="tipo">
                        <option value="percentual">Percentual (%)</option>
                        <option value="fixo">Valor Fixo (R$)</option>
                    </select>
                </div>
                <div><label>Valor</label><input type="number" step="0.01" name="valor" required></div>
                <div><label>Validade</label><input type="date" name="validade_ate"></div>
                <div><label>Limite de Usos</label><input type="number" name="limite_usos" min="1"></div>
            </div>
            <button type="submit">Salvar Cupom</button>
        </form>
        <table>
            <thead><tr><th>Código</th><th>Desconto</th><th>Usos</th><th>Status</th><th>Ação</th></tr></thead>
            <tbody>
                @foreach($cupons as $c)
                    <tr>
                        <td><code>{{ $c->codigo }}</code></td>
                        <td>{{ $c->tipo === 'percentual' ? $c->valor . '%' : 'R$ ' . number_format($c->valor, 2, ',', '.') }}</td>
                        <td>{{ $c->usos_atuais }}{{ $c->limite_usos ? '/' . $c->limite_usos : '' }}</td>
                        <td>{{ $c->ativo ? 'Ativo' : 'Inativo' }}</td>
                        <td style="display:flex;gap:4px;flex-wrap:wrap">
                            <form method="POST" action="/admin/financeiro/cupons/{{ $c->id }}/toggle">
                                @csrf
                                <button type="submit" class="btn-secondary">{{ $c->ativo ? 'Desativar' : 'Ativar' }}</button>
                            </form>
                            <form method="POST" action="/admin/financeiro/cupons/{{ $c->id }}" onsubmit="return confirm('Excluir cupom?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger">Excluir</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
