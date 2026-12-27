@extends('layouts.painel')
@section('title', 'CRM & Recompra de Clientes')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <strong>Histórico Consolidado de Clientes</strong>
        <p style="margin:4px 0 0;color:#475569;font-size:.9rem">Identifique clientes recorrentes e reative quem não compra há mais de 60 dias.</p>
    </div>
    <div style="display:flex;gap:8px">
        <a href="/clientes/crm" class="btn {{ !$somenteInativos ? '' : 'btn-secondary' }}">Todos ({{ $linhas->count() }})</a>
        <a href="/clientes/crm?inativos_60d=1" class="btn {{ $somenteInativos ? '' : 'btn-secondary' }}">Sem pedido &gt; 60 dias</a>
    </div>
</div>

<div class="card">
    <table>
        <thead><tr><th>Cliente</th><th>Eventos</th><th>Litros Totais</th><th>Ticket Total</th><th>Última Compra</th><th>Reativação</th></tr></thead>
        <tbody>
            @forelse($linhas as $l)
                <tr>
                    <td><strong>{{ $l['cliente']->nome_fantasia ?: $l['cliente']->razao_social }}</strong></td>
                    <td>{{ $l['eventos_count'] }}</td>
                    <td>{{ number_format($l['litros_total'], 0, ',', '.') }} L</td>
                    <td>R$ {{ number_format($l['valor_total'], 2, ',', '.') }}</td>
                    <td>{{ $l['ultima_compra'] ? $l['ultima_compra']->format('d/m/Y') : 'Nunca comprou' }}</td>
                    <td>
                        @if($l['telefone'])
                            @php $w = preg_replace('/\D+/', '', $l['telefone']); @endphp
                            <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://wa.me/{{ $w }}?text={{ rawurlencode('Olá! Estamos com chopes frescos na cervejaria. Vamos programar seu próximo evento?') }}">WhatsApp</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Nenhum cliente encontrado para este filtro.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
