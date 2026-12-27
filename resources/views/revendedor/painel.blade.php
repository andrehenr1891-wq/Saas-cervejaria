@extends('layouts.painel')
@section('title', 'Portal de Revendedores')
@section('content')
<div class="card">
    <h3>Revendedores ({{ $revendedores->count() }})</h3>
    <table>
        <thead><tr><th>Razão Social</th><th>CNPJ</th><th>E-mail</th><th>Portal</th></tr></thead>
        <tbody>
        @forelse($revendedores as $r)
            <tr><td>{{ $r->razao_social }}</td><td>{{ $r->cpf_cnpj }}</td><td>{{ $r->email }}</td><td><a href="/revendedor/{{ $r->token_portal }}" target="_blank">Abrir Portal</a></td></tr>
        @empty
            <tr><td colspan="4">Nenhum revendedor cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
