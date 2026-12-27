@extends('layouts.painel')
@section('title', 'Central de Alertas Operacionais')
@section('content')
<div class="card" style="margin-bottom:1rem;">
    <h3 style="margin:0;">Radar Operacional ({{ $totalAlertas }} pendência(s) detectada(s))</h3>
    <p class="muted" style="margin:.25rem 0 0;">Monitoramento automático de barris em clientes, validade de lotes, estoque mínimo, manutenção de chopeiras e vencimentos financeiros.</p>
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
