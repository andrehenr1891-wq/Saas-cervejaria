@extends('layouts.painel')
@section('title', 'Simulador de Custo & Precificação Real')
@section('content')
<div class="card" style="margin-bottom:1rem;">
    <h3>Parâmetros de Simulação</h3>
    <form method="GET" action="/producao/precificacao" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end;">
        <div><label>Impostos / Taxas (%)</label><input type="number" step="0.1" name="imposto_pct" value="{{ $impostoPct }}" style="margin:0;width:140px;"></div>
        <div><label>Margem Evento / Varejo (%)</label><input type="number" step="0.1" name="margem_pct" value="{{ $margemPct }}" style="margin:0;width:160px;"></div>
        <div><label>Margem B2B Revenda (%)</label><input type="number" step="0.1" name="margem_b2b_pct" value="{{ $margemB2bPct }}" style="margin:0;width:160px;"></div>
        <button type="submit">Recalcular Preços</button>
    </form>
</div>

<div class="card">
    <h3>Precificação Sugerida por Ordem de Produção ({{ $simulacoes->count() }})</h3>
    <table>
        <thead><tr><th>OP</th><th>Estágio</th><th>Estilo / Receita</th><th>Custo/L</th><th>Venda/L Sugerida</th><th>Barril 30L</th><th>Barril 50L</th><th>B2B 50L</th></tr></thead>
        <tbody>
        @forelse($simulacoes as $s)
            <tr>
                <td><strong>{{ $s['op']->codigo_op }}</strong></td>
                <td><span class="badge {{ $s['op']->estagio === 'concluida' ? '' : 'badge-amber' }}">{{ ucfirst($s['op']->estagio) }}</span></td>
                <td>{{ $s['op']->fichaTecnica?->nome ?? '-' }} ({{ $s['op']->fichaTecnica?->estilo ?? '-' }})</td>
                <td>R$ {{ number_format($s['custo_litro'], 2, ',', '.') }}</td>
                <td><strong>R$ {{ number_format($s['preco_litro'], 2, ',', '.') }}</strong></td>
                <td>R$ {{ number_format($s['preco_30l'], 2, ',', '.') }}</td>
                <td>R$ {{ number_format($s['preco_50l'], 2, ',', '.') }}</td>
                <td>R$ {{ number_format($s['preco_b2b_50l'], 2, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Crie ao menos uma Ordem de Produção em Produção &amp; Tanques para simular a precificação real.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
