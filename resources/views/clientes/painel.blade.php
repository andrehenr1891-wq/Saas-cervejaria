@extends('layouts.painel')
@section('title', 'Clientes')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Novo Cliente</h3>
        <form method="POST" action="/clientes/painel">
            @csrf
            <label>Razão Social / Nome</label><input type="text" name="razao_social" required>
            <label>Nome Fantasia</label><input type="text" name="nome_fantasia">
            <label>CPF / CNPJ</label><input type="text" name="cpf_cnpj">
            <label>Rua</label><input type="text" name="rua">
            <label>Número</label><input type="text" name="numero">
            <label>Bairro</label><input type="text" name="bairro">
            <label>CEP</label><input type="text" name="cep">
            <button type="submit">Cadastrar Cliente</button>
        </form>
    </div>
    <div class="card">
        <h3>Clientes Cadastrados ({{ $clientes->count() }})</h3>
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>CPF/CNPJ</th><th>Bairro</th></tr></thead>
            <tbody>
            @forelse($clientes as $c)
                <tr><td>{{ $c->id }}</td><td>{{ $c->nome_fantasia ?: $c->razao_social }}</td><td>{{ $c->cpf_cnpj }}</td><td>{{ $c->bairro }}</td></tr>
            @empty
                <tr><td colspan="4">Nenhum cliente cadastrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
