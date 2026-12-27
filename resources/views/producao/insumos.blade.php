@extends('layouts.painel')
@section('title', 'Estoque Inteligente de Insumos')
@section('content')
@if($alertasMinimo->count() > 0)
    <div class="card" style="border-left:4px solid #FFAE22;">
        <strong style="color:#FFAE22">Alerta de Ponto de Reposição ({{ $alertasMinimo->count() }} insumos abaixo do mínimo):</strong>
        <ul style="margin:6px 0 0;padding-left:18px;">
            @foreach($alertasMinimo as $al)
                <li><strong>{{ $al->nome }}</strong>: saldo {{ $al->saldo_atual }} {{ $al->unidade }} (mínimo: {{ $al->estoque_minimo }} {{ $al->unidade }})</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid">
    <div class="card">
        <h3>Cadastrar Insumo</h3>
        <form method="POST" action="/producao/insumos">
            @csrf
            <label>Nome do Insumo</label><input type="text" name="nome" required placeholder="Malte Pilsen Agrária">
            <div class="grid">
                <div>
                    <label>Categoria</label>
                    <select name="categoria">
                        <option value="malte">Malte</option>
                        <option value="lupulo">Lúpulo</option>
                        <option value="levedura">Levedura</option>
                        <option value="adjunto">Adjunto</option>
                        <option value="embalagem">Embalagem</option>
                    </select>
                </div>
                <div><label>Unidade</label><input type="text" name="unidade" value="kg" required></div>
                <div><label>Estoque Mínimo</label><input type="number" step="0.001" name="estoque_minimo" value="10" required></div>
                <div><label>Custo Inicial (R$)</label><input type="number" step="0.01" name="custo_medio" value="0"></div>
            </div>
            <button type="submit">Salvar Insumo</button>
        </form>
    </div>

    <div class="card">
        <h3>Saldo de Insumos ({{ $insumos->count() }})</h3>
        <table>
            <thead><tr><th>Insumo</th><th>Categoria</th><th>Saldo</th><th>Mínimo</th><th>Custo Médio</th><th>Movimentar</th></tr></thead>
            <tbody>
                @forelse($insumos as $i)
                    <tr>
                        <td><strong>{{ $i->nome }}</strong></td>
                        <td>{{ ucfirst($i->categoria) }}</td>
                        <td style="color:{{ $i->abaixoDoMinimo() ? '#dc2626' : '#15803d' }};font-weight:700">{{ $i->saldo_atual }} {{ $i->unidade }}</td>
                        <td>{{ $i->estoque_minimo }} {{ $i->unidade }}</td>
                        <td>R$ {{ number_format($i->custo_medio, 2, ',', '.') }}</td>
                        <td>
                            <form method="POST" action="/producao/insumos/{{ $i->id }}/movimentar" style="display:flex;gap:4px;flex-wrap:wrap">
                                @csrf
                                <select name="tipo" style="width:95px;margin:0;padding:.3rem">
                                    <option value="entrada">Entrada</option>
                                    <option value="baixa_op">Baixa OP</option>
                                    <option value="ajuste">Ajuste</option>
                                </select>
                                <input type="number" step="0.001" name="quantidade" placeholder="Qtd" required style="width:70px;margin:0;padding:.3rem">
                                <input type="number" step="0.01" name="custo_unitario" placeholder="R$/un" style="width:70px;margin:0;padding:.3rem">
                                <input type="text" name="lote_fornecedor" placeholder="Lote" style="width:80px;margin:0;padding:.3rem">
                                <button type="submit" class="btn-secondary">Lançar</button>
                            </form>
                            <details style="margin-top:.3rem;">
                                <summary style="cursor:pointer;font-size:.8rem;">Editar / Excluir</summary>
                                <form method="POST" action="/producao/insumos/{{ $i->id }}" style="display:flex;gap:.25rem;flex-wrap:wrap;margin-top:.25rem;">
                                    @csrf @method('PUT')
                                    <input type="text" name="nome" value="{{ $i->nome }}" required style="width:110px;margin:0;padding:.2rem;">
                                    <select name="categoria" style="width:90px;margin:0;padding:.2rem;">
                                        @foreach(['malte','lupulo','levedura','adjunto','embalagem'] as $cat)
                                            <option value="{{ $cat }}" @selected($i->categoria === $cat)>{{ ucfirst($cat) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="unidade" value="{{ $i->unidade }}" required style="width:45px;margin:0;padding:.2rem;">
                                    <input type="number" step="0.001" name="estoque_minimo" value="{{ $i->estoque_minimo }}" required style="width:65px;margin:0;padding:.2rem;">
                                    <button type="submit" class="btn-secondary">Salvar</button>
                                </form>
                                <form method="POST" action="/producao/insumos/{{ $i->id }}" onsubmit="return confirm('Excluir insumo {{ $i->nome }}?');" style="margin-top:.25rem;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-danger">Excluir</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Nenhum insumo cadastrado ainda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
