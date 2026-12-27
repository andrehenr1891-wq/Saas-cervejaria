@extends('layouts.painel')
@section('title', 'Produtos & Catálogo')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Novo Produto (Cerveja / Chope)</h3>
        <form method="POST" action="/produtos/painel">
            @csrf
            <label>Nome</label><input type="text" name="nome" required placeholder="Ex.: Chope Pilsen 50L">
            <label>Descrição</label><textarea name="descricao" rows="3"></textarea>
            <label>Valor de Venda (R$)</label><input type="number" step="0.01" name="valor_venda" required>
            <button type="submit">Cadastrar Produto</button>
        </form>
    </div>
    <div class="card">
        <h3>Produtos Cadastrados ({{ $produtos->count() }})</h3>
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>Valor</th></tr></thead>
            <tbody>
            @forelse($produtos as $p)
                <tr><td>{{ $p->id }}</td><td>{{ $p->nome }}</td><td>R$ {{ number_format($p->valor_venda, 2, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="3">Nenhum produto cadastrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
