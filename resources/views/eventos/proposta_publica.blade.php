<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Proposta {{ $pedido->codigo_publico }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f8fafc; margin: 0; padding: 1.5rem; color: #0f172a; }
        .card { max-width: 580px; margin: 0 auto; background: #fff; padding: 1.75rem; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.07); }
        .timeline { display: flex; flex-wrap: wrap; gap: .4rem; margin: 1rem 0 1.25rem; }
        .step { padding: .35rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 600; background: #e2e8f0; color: #475569; }
        .step.done { background: #dcfce7; color: #166534; }
        .step.curr { background: #b45309; color: #fff; }
        button { width: 100%; padding: .85rem; background: #15803d; color: #fff; border: 0; border-radius: 6px; font-weight: 700; cursor: pointer; }
        .ok { background: #dcfce7; color: #166534; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
@php
    $etapas = ['solicitado', 'orcado', 'aprovado', 'reservado', 'entregue', 'retornado', 'finalizado'];
    $atualIdx = array_search($pedido->status, $etapas, true);
@endphp
<div class="card">
    <div style="margin-bottom:1rem;">@include('components.logo', ['size' => 'sm', 'textColor' => '#0F172A', 'subColor' => '#B45309'])</div>
    <h1>Acompanhamento do Evento — {{ $pedido->codigo_publico }}</h1>
    @if(session('flash_sucesso'))
        <div class="ok">{{ session('flash_sucesso') }}</div>
    @endif

    <div class="timeline">
        @foreach($etapas as $idx => $etapa)
            <span class="step {{ $atualIdx !== false && $idx < $atualIdx ? 'done' : ($idx === $atualIdx ? 'curr' : '') }}">
                {{ ucfirst($etapa) }}
            </span>
        @endforeach
    </div>

    <p><strong>Cliente:</strong> {{ $pedido->cliente_nome }}</p>
    <p><strong>Data do Evento:</strong> {{ $pedido->data_evento->format('d/m/Y') }}</p>
    <p><strong>Litros:</strong> {{ number_format($pedido->litros_solicitados, 2, ',', '.') }} L</p>
    <p><strong>Valor:</strong> R$ {{ number_format($pedido->valor_total, 2, ',', '.') }}</p>

    @if(in_array($pedido->status, ['solicitado', 'orcado'], true))
        <form method="POST" action="/proposta/{{ $pedido->token_aprovacao }}/aprovar">
            @csrf
            <button type="submit">Aprovar Proposta</button>
        </form>
    @endif

    @if(in_array($pedido->status, ['retornado', 'finalizado'], true) && !$pedido->avaliacao_nota)
        <hr style="margin:1.25rem 0;border:0;border-top:1px solid #e2e8f0;">
        <h3>Avaliar Atendimento &amp; Chope</h3>
        <form method="POST" action="/proposta/{{ $pedido->token_aprovacao }}/avaliar">
            @csrf
            <select name="avaliacao_nota" required style="width:100%;padding:.6rem;margin-bottom:.6rem;border-radius:6px;border:1px solid #cbd5e1;">
                <option value="5">5 estrelas — Excelente</option>
                <option value="4">4 estrelas — Muito bom</option>
                <option value="3">3 estrelas — Bom</option>
                <option value="2">2 estrelas — Regular</option>
                <option value="1">1 estrela — Ruim</option>
            </select>
            <textarea name="avaliacao_comentario" rows="3" placeholder="Comentário sobre o evento..." style="width:100%;padding:.6rem;margin-bottom:.6rem;border-radius:6px;border:1px solid #cbd5e1;"></textarea>
            <button type="submit" style="background:#b45309;">Enviar Avaliação</button>
        </form>
    @endif
</div>
</body>
</html>
