@extends('layouts.painel')
@section('title', 'Central de Alertas Operacionais')
@section('content')
<div class="card" style="margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h3 style="margin:0;">Central de Alertas &amp; Radar Operacional ({{ $alertasSistema->where('lido', false)->count() }} não lido(s))</h3>
        <p class="muted" style="margin:.25rem 0 0;">Alertas automáticos para pedidos do site, revendedores, agenda, estoque, manutenção e financeiro.</p>
    </div>
    @if($alertasSistema->where('lido', false)->count() > 0)
        <form method="POST" action="/gestao/alertas/ler-todos">
            @csrf
            <button type="submit" class="btn-secondary">Marcar Todos como Lidos</button>
        </form>
    @endif
</div>

<div class="card" style="margin-bottom:1rem;">
    <table>
        <thead><tr><th>Nível</th><th>Categoria</th><th>Alerta</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($alertasSistema as $al)
            <tr>
                <td><span class="badge" style="{{ $al->nivel === 'urgente' ? 'background:#fee2e2;color:#991b1b;' : '' }}">{{ strtoupper($al->nivel) }}</span></td>
                <td>{{ strtoupper($al->categoria) }}</td>
                <td><strong>{{ $al->titulo }}</strong><br><small class="muted">{{ $al->mensagem }}</small></td>
                <td>{{ $al->lido ? 'Lido' : 'Não lido' }}</td>
                <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                    @if($al->url_destino)
                        <a href="{{ $al->url_destino }}" class="btn-secondary" style="text-decoration:none;padding:6px 10px;border-radius:6px;">Abrir</a>
                    @endif
                    @if(!$al->lido)
                        <form method="POST" action="/gestao/alertas/{{ $al->id }}/lido">
                            @csrf
                            <button type="submit">Marcar Lido</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum alerta pendente no momento.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid">
    <div class="card">
        <h3>Barris/Chopeiras em Clientes ({{ $ativosFora->count() }})</h3>
        <ul>
            @forelse($ativosFora as $a)
                <li><strong>{{ strtoupper($a['tipo']) }} {{ $a['codigo'] }}</strong> — {{ $a['cliente'] }} ({{ $a['dias_fora'] }} dias fora)</li>
            @empty
                <li>Nenhum ativo pendente fora da fábrica.</li>
            @endforelse
        </ul>
    </div>

    <div class="card">
        <h3>Lotes Próximos do Vencimento ({{ $lotesVencendo->count() }})</h3>
        <ul>
            @forelse($lotesVencendo as $l)
                <li><strong>{{ $l->codigo_lote }}</strong> ({{ $l->estilo }}) — vence em {{ $l->data_validade?->format('d/m/Y') }}</li>
            @empty
                <li>Nenhum lote próximo do vencimento.</li>
            @endforelse
        </ul>
    </div>

    <div class="card">
        <h3>Insumos Abaixo do Mínimo ({{ $insumosBaixos->count() }})</h3>
        <ul>
            @forelse($insumosBaixos as $ins)
                <li><strong>{{ $ins->nome }}</strong> — saldo {{ $ins->saldo_atual }} {{ $ins->unidade }} (mín. {{ $ins->estoque_minimo }})</li>
            @empty
                <li>Todos os insumos estão acima do estoque mínimo.</li>
            @endforelse
        </ul>
    </div>

    <div class="card">
        <h3>Manutenções &amp; Vencimentos (7 dias)</h3>
        <p class="muted">Manutenções preventivas: <strong>{{ $manutencoesVencidas->count() }}</strong> · Contas a receber: <strong>{{ $contasReceber->count() }}</strong> · Contas a pagar: <strong>{{ $contasPagar->count() }}</strong></p>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem;">
            <a href="/eventos/painel" class="btn-secondary" style="text-decoration:none;padding:6px 12px;border-radius:6px;">Ver Eventos</a>
            <a href="/producao/insumos" class="btn-secondary" style="text-decoration:none;padding:6px 12px;border-radius:6px;">Ver Insumos</a>
            <a href="/financeiro/painel" class="btn-secondary" style="text-decoration:none;padding:6px 12px;border-radius:6px;">Ver Financeiro</a>
        </div>
    </div>
</div>
@endsection
