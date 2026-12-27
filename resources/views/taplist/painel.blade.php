@extends('layouts.painel')
@section('title', 'Taplist Digital & TV do Taproom')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;">
    <div>
        <h3 style="margin:0;">Taplist Digital ao Vivo</h3>
        @if($site)
            <p class="muted" style="margin:.25rem 0 0;">Tela TV / QR Code: <a href="/s/{{ $site->slug }}/taplist" target="_blank"><code>{{ url('/s/' . $site->slug . '/taplist') }}</code></a></p>
        @endif
    </div>
    @if($site)
        <a href="/s/{{ $site->slug }}/taplist" target="_blank" class="btn-secondary" style="text-decoration:none;padding:8px 14px;border-radius:8px;font-weight:700;">Abrir Modo TV / Público</a>
    @endif
</div>

<div class="card" style="margin-bottom:1rem;">
    <h3>Adicionar Torneira</h3>
    <form method="POST" action="/taplist">
        @csrf
        <div class="grid">
            <div><label>Nº Torneira</label><input type="number" name="numero_torneira" value="1" min="1" required></div>
            <div><label>Nome da Cerveja</label><input type="text" name="nome_cerveja" required placeholder="Cedros IPA"></div>
            <div><label>Estilo</label><input type="text" name="estilo" required placeholder="American IPA"></div>
            <div><label>ABV (%)</label><input type="number" step="0.1" name="abv" placeholder="6.4"></div>
            <div><label>IBU</label><input type="number" name="ibu" placeholder="55"></div>
            <div><label>Preço Copo (R$)</label><input type="number" step="0.01" name="preco_copo" placeholder="22.00"></div>
            <div>
                <label>Lote Vinculado (opcional)</label>
                <select name="lote_id">
                    <option value="">Nenhum</option>
                    @foreach($lotes as $lt)
                        <option value="{{ $lt->id }}">{{ $lt->codigo_lote }} — {{ $lt->estilo }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Status</label>
                <select name="status">
                    <option value="disponivel">Disponível</option>
                    <option value="ultimos_litros">Últimos Litros</option>
                    <option value="esgotado">Esgotado</option>
                </select>
            </div>
        </div>
        <button type="submit">Adicionar na Taplist</button>
    </form>
</div>

<div class="card">
    <h3>Torneiras Configuradas ({{ $torneiras->count() }})</h3>
    <table>
        <thead><tr><th>Torneira</th><th>Cerveja</th><th>Estilo</th><th>ABV / IBU</th><th>Preço</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($torneiras as $t)
            <tr>
                <td><strong>#{{ $t->numero_torneira }}</strong></td>
                <td>{{ $t->nome_cerveja }}</td>
                <td>{{ $t->estilo }}</td>
                <td>{{ $t->abv ? $t->abv . '%' : '-' }} / {{ $t->ibu ?: '-' }}</td>
                <td>{{ $t->preco_copo ? 'R$ ' . number_format($t->preco_copo, 2, ',', '.') : '-' }}</td>
                <td><span class="badge">{{ strtoupper(str_replace('_', ' ', $t->status)) }}</span></td>
                <td style="display:flex;gap:.3rem;flex-wrap:wrap;">
                    <form method="POST" action="/taplist/{{ $t->id }}" style="display:flex;gap:.25rem;flex-wrap:wrap;">
                        @csrf @method('PUT')
                        <input type="hidden" name="numero_torneira" value="{{ $t->numero_torneira }}">
                        <input type="text" name="nome_cerveja" value="{{ $t->nome_cerveja }}" required style="width:110px;margin:0;padding:.2rem;">
                        <input type="text" name="estilo" value="{{ $t->estilo }}" required style="width:90px;margin:0;padding:.2rem;">
                        <select name="status" style="width:115px;margin:0;padding:.2rem;">
                            @foreach(['disponivel','ultimos_litros','esgotado'] as $stT)
                                <option value="{{ $stT }}" @selected($t->status === $stT)>{{ ucfirst(str_replace('_', ' ', $stT)) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary">Salvar</button>
                    </form>
                    <form method="POST" action="/taplist/{{ $t->id }}" onsubmit="return confirm('Remover torneira?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Nenhuma torneira configurada ainda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
