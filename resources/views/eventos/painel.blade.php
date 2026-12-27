@extends('layouts.painel')
@section('title', 'Chope para Eventos')
@section('content')
<div class="card">
    <h3>Pedidos de Eventos ({{ $pedidos->count() }})</h3>
    <table>
        <thead><tr><th>Código</th><th>Cliente</th><th>Data</th><th>Litros</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($pedidos as $p)
            <tr>
                <td>{{ $p->codigo_publico }}</td>
                <td>{{ $p->cliente_nome }}</td>
                <td>{{ $p->data_evento->format('d/m/Y') }}</td>
                <td>{{ $p->litros_solicitados }} L</td>
                <td>{{ $p->status }}</td>
                <td><a href="/eventos/pedidos/{{ $p->id }}/pdf" target="_blank">PDF</a> · <a href="/proposta/{{ $p->token_aprovacao }}" target="_blank">Link Cliente</a></td>
            </tr>
        @empty
            <tr><td colspan="6">Nenhum pedido de evento cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="grid">
    <div class="card"><h3>Barris ({{ $barris->count() }})</h3><ul>@forelse($barris as $b)<li>{{ $b->codigo }} — {{ $b->capacidade_litros }}L ({{ $b->status }})</li>@empty<li>Nenhum barril.</li>@endforelse</ul></div>
    <div class="card"><h3>Chopeiras ({{ $chopeiras->count() }})</h3><ul>@forelse($chopeiras as $c)<li>{{ $c->codigo }} — {{ $c->modelo }} ({{ $c->status }})</li>@empty<li>Nenhuma chopeira.</li>@endforelse</ul></div>
    <div class="card"><h3>Lotes ({{ $lotes->count() }})</h3><ul>@forelse($lotes as $l)<li>{{ $l->codigo_lote }} — {{ $l->estilo }} ({{ $l->volume_disponivel_litros }}L)</li>@empty<li>Nenhum lote.</li>@endforelse</ul></div>
</div>
@endsection
