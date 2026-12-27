<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Indicadores de Gestão</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f8fafc; margin: 0; padding: 1.5rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; max-width: 1100px; margin: 0 auto; }
        .card { background: #fff; padding: 1.25rem; border-radius: 8px; box-shadow: 0 1px 6px rgba(0,0,0,.06); }
        .val { font-size: 1.5rem; font-weight: 700; color: #b45309; margin-top: .4rem; }
    </style>
</head>
<body>
    <h1 style="max-width:1100px;margin:0 auto 1rem;">Painel de Indicadores</h1>
    <div class="grid">
        <div class="card"><div>Receita Bruta Total</div><div class="val">R$ {{ number_format($indicadores['receita_bruta_total'], 2, ',', '.') }}</div></div>
        <div class="card"><div>Contas a Receber</div><div class="val">R$ {{ number_format($indicadores['contas_receber_abertas'], 2, ',', '.') }}</div></div>
        <div class="card"><div>Contas a Pagar</div><div class="val">R$ {{ number_format($indicadores['contas_pagar_abertas'], 2, ',', '.') }}</div></div>
        <div class="card"><div>Litros Produzidos</div><div class="val">{{ number_format($indicadores['litros_produzidos'], 1, ',', '.') }} L</div></div>
        <div class="card"><div>Barris Fora</div><div class="val">{{ $indicadores['barris_fora'] }} / {{ $indicadores['barris_total'] }}</div></div>
        <div class="card"><div>Chopeiras Fora</div><div class="val">{{ $indicadores['chopeiras_fora'] }} / {{ $indicadores['chopeiras_total'] }}</div></div>
    </div>
</body>
</html>
