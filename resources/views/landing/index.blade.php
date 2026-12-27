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
        .sec-sub { text-align: center; color: #64748b; max-width: 680px; margin: 0 auto 2.5rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 10px rgba(15,23,42,.04); }
        .card h3 { margin-top: 0; color: #0f172a; }
        .badge { display: inline-block; background: #fef3c7; color: #92400e; padding: .25rem .65rem; border-radius: 999px; font-size: .75rem; font-weight: 700; margin-bottom: .5rem; }
        .step-num { display: inline-flex; width: 32px; height: 32px; border-radius: 999px; background: #b45309; color: #fff; font-weight: 800; align-items: center; justify-content: center; margin-bottom: .75rem; }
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
            <a href="#como-funciona">Como Funciona</a>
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
            <p>Gerencie brassagem, fermentação, lotes, barris e chopeiras com QR Code no celular, evite reservas duplas em eventos, converta orçamentos do site e tenha o site da sua cervejaria com domínio próprio.</p>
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
                <div class="mock-card"><div style="font-size:.78rem;color:#94a3b8;">Barris &amp; Chopeiras</div><div style="font-size:1.35rem;font-weight:800;color:#fbbf24;">QR Mobile</div></div>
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
        <p class="sec-sub">Chega de planilhas soltas, barril sumido em evento, reserva conflitante ou orçamento sem margem.</p>
        <div class="grid-4">
            <div class="card"><h3>Fim do Barril Perdido</h3><p>Ciclo completo (vazio → cheio → reservado → no cliente → a higienizar) com alertas automáticos de barris parados e manutenção preventiva de chopeiras.</p></div>
            <div class="card"><h3>Zero Reserva Dupla</h3><p>Bloqueio automático de barris e chopeiras para datas sobrepostas, controle de acessórios (CO₂, manômetros) e bloqueio de lote vencido.</p></div>
            <div class="card"><h3>Rastreio Completo</h3><p>Do lote do malte e lúpulo na brassagem até o evento ou bar revendedor atendido, com custo por litro e mapa visual de tanques.</p></div>
            <div class="card"><h3>Site com Domínio Próprio</h3><p>Domínio da sua cervejaria com verificação DNS, HTTPS automático, galeria da fábrica/eventos, maioridade 18+ e conformidade LGPD.</p></div>
        </div>
    </div>
</section>

<section id="como-funciona" style="background:#fff;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">
    <div class="container">
        <h2 class="sec-title">Como o {{ config('saas.nome_produto') }} funciona na prática</h2>
        <p class="sec-sub">Do primeiro orçamento online à devolução higienizada do barril e fechamento financeiro no DRE.</p>
        <div class="grid-3">
            <div class="card">
                <div class="step-num">1</div>
                <h3>Vitrine Online &amp; Captação</h3>
                <p>Sua cervejaria publica banners, rótulos (ABV/IBU), fotos de eventos e calculadora de chope. Os leads entram direto no painel e viram pedidos com 1 clique.</p>
            </div>
            <div class="card">
                <div class="step-num">2</div>
                <h3>Produção, Reserva &amp; Rota Mobile</h3>
                <p>Acompanhe tanques e lotes, reserve barris/chopeiras sem conflito, gere proposta em PDF/WhatsApp e faça saída e retorno pelo celular via QR Code.</p>
            </div>
            <div class="card">
                <div class="step-num">3</div>
                <h3>Margem Real &amp; Portal B2B</h3>
                <p>Concilie extratos CSV/OFX, acompanhe DRE por evento e produção, gerencie comissões e ofereça portal de recompra exclusivo para bares revendedores.</p>
            </div>
        </div>
    </div>
</section>

<section id="modulos">
    <div class="container">
        <h2 class="sec-title">Tudo integrado em uma única plataforma</h2>
        <p class="sec-sub">Cada cervejaria opera em ambiente isolado com equipe por perfis (dono, vendas, produção, estoque, financeiro e entregador).</p>
        <div class="grid-4">
            <div class="card"><span class="badge">Vitrine</span><h3>Site &amp; Leads</h3><p>Editor completo com carrossel, galerias, catálogo cervejeiro, pontos de venda, depoimentos e central de orçamentos.</p></div>
            <div class="card"><span class="badge">Eventos</span><h3>Barris, Chopeiras &amp; QR</h3><p>Rota de entregas mobile, saída e retorno pelo celular, proposta em PDF, link de aprovação digital e avaliação pós-evento.</p></div>
            <div class="card"><span class="badge">Produção</span><h3>Tanques &amp; Lotes</h3><p>Fichas técnicas, ordens de produção, etapas (brassagem a envase), registro de perdas, custo por litro e mapa de tanques.</p></div>
            <div class="card"><span class="badge">Gestão</span><h3>Financeiro, DRE &amp; B2B</h3><p>Contas a pagar/receber, conciliação bancária, DRE gerencial, portal de revendedores com tabela própria e API mobile.</p></div>
        </div>
    </div>
</section>

<section id="planos" style="background:#fff;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;">
    <div class="container">
        <h2 class="sec-title">Planos Comerciais</h2>
        <p class="sec-sub">Escolha o plano ideal para o momento da sua cervejaria e evolua conforme a operação cresce.</p>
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
                <div class="card">
                    <span class="badge">Vitrine</span>
                    <h3>Site &amp; Captação</h3>
                    <p>Site completo com domínio próprio, catálogo de cervejas/chopes, galeria de eventos, calculadora de chope e central de orçamentos.</p>
                    <a href="/login" class="btn btn-primary" style="width:100%;text-align:center;">Acessar Plataforma</a>
                </div>
                <div class="card">
                    <span class="badge">Eventos</span>
                    <h3>Chope &amp; Logística</h3>
                    <p>Tudo do plano Vitrine + controle de barris, chopeiras, acessórios, QR Code mobile, rota de entregas e prevenção de reserva dupla.</p>
                    <a href="/login" class="btn btn-primary" style="width:100%;text-align:center;">Acessar Plataforma</a>
                </div>
                <div class="card">
                    <span class="badge">Completo</span>
                    <h3>Fábrica, Financeiro &amp; B2B</h3>
                    <p>Tudo do plano Eventos + gestão de tanques e lotes, rastreabilidade, DRE gerencial, conciliação bancária e portal de revendedores.</p>
                    <a href="/login" class="btn btn-primary" style="width:100%;text-align:center;">Acessar Plataforma</a>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section id="faq">
    <div class="container">
        <h2 class="sec-title">Perguntas Frequentes</h2>
        <div class="grid-4">
            <div class="card"><h3>Posso usar meu próprio domínio?</h3><p>Sim. Você conecta o domínio da cervejaria via registro TXT no DNS e o certificado HTTPS é emitido automaticamente.</p></div>
            <div class="card"><h3>Meus dados ficam isolados?</h3><p>Sim. Cada cervejaria possui isolamento lógico estrito, armazenamento de arquivos, cache e sessões separados por tenant, além de 2FA TOTP.</p></div>
            <div class="card"><h3>Funciona no celular na entrega?</h3><p>Sim. O sistema possui leitor de QR Code por câmera, rota de entregas mobile e suporte PWA para instaladores e entregadores.</p></div>
            <div class="card"><h3>Como funciona para revendedores?</h3><p>Cada bar ou empório parceiro recebe um link exclusivo com sua tabela de preços e recompra de pedidos em 1 clique.</p></div>
        </div>
    </div>
</section>

<section id="contato-saas" style="background:#fff;border-top:1px solid #e2e8f0;">
    <div class="container" style="max-width:760px;">
        <h2 class="sec-title">Solicitar Demonstração ou Começar Agora</h2>
        <p class="sec-sub">Preencha os dados da sua cervejaria e nossa equipe entra em contato para ativar seu ambiente.</p>
        @if(session('flash_sucesso'))
            <div style="background:#dcfce7;color:#166534;padding:.85rem 1rem;border-radius:8px;margin-bottom:1rem;font-weight:600;">{{ session('flash_sucesso') }}</div>
        @endif
        <form method="POST" action="/leads/capturar" class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;">
            @csrf
            <input type="hidden" name="origem_utm" value="{{ request('utm_source', '') }}">
            <div><label style="font-size:.85rem;font-weight:600;">Nome da Cervejaria</label><input type="text" name="nome_cervejaria" required style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">Seu Nome</label><input type="text" name="responsavel" required style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">WhatsApp</label><input type="text" name="whatsapp" required style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">E-mail</label><input type="email" name="email" required style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">Cidade / UF</label><input type="text" name="cidade_uf" style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem;"></div>
            <div><label style="font-size:.85rem;font-weight:600;">Produção Mensal (Litros)</label><input type="text" name="volume_mensal" placeholder="Ex.: 5.000L/mês" style="width:100%;padding:.65rem;border:1px solid #cbd5e1;border-radius:8px;margin-top:.25rem;"></div>
            <div style="grid-column:1/-1;"><button type="submit" class="btn btn-primary" style="border:0;cursor:pointer;width:100%;">Quero Conhecer o {{ config('saas.nome_produto') }}</button></div>
        </form>
    </div>
</section>

<footer>
    <p><strong>{{ config('saas.nome_produto') }}</strong> — Plataforma SaaS para Cervejarias Artesanais · Segurança Multi-Tenant &amp; Conformidade LGPD</p>
    <p><a href="/termos-de-uso" style="color:#cbd5e1;">Termos de Uso</a> · <a href="/privacidade-plataforma" style="color:#cbd5e1;">Política de Privacidade</a></p>
</footer>
</body>
</html>
