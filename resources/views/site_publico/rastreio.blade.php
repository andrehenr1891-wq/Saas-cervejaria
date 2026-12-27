<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rastreabilidade do Lote {{ $lote->codigo_lote }} — {{ $empresa?->nome_fantasia ?: $empresa?->razao_social }}</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #FFFFFF; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .card { width: 100%; max-width: 540px; background: #FFFFFF; color: #07172E; border-radius: 16px; padding: 2rem; box-shadow: 0 24px 48px rgba(0,0,0,.35); }
        .badge { display: inline-block; background: rgba(8,198,209,.15); color: #07172E; padding: .3rem .8rem; border-radius: 999px; font-weight: 800; font-size: .8rem; }
        .row { display: flex; justify-content: space-between; padding: .6rem 0; border-bottom: 1px solid #E2E8F0; font-size: .95rem; }
    </style>
</head>
<body>
<div class="card">
    <span class="badge">RASTREABILIDADE OFICIAL</span>
    <h1 style="margin:.6rem 0 .25rem;">{{ $empresa?->nome_fantasia ?: $empresa?->razao_social }}</h1>
    <p style="color:#52627A;margin-top:0;">Passaporte de Frescor &amp; Qualidade</p>

    <div class="row"><span>Lote</span><strong>{{ $lote->codigo_lote }}</strong></div>
    <div class="row"><span>Estilo</span><strong>{{ $lote->estilo }}</strong></div>
    <div class="row"><span>Data de Envase</span><strong>{{ $lote->data_envase?->format('d/m/Y') ?? '-' }}</strong></div>
    <div class="row"><span>Validade</span><strong>{{ $lote->data_validade?->format('d/m/Y') ?? '-' }}</strong></div>
    <div class="row" style="border-bottom:0;"><span>Status do Lote</span><strong>{{ strtoupper($lote->status) }}</strong></div>

    @if($site)
        <a href="/s/{{ $site->slug }}" style="display:block;text-align:center;margin-top:1.25rem;background:#08C6D1;color:#07172E;font-weight:800;padding:.8rem;border-radius:8px;text-decoration:none;">Visitar Site da Cervejaria</a>
    @endif
</div>
</body>
</html>
