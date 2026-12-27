<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR {{ $ativo->codigo }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f1f5f9; margin: 0; padding: 1rem; }
        .box { max-width: 440px; margin: 0 auto; background: #fff; padding: 1.25rem; border-radius: 10px; }
        select, input, button { width: 100%; padding: .75rem; margin-top: .5rem; box-sizing: border-box; border-radius: 6px; border: 1px solid #cbd5e1; }
        button { background: #b45309; color: #fff; border: 0; font-weight: 700; margin-top: 1rem; }
        .ok { background: #dcfce7; color: #166534; padding: .75rem; border-radius: 6px; margin-bottom: .75rem; }
    </style>
</head>
<body>
<div class="box">
    <h2>{{ strtoupper($tipo) }}: {{ $ativo->codigo }}</h2>
    <p>Status atual: <strong>{{ $ativo->status }}</strong></p>
    @if(session('flash_sucesso'))
        <div class="ok">{{ session('flash_sucesso') }}</div>
    @endif

    <form method="POST" action="{{ url('/eventos/qr/' . $ativo->codigo) }}">
        @csrf
        <label>Ação</label>
        <select name="acao" required>
            <option value="saida">Registrar Saída (Entrega)</option>
            <option value="retorno">Registrar Retorno</option>
        </select>
        <label>Pedido de Evento (para saída)</label>
        <select name="pedido_evento_id">
            <option value="">-- Selecione --</option>
            @foreach($pedidos as $p)
                <option value="{{ $p->id }}">{{ $p->codigo_publico }} - {{ $p->cliente_nome }}</option>
            @endforeach
        </select>
        <label>Litros Devolvidos (para retorno)</label>
        <input type="number" step="0.01" min="0" name="litros_devolvidos" value="0">
        <input type="text" name="observacao" placeholder="Observação (opcional)">
        <button type="submit">Confirmar</button>
    </form>
</div>
</body>
</html>
