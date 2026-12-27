@extends('layouts.painel')
@section('title', 'Domínios Próprios')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Conectar Domínio Próprio</h3>
        <form method="POST" action="/dominios">
            @csrf
            <label>Host (ex.: www.suacervejaria.com.br)</label>
            <input type="text" name="host" required placeholder="www.suacervejaria.com.br">
            <button type="submit">Cadastrar Domínio</button>
        </form>
    </div>
    <div class="card">
        <h3>Domínios da Cervejaria ({{ $dominios->count() }})</h3>
        <table>
            <thead><tr><th>Host</th><th>Tipo</th><th>Situação</th><th>Token TXT</th><th>Ação</th></tr></thead>
            <tbody>
            @forelse($dominios as $d)
                <tr>
                    <td>{{ $d->host }}</td>
                    <td>{{ $d->tipo }}</td>
                    <td>{{ $d->situacao }}</td>
                    <td><code>{{ $d->token_verificacao }}</code></td>
                    <td>
                        @if($d->situacao !== 'verificado')
                            <form method="POST" action="/dominios/{{ $d->id }}/verificar" style="display:inline;">
                                @csrf
                                <button type="submit">Verificar DNS</button>
                            </form>
                        @else
                            Ativo
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Nenhum domínio cadastrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
