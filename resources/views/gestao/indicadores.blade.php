@extends('layouts.painel')
@section('title', 'Indicadores & Gráficos da Cervejaria')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
    <strong>Período de Análise:</strong>
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
        <a href="/gestao/indicadores?periodo=7d" class="btn {{ ($periodo ?? '30d') === '7d' ? '' : 'btn-secondary' }}">7 dias</a>
        <a href="/gestao/indicadores?periodo=30d" class="btn {{ ($periodo ?? '30d') === '30d' ? '' : 'btn-secondary' }}">30 dias</a>
        <a href="/gestao/indicadores?periodo=12m" class="btn {{ ($periodo ?? '30d') === '12m' ? '' : 'btn-secondary' }}">12 meses</a>
        <a href="/financeiro/exportar/pdf?periodo={{ $periodo ?? '30d' }}" target="_blank" class="btn-secondary btn">DRE PDF</a>
    </div>
</div>
@if($indicadores['lotes_vencendo'] > 0 || $indicadores['barris_parados'] > 0)
<div class="card" style="border-left:4px solid #dc2626;background:#fef2f2;">
    <strong>Alertas Operacionais:</strong>
    @if($indicadores['lotes_vencendo'] > 0)
        <span>{{ $indicadores['lotes_vencendo'] }} lote(s) vencendo nos próximos 7 dias.</span>
    @endif
    @if($indicadores['barris_parados'] > 0)
        <span>{{ $indicadores['barris_parados'] }} barril(is) em clientes há mais de 5 dias.</span>
    @endif
</div>
@endif

<div class="grid">
    <div class="card"><div>Receita Bruta Total</div><h2 style="color:#b45309;">R$ {{ number_format($indicadores['receita_bruta_total'], 2, ',', '.') }}</h2></div>
    <div class="card"><div>Contas a Receber</div><h2 style="color:#0369a1;">R$ {{ number_format($indicadores['contas_receber_abertas'], 2, ',', '.') }}</h2></div>
    <div class="card"><div>Contas a Pagar</div><h2 style="color:#b91c1c;">R$ {{ number_format($indicadores['contas_pagar_abertas'], 2, ',', '.') }}</h2></div>
    <div class="card"><div>Litros Produzidos</div><h2 style="color:#15803d;">{{ number_format($indicadores['litros_produzidos'], 1, ',', '.') }} L</h2></div>
    <div class="card"><div>Barris Fora</div><h2 style="color:#b45309;">{{ $indicadores['barris_fora'] }} / {{ $indicadores['barris_total'] }}</h2></div>
    <div class="card"><div>Chopeiras Fora</div><h2 style="color:#b45309;">{{ $indicadores['chopeiras_fora'] }} / {{ $indicadores['chopeiras_total'] }}</h2></div>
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
    <p id="calc-resultado" style="font-weight:700;color:#b45309;margin:0;"></p>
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
            backgroundColor: ['#b45309', '#d97706', '#64748b', '#0284c7', '#dc2626']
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
            backgroundColor: ['#94a3b8', '#16a34a', '#eab308', '#dc2626', '#0284c7']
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
    const barris30 = resto > 0 ? Math.ceil(resto / 30) : 0;
    document.getElementById('calc-resultado').textContent =
        `Estimativa: ${litros} L → Sugestão: ${barris50} barril(is) de 50L e ${barris30} barril(is) de 30L.`;
}
calcChope();
</script>
@endsection
