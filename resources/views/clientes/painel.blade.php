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
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
            <h3 style="margin:0;">Clientes Cadastrados ({{ $clientes->total() }})</h3>
            <form method="GET" action="/clientes/painel" style="display:flex;gap:.4rem;">
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Buscar nome ou CPF/CNPJ..." style="margin:0;width:210px;">
                <button type="submit">Buscar</button>
            </form>
        </div>
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>CPF/CNPJ</th><th>Bairro</th><th>Ações</th></tr></thead>
            <tbody>
            @forelse($clientes as $c)
                <tr>
                    <td>{{ $c->id }}</td>
                    <td colspan="3">
                        <form method="POST" action="/clientes/painel/{{ $c->id }}" style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="razao_social" value="{{ $c->razao_social }}" required style="width:150px;margin:0;padding:.25rem .45rem;">
                            <input type="text" name="cpf_cnpj" value="{{ $c->cpf_cnpj }}" placeholder="CPF/CNPJ" style="width:125px;margin:0;padding:.25rem .45rem;">
                            <input type="text" name="bairro" value="{{ $c->bairro }}" placeholder="Bairro" style="width:105px;margin:0;padding:.25rem .45rem;">
                            <button type="submit" class="btn-secondary">Salvar</button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" action="/clientes/painel/{{ $c->id }}" onsubmit="return confirm('Excluir este cliente?');" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Nenhum cliente cadastrado.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:.75rem;">{{ $clientes->links() }}</div>
    </div>
</div>
@endsection
