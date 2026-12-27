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
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
            <h3 style="margin:0;">Produtos Cadastrados ({{ $produtos->total() }})</h3>
            <form method="GET" action="/produtos/painel" style="display:flex;gap:.4rem;">
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Buscar produto..." style="margin:0;width:190px;">
                <button type="submit">Buscar</button>
            </form>
        </div>
        <table>
            <thead><tr><th>ID</th><th>Nome</th><th>Valor</th><th>Ações</th></tr></thead>
            <tbody>
            @forelse($produtos as $p)
                <tr>
                    <td>{{ $p->id }}</td>
                    <td>{{ $p->nome }}</td>
                    <td>R$ {{ number_format($p->valor_venda, 2, ',', '.') }}</td>
                    <td>
                        <form method="POST" action="/produtos/painel/{{ $p->id }}" onsubmit="return confirm('Excluir este produto?');" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhum produto cadastrado.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="margin-top:.75rem;">{{ $produtos->links() }}</div>
    </div>
</div>
@endsection
