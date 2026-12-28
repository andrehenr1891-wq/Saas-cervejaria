<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Autoatendimento — {{ $disp->nome }}</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #FFFFFF; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .card { width: 100%; max-width: 480px; background: #FFFFFF; color: #07172E; border-radius: 16px; padding: 2rem; box-shadow: 0 24px 48px rgba(0,0,0,.35); }
        label { display: block; font-size: .85rem; font-weight: 600; margin-top: .75rem; }
        select { width: 100%; padding: .75rem; border: 1px solid #DCE3EC; border-radius: 8px; margin-top: .25rem; }
        .btn { background: #08C6D1; color: #07172E; font-weight: 800; border: 0; border-radius: 8px; padding: .9rem; width: 100%; cursor: pointer; font-size: 1rem; margin-top: 1.25rem; }
        .badge { display: inline-block; background: rgba(8,198,209,.15); padding: .3rem .75rem; border-radius: 999px; font-weight: 800; font-size: .8rem; }
    </style>
</head>
<body>
<div class="card">
    <span class="badge">{{ $disp->codigo_hardware }}</span>
    <h2 style="margin:.5rem 0 .25rem;">{{ $disp->nome }}</h2>
    <p style="color:#52627A;margin-top:0;">R$ {{ number_format($disp->preco_por_100ml, 2, ',', '.') }} / 100ml</p>

    @if(!$sessao)
        <form method="POST" action="/autoatendimento/{{ $disp->codigo_hardware }}">
            @csrf
            <label>Volume desejado</label>
            <select name="ml_autorizados">
                <option value="300">300 ml — R$ {{ number_format($disp->preco_por_100ml * 3, 2, ',', '.') }}</option>
                <option value="500" selected>500 ml — R$ {{ number_format($disp->preco_por_100ml * 5, 2, ',', '.') }}</option>
                <option value="1000">1.000 ml — R$ {{ number_format($disp->preco_por_100ml * 10, 2, ',', '.') }}</option>
            </select>
            <label>Forma de Pagamento</label>
            <select name="metodo_pagamento">
                <option value="pix">PIX Automático (QR Code)</option>
                <option value="cartao">Cartão / SmartPOS</option>
            </select>
            <button type="submit" class="btn">Liberar Torneira</button>
        </form>
    @else
        <div style="padding:1rem;background:#F5F7FA;border-radius:10px;margin-top:1rem;">
            <p style="margin:0 0 .5rem;"><strong>Sessão:</strong> <code>{{ $sessao->codigo_sessao }}</code></p>
            <p style="margin:0 0 .5rem;"><strong>Status:</strong> {{ strtoupper($sessao->status) }}</p>
            <p style="margin:0;"><strong>Limite:</strong> {{ $sessao->ml_autorizados }} ml · <strong>Valor:</strong> R$ {{ number_format($sessao->valor_cobrado, 2, ',', '.') }}</p>
            @if($sessao->pix_qr_payload && $sessao->status === 'aguardando_pagamento')
                <p style="margin:.75rem 0 0;font-size:.82rem;word-break:break-all;"><strong>PIX Copia e Cola:</strong> <code>{{ $sessao->pix_qr_payload }}</code></p>
            @elseif($sessao->status === 'autorizada')
                <p style="margin:.75rem 0 0;color:#15803d;font-weight:700;">Torneira liberada! Pode servir seu chope.</p>
            @endif
        </div>
    @endif
</div>
</body>
</html>
