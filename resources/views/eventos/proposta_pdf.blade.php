<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 18px; border-bottom: 2px solid #b45309; padding-bottom: 6px; }
        .box { border: 1px solid #cbd5e1; padding: 12px; margin-top: 12px; }
    </style>
</head>
<body>
    <h1>Proposta de Chope para Evento — {{ $pedido->codigo_publico }}</h1>
    <div class="box">
        <p><strong>Cliente:</strong> {{ $pedido->cliente_nome }}</p>
        <p><strong>Data do Evento:</strong> {{ $pedido->data_evento->format('d/m/Y') }}</p>
        <p><strong>Endereço:</strong> {{ $pedido->endereco_evento ?? 'A definir' }}</p>
        <p><strong>Volume Solicitado:</strong> {{ number_format($pedido->litros_solicitados, 2, ',', '.') }} L</p>
        <p><strong>Valor Total:</strong> R$ {{ number_format($pedido->valor_total, 2, ',', '.') }}</p>
        <p><strong>Status:</strong> {{ strtoupper($pedido->status) }}</p>
    </div>
</body>
</html>
