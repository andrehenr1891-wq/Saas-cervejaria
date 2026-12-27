@extends('layouts.painel')
@section('title', 'Centro de Operações — Visão Geral')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
    <div>
        <strong>Período de Análise</strong>
        <span class="muted" style="margin-left:8px;">Dados consolidados da cervejaria ativa</span>
    </div>
    <div style="display:flex;gap:.45rem;flex-wrap:wrap;">
        <a href="/gestao/indicadores?periodo=7d" class="btn {{ ($periodo ?? '30d') === '7d' ? '' : 'btn-secondary' }}">7 dias</a>
        <a href="/gestao/indicadores?periodo=30d" class="btn {{ ($periodo ?? '30d') === '30d' ? '' : 'btn-secondary' }}">30 dias</a>
        <a href="/gestao/indicadores?periodo=12m" class="btn {{ ($periodo ?? '30d') === '12m' ? '' : 'btn-secondary' }}">12 meses</a>
        <a href="/financeiro/exportar/pdf?periodo={{ $periodo ?? '30d' }}" target="_blank" class="btn btn-amber">DRE PDF</a>
    </div>
</div>

@if($indicadores['lotes_vencendo'] > 0 || $indicadores['barris_parados'] > 0 || ($indicadores['insumos_baixos'] ?? 0) > 0)
<div class="card" style="border-left:4px solid #FFAE22;">
    <strong>Alertas Operacionais:</strong>
    <div style="display:flex;flex-wrap:wrap;gap:.75rem;margin-top:.4rem;">
        @if($indicadores['lotes_vencendo'] > 0)
            <span class="badge badge-amber">{{ $indicadores['lotes_vencendo'] }} lote(s) vencendo em 7 dias</span>
        @endif
        @if($indicadores['barris_parados'] > 0)
            <span class="badge badge-amber">{{ $indicadores['barris_parados'] }} barril(is) fora há +5 dias</span>
        @endif
        @if(($indicadores['insumos_baixos'] ?? 0) > 0)
            <span class="badge badge-amber">{{ $indicadores['insumos_baixos'] }} insumo(s) abaixo do mínimo</span>
        @endif
    </div>
</div>
@endif

<div class="grid">
    <div class="card"><div class="muted">Lotes em Andamento (OPs)</div><h2 style="color:#FFAE22;margin:.3rem 0;">{{ $indicadores['ops_em_andamento'] ?? 0 }}</h2></div>
    <div class="card"><div class="muted">Volume Produzido</div><h2 style="color:#FFAE22;margin:.3rem 0;">{{ number_format($indicadores['litros_produzidos'], 1, ',', '.') }} L</h2></div>
    <div class="card"><div class="muted">Estoque de Insumos</div><h2 style="color:#08C6D1;margin:.3rem 0;">{{ $indicadores['insumos_total'] ?? 0 }} itens</h2></div>
    <div class="card"><div class="muted">Barris em Circulação</div><h2 style="color:#FFAE22;margin:.3rem 0;">{{ $indicadores['barris_fora'] }} / {{ $indicadores['barris_total'] }}</h2></div>
    <div class="card"><div class="muted">Eventos Programados</div><h2 style="color:#08C6D1;margin:.3rem 0;">{{ $indicadores['eventos_programados'] ?? 0 }}</h2></div>
    <div class="card"><div class="muted">Receita Bruta Total</div><h2 style="color:#08C6D1;margin:.3rem 0;">R$ {{ number_format($indicadores['receita_bruta_total'], 2, ',', '.') }}</h2></div>
    <div class="card"><div class="muted">Contas a Receber / Pagar</div><h3 style="margin:.45rem 0;">R$ {{ number_format($indicadores['contas_receber_abertas'], 2, ',', '.') }} / R$ {{ number_format($indicadores['contas_pagar_abertas'], 2, ',', '.') }}</h3></div>
    <div class="card"><div class="muted">Resultado Operacional</div><h2 style="color:{{ ($indicadores['resultado_financeiro'] ?? 0) >= 0 ? '#10B981' : '#DC2626' }};margin:.3rem 0;">R$ {{ number_format($indicadores['resultado_financeiro'] ?? 0, 2, ',', '.') }}</h2></div>
</div>

<div class="grid">
    <div class="card">
        <h3>Financeiro &amp; Eventos (R$)</h3>
        <canvas id="chartFinanceiro" height="180"></canvas>
    </div>
    <div class="card">
        <h3>Barris por Status</h3>
        <canvas id="chartBarris" height="180"></canvas>
    </div>
</div>

<div class="card">
    <h3>Calculadora Rápida de Chope para Eventos</h3>
    <div class="grid">
        <div><label>Convidados</label><input type="number" id="calc-pessoas" value="100" min="1" oninput="calcChope()"></div>
        <div><label>Duração (horas)</label><input type="number" id="calc-horas" value="5" min="1" oninput="calcChope()"></div>
        <div><label>Consumo (L/pessoa/hora)</label><input type="number" step="0.1" id="calc-consumo" value="0.3" oninput="calcChope()"></div>
    </div>
    <p id="calc-resultado" style="font-weight:700;color:#08C6D1;margin:0;"></p>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartFinanceiro'), {
    type: 'bar',
    data: {
        labels: ['Receita Eventos', 'Receita Revenda', 'Custos Eventos', 'A Receber', 'A Pagar'],
        datasets: [{
            label: 'R$',
            data: [
                {{ $indicadores['receita_eventos'] }},
                {{ $indicadores['receita_revenda'] }},
                {{ $indicadores['custo_eventos'] }},
                {{ $indicadores['contas_receber_abertas'] }},
                {{ $indicadores['contas_pagar_abertas'] }}
            ],
            backgroundColor: ['#08C6D1', '#FFAE22', '#52627A', '#0EA5E9', '#DC2626']
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

new Chart(document.getElementById('chartBarris'), {
    type: 'doughnut',
    data: {
        labels: ['Vazio', 'Cheio', 'Reservado', 'No Cliente', 'A Higienizar'],
        datasets: [{
            data: [
                {{ $indicadores['barris_por_status']['vazio'] }},
                {{ $indicadores['barris_por_status']['cheio'] }},
                {{ $indicadores['barris_por_status']['reservado'] }},
                {{ $indicadores['barris_por_status']['no_cliente'] }},
                {{ $indicadores['barris_por_status']['a_higienizar'] }}
            ],
            backgroundColor: ['#AAB6C5', '#10B981', '#FFAE22', '#DC2626', '#08C6D1']
        }]
    },
    options: { responsive: true }
});

function calcChope() {
    const p = Number(document.getElementById('calc-pessoas').value || 0);
    const h = Number(document.getElementById('calc-horas').value || 0);
    const c = Number(document.getElementById('calc-consumo').value || 0);
    const litros = Math.ceil(p * h * c);
    const barris50 = Math.floor(litros / 50);
    const resto = litros % 50;
    document.getElementById('calc-resultado').textContent = `Estimativa: ${litros} L (${barris50} barris de 50L${resto > 0 ? ' + ' + Math.ceil(resto / 30) + ' de 30L' : ''}).`;
}
calcChope();
</script>
@endsection
