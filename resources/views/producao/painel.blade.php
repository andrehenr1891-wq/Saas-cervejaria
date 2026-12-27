@extends('layouts.painel')
@section('title', 'Produção Cervejeira')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Nova Ficha Técnica</h3>
        <form method="POST" action="/producao/fichas">
            @csrf
            <label>Nome</label><input type="text" name="nome" required placeholder="American IPA">
            <label>Estilo</label><input type="text" name="estilo" required placeholder="IPA">
            <label>Volume Padrão (L)</label><input type="number" step="1" name="volume_padrao_litros" value="200" required>
            <label>Validade (dias)</label><input type="number" name="validade_dias" value="60" required>
            <button type="submit">Criar Ficha Técnica</button>
        </form>
    </div>

    <div class="card">
        <h3>Nova Ordem de Produção (OP)</h3>
        <form method="POST" action="/producao/ordens">
            @csrf
            <label>Ficha Técnica</label>
            <select name="ficha_tecnica_id" required>
                @foreach($fichas as $f)
                    <option value="{{ $f->id }}">{{ $f->nome }} ({{ $f->estilo }})</option>
                @endforeach
            </select>
            <label>Volume Planejado (L)</label><input type="number" step="1" name="volume_planejado_litros" value="200" required>
            <label>Custo Operacional (R$)</label><input type="number" step="0.01" name="custo_operacional" value="0">
            <label>Insumo Principal</label><input type="text" name="insumos[0][nome_insumo]" placeholder="Malte Pilsen" required>
            <label>Lote do Fornecedor</label><input type="text" name="insumos[0][lote_fornecedor]" placeholder="MALT-001" required>
            <label>Qtd (kg)</label><input type="number" step="0.01" name="insumos[0][quantidade_utilizada]" value="40" required>
            <label>Custo Insumo (R$)</label><input type="number" step="0.01" name="insumos[0][custo_total]" value="300" required>
            <button type="submit">Abrir Ordem de Produção</button>
        </form>
    </div>
</div>

<div class="card">
    <h3>Rastreabilidade (Do Insumo ao Cliente)</h3>
    <form method="GET" action="/producao/painel" style="display:flex;gap:.5rem;max-width:480px;">
        <input type="text" name="lote_fornecedor" value="{{ $loteFornecedor ?? '' }}" placeholder="Digite o lote do fornecedor (ex.: MALT-001)" style="margin:0;">
        <button type="submit">Rastrear</button>
    </form>
    @if(!empty($rastreio))
        <div style="margin-top:.75rem;padding:.75rem;background:#f8fafc;border-radius:6px;">
            <strong>Lote Fornecedor:</strong> {{ $rastreio['lote_fornecedor'] }} |
            <strong>Barris:</strong> {{ implode(', ', $rastreio['barris']) ?: 'Nenhum' }} |
            <strong>Clientes/Eventos:</strong> {{ collect($rastreio['clientes_eventos'])->pluck('cliente')->implode(', ') ?: 'Nenhum' }}
        </div>
    @endif
</div>

<div class="card">
    <h3>Ordens de Produção ({{ $ordens->total() }})</h3>
    <table>
        <thead><tr><th>OP</th><th>Estágio</th><th>Planejado</th><th>Perdas</th><th>Envasado</th><th>Custo/L</th><th>Próxima Ação</th></tr></thead>
        <tbody>
        @forelse($ordens as $o)
            @php
                $prox = ['planejada'=>'brassagem','brassagem'=>'fermentacao','fermentacao'=>'maturacao','maturacao'=>'envase'][$o->estagio] ?? null;
            @endphp
            <tr>
                <td>{{ $o->codigo_op }}</td>
                <td><span class="badge">{{ $o->estagio }}</span></td>
                <td>{{ $o->volume_planejado_litros }} L</td>
                <td>{{ $o->perdas_litros }} L</td>
                <td>{{ $o->volume_envasado_litros }} L</td>
                <td>R$ {{ number_format($o->custo_por_litro, 2, ',', '.') }}</td>
                <td>
                    @if($prox)
                        <form method="POST" action="/producao/ordens/{{ $o->id }}/etapa" style="display:flex;gap:.3rem;align-items:center;">
                            @csrf
                            <input type="hidden" name="etapa" value="{{ $prox }}">
                            <input type="number" step="0.1" name="perda_litros" value="0" placeholder="Perda L" style="margin:0;width:70px;">
                            <button type="submit" class="btn-secondary">Ir p/ {{ ucfirst($prox) }}</button>
                        </form>
                    @elseif($o->estagio === 'envase')
                        <form method="POST" action="/producao/ordens/{{ $o->id }}/concluir" style="display:inline;">
                            @csrf
                            <button type="submit">Concluir Envase &amp; Gerar Lote</button>
                        </form>
                    @else
                        Concluída
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Nenhuma ordem de produção cadastrada.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:.75rem;">{{ $ordens->links() }}</div>
</div>
@endsection
