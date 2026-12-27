<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="60">
    <title>Taplist ao Vivo — {{ $site->titulo }}</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #FFFFFF; padding: 2rem 1.5rem; }
        .wrap { max-width: 1180px; margin: 0 auto; }
        .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1D355B; padding-bottom: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; }
        .tap { background: #0D213F; border: 1px solid #1D355B; border-radius: 14px; padding: 1.25rem; }
        .num { display: inline-block; background: #08C6D1; color: #07172E; font-weight: 900; padding: .2rem .65rem; border-radius: 8px; margin-bottom: .5rem; }
        .st { display: inline-block; padding: .2rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 700; background: rgba(255,174,34,.18); color: #FFAE22; }
        .st.esgotado { background: rgba(220,38,38,.2); color: #FCA5A5; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top">
        <div>
            <h1 style="margin:0;">{{ $site->titulo }} — Taplist ao Vivo</h1>
            <p style="margin:.25rem 0 0;color:#AAB6C5;">Atualização automática a cada 60 segundos</p>
        </div>
        <a href="/s/{{ $site->slug }}" style="color:#08C6D1;font-weight:700;text-decoration:none;">Voltar ao site</a>
    </div>
    <div class="grid">
        @forelse($torneiras as $t)
            <div class="tap">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span class="num">TORNEIRA #{{ $t->numero_torneira }}</span>
                    <span class="st {{ $t->status === 'esgotado' ? 'esgotado' : '' }}">{{ strtoupper(str_replace('_', ' ', $t->status)) }}</span>
                </div>
                <h2 style="margin:.35rem 0;">{{ $t->nome_cerveja }}</h2>
                <p style="color:#AAB6C5;margin:.25rem 0;">{{ $t->estilo }} · ABV {{ $t->abv ?: '-' }}% · IBU {{ $t->ibu ?: '-' }}</p>
                @if($t->preco_copo)
                    <div style="font-size:1.35rem;font-weight:800;color:#08C6D1;margin-top:.5rem;">R$ {{ number_format($t->preco_copo, 2, ',', '.') }}</div>
                @endif
            </div>
        @empty
            @forelse($lotes as $lt)
                <div class="tap">
                    <span class="num">LOTE {{ $lt->codigo_lote }}</span>
                    <h2 style="margin:.35rem 0;">{{ $lt->estilo }}</h2>
                    <p style="color:#AAB6C5;margin:0;">Disponível: {{ $lt->volume_disponivel_litros }} L</p>
                </div>
            @empty
                <p style="color:#AAB6C5;">Nenhuma torneira ou lote ativo publicado no momento.</p>
            @endforelse
        @endforelse
    </div>
</div>
</body>
</html>
