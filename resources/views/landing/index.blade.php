<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07172E">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>BREWOPS — Gestão Inteligente para Cervejarias</title>
    <meta name="description" content="Centralize produção, estoque, barris, financeiro e operações em uma única plataforma. BREWOPS — Gestão inteligente. Cervejarias conectadas.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="BREWOPS — Gestão Inteligente para Cervejarias">
    <meta property="og:description" content="Centralize produção, estoque, barris, financeiro e operações em uma única plataforma.">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #07172E; background: #F5F7FA; line-height: 1.6; }
        header { position: sticky; top: 0; z-index: 40; background: #07172E; border-bottom: 1px solid #1D355B; }
        .nav { max-width: 1200px; margin: 0 auto; padding: .85rem 1.25rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .nav-links { display: flex; flex-wrap: wrap; align-items: center; gap: 1.2rem; }
        .nav-links a { color: #AAB6C5; text-decoration: none; font-size: .9rem; font-weight: 600; }
        .nav-links a:hover { color: #08C6D1; }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: .7rem 1.25rem; border-radius: 8px; font-weight: 800; text-decoration: none; font-size: .92rem; transition: .15s; border: 0; cursor: pointer; }
        .btn-cyan { background: #08C6D1; color: #07172E; }
        .btn-cyan:hover { background: #06A9B3; }
        .btn-amber { background: #FFAE22; color: #07172E; }
        .btn-outline { border: 1px solid #08C6D1; color: #08C6D1; background: transparent; }
        .hero { background: #07172E; color: #FFFFFF; padding: 4.5rem 1.25rem; border-bottom: 1px solid #1D355B; }
        .container { max-width: 1200px; margin: 0 auto; }
        .hero-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 2.5rem; align-items: center; }
        .hero h1 { font-size: clamp(2rem, 4vw, 3rem); line-height: 1.12; margin: 0 0 1rem; color: #FFFFFF; }
        .hero p { font-size: 1.08rem; color: #AAB6C5; margin: 0 0 1.75rem; max-width: 580px; }
        .mock { background: #0D213F; border: 1px solid #1D355B; border-radius: 16px; padding: 1.5rem; box-shadow: 0 24px 48px rgba(0,0,0,.35); }
        .mock-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; margin-top: 1rem; }
        .mock-card { background: #07172E; padding: .95rem; border-radius: 10px; border: 1px solid #1D355B; }
        section { padding: 4rem 1.25rem; }
        .sec-white { background: #FFFFFF; border-top: 1px solid #DCE3EC; border-bottom: 1px solid #DCE3EC; }
        .sec-title { text-align: center; font-size: 1.85rem; margin: 0 0 .5rem; color: #07172E; }
        .sec-sub { text-align: center; color: #52627A; max-width: 680px; margin: 0 auto 2.5rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; }
        .card { background: #FFFFFF; border: 1px solid #DCE3EC; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(7,23,46,.04); }
        .card h3 { margin-top: 0; color: #07172E; }
        .card p { color: #52627A; margin-bottom: 0; }
        .badge { display: inline-block; background: rgba(8,198,209,.12); color: #08C6D1; padding: .25rem .7rem; border-radius: 999px; font-size: .75rem; font-weight: 700; margin-bottom: .6rem; }
        .badge-amber { background: rgba(255,174,34,.16); color: #C97A00; }
        footer { background: #07172E; color: #AAB6C5; padding: 2.75rem 1.25rem; text-align: center; font-size: .88rem; border-top: 1px solid #1D355B; }
        @media (max-width: 860px) { .hero-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header>
    <div class="nav">
        @include('components.logo', ['size' => 'md', 'theme' => 'dark'])
        <nav class="nav-links">
            <a href="#plataforma">Plataforma</a>
            <a href="#operacoes">Operações</a>
            <a href="#planos">Planos</a>
            <a href="#faq">FAQ</a>
            <a href="#contato-saas">Demonstração</a>
            <a href="/login" class="btn btn-outline">Entrar</a>
        </nav>
    </div>
</header>

<main>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="badge">Brewery Operations Platform</span>
            <h1>Sua cervejaria merece uma operação mais inteligente.</h1>
            <p>Centralize produção, estoque, barris, financeiro e operações em uma única plataforma. Tenha controle sobre seu negócio e tome decisões com mais segurança.</p>
            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <a href="#contato-saas" class="btn btn-cyan">Solicitar Demonstração</a>
                <a href="#planos" class="btn btn-outline">Ver Planos</a>
            </div>
        </div>
        <div class="mock">
            <div style="display:flex;justify-content:space-between;align-items:center;font-weight:700;">
                <span style="color:#FFFFFF;">Centro de Operações <span style="color:#08C6D1;">BREWOPS</span></span>
                <span style="font-size:.75rem;color:#AAB6C5;">Multi-Tenant Isolado</span>
            </div>
            <div class="mock-grid">
                <div class="mock-card"><div style="font-size:.78rem;color:#AAB6C5;">Produção &amp; Tanques</div><div style="font-size:1.25rem;font-weight:800;color:#FFAE22;">Lotes &amp; OPs</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#AAB6C5;">Barris &amp; Chopeiras</div><div style="font-size:1.25rem;font-weight:800;color:#08C6D1;">QR Code Mobile</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#AAB6C5;">Gestão Financeira</div><div style="font-size:1.25rem;font-weight:800;color:#FFFFFF;">DRE &amp; Fluxo</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#AAB6C5;">Site da Cervejaria</div><div style="font-size:1.25rem;font-weight:800;color:#08C6D1;">Domínio Próprio</div></div>
            </div>
        </div>
    </div>
</section>

<section id="plataforma">
    <div class="container">
        <h2 class="sec-title">Plataforma integrada para cervejarias e brewpubs</h2>
        <p class="sec-sub">Tecnologia, organização e rastreabilidade ponta a ponta para substituir planilhas soltas e reduzir perdas operacionais.</p>
        <div class="grid-4">
            <div class="card"><span class="badge badge-amber">Produção</span><h3>Gestão de Produção</h3><p>Receitas e fichas técnicas, ordens de produção (brassagem a envase), mapa de tanques, registro de perdas e custo real por litro.</p></div>
            <div class="card"><span class="badge">Logística</span><h3>Controle de Barris</h3><p>Ciclo completo (vazio, cheio, reservado, no cliente, a higienizar), leitor de QR Code no celular e rastreabilidade por lote.</p></div>
            <div class="card"><span class="badge">Financeiro</span><h3>Gestão Financeira</h3><p>Contas a pagar e receber, conciliação bancária CSV/OFX, DRE gerencial automático e centro de custos por evento.</p></div>
            <div class="card"><span class="badge badge-amber">Comercial</span><h3>Eventos &amp; Operações</h3><p>Bloqueio de reserva dupla, proposta em PDF, aprovação digital pelo cliente, rota de entregas e portal B2B de revendedores.</p></div>
        </div>
    </div>
</section>

<section id="operacoes" class="sec-white">
    <div class="container">
        <h2 class="sec-title">Benefícios reais na rotina da operação</h2>
        <p class="sec-sub">Cada área da sua cervejaria conectada em tempo real com perfis de acesso específicos.</p>
        <div class="grid-3">
            <div class="card">
                <span class="badge badge-amber">Estoque de Insumos</span>
                <h3>Ponto de Reposição &amp; Lotes</h3>
                <p>Controle saldo de maltes, lúpulos, leveduras e embalagens com custo médio ponderado e alertas automáticos de estoque mínimo.</p>
            </div>
            <div class="card">
                <span class="badge">Vitrine &amp; Leads</span>
                <h3>Site Próprio com Domínio</h3>
                <p>Site completo da cervejaria com verificação DNS, HTTPS automático, galeria, catálogo cervejeiro, calculadora de chope e captura de orçamentos.</p>
            </div>
            <div class="card">
                <span class="badge">Segurança &amp; Escala</span>
                <h3>Isolamento por Cervejaria</h3>
                <p>Arquitetura multi-tenant com arquivos, cache e sessões separados, autenticação 2FA TOTP e trilha de auditoria.</p>
            </div>
        </div>
    </div>
</section>

<section id="planos">
    <div class="container">
        <h2 class="sec-title">Planos Comerciais</h2>
        <p class="sec-sub">Escolha a estrutura ideal para o momento da sua cervejaria.</p>
        <div class="grid-3">
            @forelse($planos as $plano)
                <div class="card">
                    <span class="badge">{{ ($plano->modo_liberacao ?? 'automatico_pagamento') === 'aprovacao_admin' ? 'Aprovação Admin' : 'Liberação Automática' }}</span>
                    <h3>{{ $plano->nome }}</h3>
                    <div style="font-size:1.75rem;font-weight:800;color:#07172E;margin:.5rem 0;">
                        R$ {{ number_format((float) $plano->valor, 2, ',', '.') }}
                        <span style="font-size:.85rem;color:#52627A;font-weight:500;">/ {{ $plano->intervalo_dias }} dias</span>
                    </div>
                    <p style="margin-bottom:.75rem;">{{ $plano->descricao }}</p>
                    <ul style="padding-left:1.1rem;margin:0 0 1.25rem;font-size:.85rem;color:#52627A;">
                        @foreach($plano->modulosAtivosNomes() as $modNome)
                            <li>{{ $modNome }}</li>
                        @endforeach
                    </ul>
                    <a href="/contratar/{{ $plano->slug ?: $plano->id }}" class="btn btn-cyan" style="width:100%;">
                        {{ ($plano->modo_liberacao ?? 'automatico_pagamento') === 'aprovacao_admin' ? 'Solicitar Plano' : 'Contratar Plano' }}
                    </a>
                </div>
            @empty
                <div class="card">
                    <span class="badge">Vitrine</span>
                    <h3>Site &amp; Captação</h3>
                    <p style="margin-bottom:1.25rem;">Site profissional com domínio próprio, catálogo de rótulos, galeria de eventos, calculadora de chope e central de orçamentos.</p>
                    <a href="#contato-saas" class="btn btn-cyan" style="width:100%;">Solicitar Acesso</a>
                </div>
                <div class="card">
                    <span class="badge badge-amber">Eventos</span>
                    <h3>Chope &amp; Logística</h3>
                    <p style="margin-bottom:1.25rem;">Tudo do Vitrine + controle completo de barris, chopeiras, acessórios, QR Code mobile e prevenção de reserva dupla.</p>
                    <a href="#contato-saas" class="btn btn-cyan" style="width:100%;">Solicitar Acesso</a>
                </div>
                <div class="card">
                    <span class="badge">Completo</span>
                    <h3>Produção, Financeiro &amp; B2B</h3>
                    <p style="margin-bottom:1.25rem;">Tudo do Eventos + tanques, ordens de produção, estoque de insumos, DRE gerencial, conciliação e portal de revendedores.</p>
                    <a href="#contato-saas" class="btn btn-cyan" style="width:100%;">Solicitar Acesso</a>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section id="faq" class="sec-white">
    <div class="container">
        <h2 class="sec-title">Perguntas Frequentes</h2>
        <div class="grid-4">
            <div class="card"><h3>Posso usar meu próprio domínio?</h3><p>Sim. Você conecta o domínio da cervejaria via registro TXT no DNS e o site passa a operar com HTTPS.</p></div>
            <div class="card"><h3>Os dados ficam isolados?</h3><p>Sim. Cada cervejaria possui isolamento lógico estrito, armazenamento de arquivos separado e suporte a 2FA TOTP.</p></div>
            <div class="card"><h3>Funciona no celular na entrega?</h3><p>Sim. O sistema possui leitor de QR Code por câmera, rota de entregas mobile e suporte PWA com fila offline.</p></div>
            <div class="card"><h3>Como funciona para revendedores?</h3><p>Cada bar ou empório parceiro recebe um portal exclusivo com tabela de preços própria e recompra em 1 clique.</p></div>
        </div>
    </div>
</section>

<section id="contato-saas">
    <div class="container" style="max-width:780px;">
        <h2 class="sec-title">Solicitar Demonstração ou Cadastro</h2>
        <p class="sec-sub">Preencha os dados da sua cervejaria e nossa equipe entra em contato para ativar seu ambiente na plataforma BREWOPS.</p>
        @if(session('flash_sucesso'))
            <div style="background:rgba(16,185,129,.14);color:#059669;border-left:4px solid #10B981;padding:.85rem 1rem;border-radius:8px;margin-bottom:1rem;font-weight:600;">{{ session('flash_sucesso') }}</div>
        @endif
        <form method="POST" action="/leads/capturar" class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;">
            @csrf
            <input type="hidden" name="origem_utm" value="{{ request('utm_source', '') }}">
            <div><label style="font-size:.85rem;font-weight:600;">Nome da Cervejaria</label><input type="text" name="nome_cervejaria" required style="width:100%;padding:.65rem;border:1px solid #DCE3EC;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">Seu Nome</label><input type="text" name="responsavel" required style="width:100%;padding:.65rem;border:1px solid #DCE3EC;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">WhatsApp</label><input type="text" name="whatsapp" required style="width:100%;padding:.65rem;border:1px solid #DCE3EC;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">E-mail</label><input type="email" name="email" required style="width:100%;padding:.65rem;border:1px solid #DCE3EC;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">Cidade / UF</label><input type="text" name="cidade_uf" style="width:100%;padding:.65rem;border:1px solid #DCE3EC;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">Produção Mensal (Litros)</label><input type="text" name="volume_mensal" placeholder="Ex.: 5.000L/mês" style="width:100%;padding:.65rem;border:1px solid #DCE3EC;border-radius:8px;margin-top:.25rem;"></div>
            <div style="grid-column:1/-1;"><button type="submit" class="btn btn-cyan" style="width:100%;">Quero Conhecer a BREWOPS</button></div>
        </form>
    </div>
</section>
</main>

<footer>
    <div style="margin-bottom:.75rem;">@include('components.logo', ['size' => 'sm', 'theme' => 'dark'])</div>
    <p><strong>BREWOPS</strong> — Gestão Inteligente para Cervejarias · Conformidade LGPD</p>
    <p><a href="/termos-de-uso" style="color:#08C6D1;">Termos de Uso</a> · <a href="/privacidade-plataforma" style="color:#08C6D1;">Política de Privacidade</a></p>
</footer>
</body>
</html>
