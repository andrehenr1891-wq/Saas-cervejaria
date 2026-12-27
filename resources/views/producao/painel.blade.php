@extends('layouts.painel')
@section('title', 'Produção Cervejeira')
@section('content')
<div class="card">
    <h3>Fichas Técnicas ({{ $fichas->count() }})</h3>
    <ul>@forelse($fichas as $f)<li>{{ $f->nome }} ({{ $f->estilo }}) — {{ $f->volume_padrao_litros }}L</li>@empty<li>Nenhuma ficha técnica cadastrada.</li>@endforelse</ul>
</div>
<div class="card">
    <h3>Ordens de Produção ({{ $ordens->count() }})</h3>
    <table>
        <thead><tr><th>OP</th><th>Estágio</th><th>Planejado</th><th>Envasado</th><th>Custo/L</th></tr></thead>
        <tbody>
        @forelse($ordens as $o)
            <tr><td>{{ $o->codigo_op }}</td><td>{{ $o->estagio }}</td><td>{{ $o->volume_planejado_litros }} L</td><td>{{ $o->volume_envasado_litros }} L</td><td>R$ {{ number_format($o->custo_por_litro, 2, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="5">Nenhuma ordem de produção cadastrada.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
