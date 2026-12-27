<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#b45309">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>{{ config('saas.nome_produto') }} — Plataforma SaaS para Cervejarias Artesanais</title>
    <meta name="description" content="Do tanque ao copo, e o barril de volta. Gestão de produção, barris, chopeiras por QR Code, eventos, financeiro e site com domínio próprio.">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #0f172a; background: #f8fafc; line-height: 1.6; }
        header { position: sticky; top: 0; z-index: 40; background: rgba(15, 23, 42, .96); backdrop-filter: blur(8px); border-bottom: 1px solid #1e293b; }
        .nav { max-width: 1200px; margin: 0 auto; padding: .85rem 1.25rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .nav-links { display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem; }
        .nav-links a { color: #cbd5e1; text-decoration: none; font-size: .92rem; font-weight: 500; }
        .nav-links a:hover { color: #fbbf24; }
        .btn { display: inline-block; padding: .65rem 1.2rem; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: .92rem; transition: .15s; }
        .btn-primary { background: #b45309; color: #fff; }
        .btn-primary:hover { background: #92400e; }
        .btn-outline { border: 1px solid #fbbf24; color: #fef3c7; }
        .hero { background: radial-gradient(circle at top right, #78350f 0%, #0f172a 65%); color: #f8fafc; padding: 4.5rem 1.25rem; }
        .container { max-width: 1200px; margin: 0 auto; }
        .hero-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 2.5rem; align-items: center; }
        .hero h1 { font-size: clamp(2rem, 4vw, 3.1rem); line-height: 1.12; margin: 0 0 1rem; color: #fef3c7; }
        .hero p { font-size: 1.1rem; color: #cbd5e1; margin: 0 0 1.75rem; max-width: 560px; }
        .mock { background: #1e293b; border: 1px solid #334155; border-radius: 16px; padding: 1.5rem; box-shadow: 0 24px 48px rgba(0,0,0,.4); }
        .mock-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; margin-top: 1rem; }
        .mock-card { background: #0f172a; padding: .9rem; border-radius: 10px; border: 1px solid #334155; }
        section { padding: 4rem 1.25rem; }
        .sec-title { text-align: center; font-size: 1.85rem; margin: 0 0 .5rem; }
        .sec-sub { text-align: center; color: #64748b; max-width: 640px; margin: 0 auto 2.5rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(15,23,42,.04); }
        .card h3 { margin-top: 0; color: #0f172a; }
        .badge { display: inline-block; background: #fef3c7; color: #92400e; padding: .25rem .65rem; border-radius: 999px; font-size: .75rem; font-weight: 700; margin-bottom: .5rem; }
        footer { background: #0f172a; color: #94a3b8; padding: 2.5rem 1.25rem; text-align: center; font-size: .88rem; }
        @media (max-width: 860px) { .hero-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header>
    <div class="nav">
        @include('components.logo')
        <nav class="nav-links">
            <a href="#dores">Benefícios</a>
            <a href="#modulos">Módulos</a>
            <a href="#planos">Planos</a>
            <a href="#faq">FAQ</a>
            <a href="/login" class="btn btn-outline">Entrar</a>
        </nav>
    </div>
</header>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="badge">Feito para Cervejarias Artesanais</span>
            <h1>Do tanque ao copo, e o barril de volta.</h1>
            <p>Gerencie brassagem, fermentação, lotes, barris e chopeiras com QR Code no celular, evite reservas duplas em eventos e tenha o site da sua cervejaria com domínio próprio.</p>
            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <a href="#planos" class="btn btn-primary">Ver Planos</a>
                <a href="/login" class="btn btn-outline">Acessar Painel</a>
            </div>
        </div>
        <div class="mock">
            <div style="display:flex;justify-content:space-between;align-items:center;color:#fcd34d;font-weight:700;">
                <span>Painel {{ config('saas.nome_produto') }}</span>
                <span style="font-size:.78rem;color:#94a3b8;">Multi-tenant Isolado</span>
            </div>
            <div class="mock-grid">
                <div class="mock-card"><div style="font-size:.78rem;color:#94a3b8;">Barris em Eventos</div><div style="font-size:1.35rem;font-weight:800;color:#fbbf24;">QR Mobile</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#94a3b8;">Reserva Dupla</div><div style="font-size:1.35rem;font-weight:800;color:#34d399;">Bloqueada</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#94a3b8;">Rastreabilidade</div><div style="font-size:1.35rem;font-weight:800;color:#f8fafc;">Insumo → Cliente</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#94a3b8;">Site Próprio</div><div style="font-size:1.35rem;font-weight:800;color:#38bdf8;">HTTPS Automático</div></div>
            </div>
        </div>
    </div>
</section>

<section id="dores">
    <div class="container">
        <h2 class="sec-title">Problemas reais que eliminamos na sua cervejaria</h2>
        <p class="sec-sub">Chega de planilhas soltas, barril sumido em evento ou orçamento sem margem.</p>
        <div class="grid-4">
            <div class="card"><h3>Fim do Barril Perdido</h3><p>Ciclo completo (vazio → cheio → reservado → no cliente → a higienizar) com alertas de barris parados.</p></div>
            <div class="card"><h3>Zero Reserva Dupla</h3><p>Bloqueio automático de barris e chopeiras para datas sobrepostas e bloqueio de lote vencido.</p></div>
            <div class="card"><h3>Rastreio Completo</h3><p>Do lote do malte e lúpulo na brassagem até o evento ou bar revendedor atendido.</p></div>
            <div class="card"><h3>Site com Domínio Próprio</h3><p>Domínio da sua cervejaria com verificação DNS, HTTPS automático, maioridade 18+ e LGPD.</p></div>
        </div>
    </div>
</section>

<section id="modulos" style="background:#fff;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">
    <div class="container">
        <h2 class="sec-title">Tudo integrado em uma única plataforma</h2>
        <p class="sec-sub">Cada cervejaria opera em ambiente isolado com equipe, perfis e plano configuráveis.</p>
        <div class="grid-4">
            <div class="card"><span class="badge">Vitrine</span><h3>Site &amp; Orçamentos</h3><p>Editor visual com 3 modelos, catálogo de cervejas/chopes, calculadora de chope e pedidos online.</p></div>
            <div class="card"><span class="badge">Eventos</span><h3>Barris, Chopeiras &amp; QR</h3><p>Saída e retorno pelo celular, proposta em PDF, link de aprovação e envio via WhatsApp.</p></div>
            <div class="card"><span class="badge">Produção</span><h3>Tanques &amp; Lotes</h3><p>Fichas técnicas, ordens de produção, etapas, perdas, custo por litro e mapa de tanques.</p></div>
            <div class="card"><span class="badge">Gestão</span><h3>Financeiro &amp; B2B</h3><p>DRE gerencial, conciliação OFX/CSV, portal de revendedores e cobrança recorrente.</p></div>
        </div>
    </div>
</section>

<section id="planos">
    <div class="container">
        <h2 class="sec-title">Planos Comerciais</h2>
        <p class="sec-sub">Escolha o plano ideal para o momento da sua cervejaria.</p>
        <div class="grid-4">
            @forelse($planos as $plano)
                <div class="card">
                    <span class="badge">Plano</span>
                    <h3>{{ $plano->nome }}</h3>
                    <div style="font-size:1.75rem;font-weight:800;color:#b45309;margin:.5rem 0;">
                        R$ {{ number_format((float) $plano->valor, 2, ',', '.') }}
                        <span style="font-size:.85rem;color:#64748b;font-weight:500;">/ {{ $plano->intervalo_dias }} dias</span>
                    </div>
                    <p>{{ $plano->descricao }}</p>
                    <a href="/login" class="btn btn-primary" style="width:100%;text-align:center;">Contratar</a>
                </div>
            @empty
                <div class="card" style="grid-column:1/-1;text-align:center;">
                    <h3>Planos configuráveis pelo Administrador</h3>
                    <p>Os modelos e valores comerciais serão publicados no painel <code>/admin</code>.</p>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section id="faq" style="background:#fff;border-top:1px solid #e2e8f0;">
    <div class="container">
        <h2 class="sec-title">Perguntas Frequentes</h2>
        <div class="grid-4">
            <div class="card"><h3>Posso usar meu próprio domínio?</h3><p>Sim. Você conecta o domínio da cervejaria via registro TXT no DNS e o HTTPS é emitido automaticamente.</p></div>
            <div class="card"><h3>Meus dados ficam isolados?</h3><p>Sim. Cada cervejaria possui isolamento lógico, arquivos e cache separados por tenant.</p></div>
            <div class="card"><h3>Funciona no celular na entrega?</h3><p>Sim. O sistema possui leitor de QR Code por câmera e suporte PWA para instaladores e entregadores.</p></div>
        </div>
    </div>
</section>

<footer>
    <p><strong>{{ config('saas.nome_produto') }}</strong> — Plataforma SaaS para Cervejarias Artesanais · Conformidade LGPD</p>
</footer>
</body>
</html>
