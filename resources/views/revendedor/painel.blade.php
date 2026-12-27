@extends('layouts.painel')
@section('title', 'Portal de Revendedores')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Nova Tabela de Preço</h3>
        <form method="POST" action="/revendedores/tabelas">
            @csrf
            <label>Nome da Tabela</label><input type="text" name="nome" required placeholder="Bares e Restaurantes">
            <label>Produto</label>
            <select name="itens[0][produto_id]" required>
                @foreach($produtos as $pr)
                    <option value="{{ $pr->id }}">{{ $pr->nome }}</option>
                @endforeach
            </select>
            <label>Preço Unitário (R$)</label><input type="number" step="0.01" name="itens[0][preco_unitario]" required>
            <label>Qtd. Mínima</label><input type="number" name="itens[0][quantidade_minima]" value="1" required>
            <button type="submit">Criar Tabela</button>
        </form>
    </div>

    <div class="card">
        <h3>Novo Revendedor</h3>
        <form method="POST" action="/revendedores">
            @csrf
            <label>Razão Social</label><input type="text" name="razao_social" required>
            <label>CNPJ</label><input type="text" name="cpf_cnpj" required>
            <label>E-mail</label><input type="email" name="email" required>
            <label>Tabela de Preço</label>
            <select name="tabela_preco_id" required>
                @foreach($tabelas as $tb)
                    <option value="{{ $tb->id }}">{{ $tb->nome }}</option>
                @endforeach
            </select>
            <button type="submit">Cadastrar Revendedor</button>
        </form>
    </div>
</div>

<div class="card">
    <h3>Tabelas de Preço ({{ $tabelas->count() }})</h3>
    <table>
        <thead><tr><th>Nome</th><th>Itens</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($tabelas as $tb)
            <tr>
                <td>{{ $tb->nome }}</td>
                <td>{{ $tb->itens->count() }} item(ns)</td>
                <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                    <form method="POST" action="/revendedores/tabelas/{{ $tb->id }}" style="display:flex;gap:.25rem;">
                        @csrf @method('PUT')
                        <input type="text" name="nome" value="{{ $tb->nome }}" required style="width:150px;margin:0;padding:.25rem;">
                        <button type="submit" class="btn-secondary">Salvar</button>
                    </form>
                    <form method="POST" action="/revendedores/tabelas/{{ $tb->id }}" onsubmit="return confirm('Excluir tabela {{ $tb->nome }}?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3">Nenhuma tabela de preço cadastrada.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Revendedores ({{ $revendedores->count() }})</h3>
    <table>
        <thead><tr><th>Razão Social</th><th>CNPJ</th><th>E-mail</th><th>Portal</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($revendedores as $r)
            <tr>
                <td>{{ $r->razao_social }}</td>
                <td>{{ $r->cpf_cnpj }}</td>
                <td>{{ $r->email }}</td>
                <td><a href="/revendedor/{{ $r->token_portal }}" target="_blank">Abrir Portal</a></td>
                <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                    <form method="POST" action="/revendedores/{{ $r->id }}" style="display:flex;gap:.25rem;flex-wrap:wrap;">
                        @csrf @method('PUT')
                        <input type="text" name="razao_social" value="{{ $r->razao_social }}" required style="width:120px;margin:0;padding:.25rem;">
                        <input type="email" name="email" value="{{ $r->email }}" required style="width:130px;margin:0;padding:.25rem;">
                        <input type="hidden" name="tabela_preco_id" value="{{ $r->tabela_preco_id }}">
                        <button type="submit" class="btn-secondary">Salvar</button>
                    </form>
                    <form method="POST" action="/revendedores/{{ $r->id }}" onsubmit="return confirm('Excluir revendedor {{ $r->razao_social }}?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum revendedor cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Pedidos de Revendedores ({{ $pedidos->total() }})</h3>
    <table>
        <thead><tr><th>Código</th><th>Valor Total</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($pedidos as $pd)
            <tr>
                <td>{{ $pd->codigo }}</td>
                <td>R$ {{ number_format($pd->valor_total, 2, ',', '.') }}</td>
                <td><span class="badge">{{ $pd->status }}</span></td>
                <td style="display:flex;gap:.35rem;">
                    <form method="POST" action="/revendedores/pedidos/{{ $pd->id }}/status">@csrf<input type="hidden" name="status" value="aprovado"><button type="submit" class="btn-secondary">Aprovar</button></form>
                    <form method="POST" action="/revendedores/pedidos/{{ $pd->id }}/status">@csrf<input type="hidden" name="status" value="faturado"><button type="submit">Faturar</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Nenhum pedido recebido pelo portal.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:.75rem;">{{ $pedidos->links() }}</div>
</div>
@endsection
