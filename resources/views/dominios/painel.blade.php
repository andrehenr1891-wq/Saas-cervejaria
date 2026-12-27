@extends('layouts.painel')
@section('title', 'Domínios Próprios')
@section('content')
<div class="card">
    <h3>Domínios da Cervejaria ({{ $dominios->count() }})</h3>
    <table>
        <thead><tr><th>Host</th><th>Tipo</th><th>Situação</th><th>Token TXT</th></tr></thead>
        <tbody>
        @forelse($dominios as $d)
            <tr><td>{{ $d->host }}</td><td>{{ $d->tipo }}</td><td>{{ $d->situacao }}</td><td><code>{{ $d->token_verificacao }}</code></td></tr>
        @empty
            <tr><td colspan="4">Nenhum domínio cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
