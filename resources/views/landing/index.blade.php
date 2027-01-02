<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E1C13">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <link rel="apple-touch-icon" href="/images/lughbier-logo.png">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ url('/images/lughbier-logo.png') }}">
    <title>LughBier — Gestão Inteligente para Cervejarias</title>
    <meta name="description" content="Centralize produção, estoque, barris, financeiro e operações em uma única plataforma. LughBier — Gestão inteligente. Cervejarias conectadas.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="LughBier — Gestão Inteligente para Cervejarias">
    <meta property="og:description" content="Centralize produção, estoque, barris, financeiro e operações em uma única plataforma.">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #1E2923; background: #F4F6F5; line-height: 1.6; }
        header { position: sticky; top: 0; z-index: 40; background: rgba(14, 28, 19, 0.97); backdrop-filter: blur(8px); border-bottom: 1px solid #223B2A; }
        .nav { max-width: 1200px; margin: 0 auto; padding: .65rem 1.25rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .nav-links { display: flex; flex-wrap: wrap; align-items: center; gap: 1.2rem; }
        .nav-links a { color: #C2D0C6; text-decoration: none; font-size: .9rem; font-weight: 600; transition: .15s; }
        .nav-links a:hover { color: #8CE076; }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: .72rem 1.3rem; border-radius: 9px; font-weight: 800; text-decoration: none; font-size: .92rem; transition: .15s; border: 0; cursor: pointer; }
        .btn-cyan { background: #4EA038; color: #FFFFFF; }
        .btn-cyan:hover { background: #3D852A; }
        .btn-amber { background: #162B1D; color: #FFFFFF; border: 1px solid #4EA038; }
        .btn-amber:hover { background: #1E3A28; }
        .btn-outline { border: 1px solid #4EA038; color: #8CE076; background: transparent; }
        .btn-outline:hover { background: rgba(78, 160, 56, .16); }
        .hero { position: relative; overflow: hidden; background: #0E1C13; color: #FFFFFF; padding: 4.5rem 1.25rem; border-bottom: 1px solid #223B2A; }
        .hero::before { content: ""; position: absolute; inset: 0; pointer-events: none; background: radial-gradient(circle at 80% 18%, rgba(78,160,56,.22) 0%, transparent 45%), radial-gradient(circle at 15% 85%, rgba(46,111,30,.18) 0%, transparent 45%); }
        .container { max-width: 1200px; margin: 0 auto; position: relative; z-index: 2; }
        .hero-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 2.5rem; align-items: center; }
        .hero h1 { font-size: clamp(2rem, 4vw, 3.05rem); line-height: 1.12; margin: 0 0 1rem; color: #FFFFFF; }
        .hero p { font-size: 1.08rem; color: #C2D0C6; margin: 0 0 1.75rem; max-width: 580px; }
        .mock { background: #13261A; border: 1px solid #24402D; border-radius: 18px; padding: 1.55rem; box-shadow: 0 24px 48px rgba(0,0,0,.4); }
        .mock-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem; margin-top: 1rem; }
        .mock-card { background: #0E1C13; padding: 1rem; border-radius: 11px; border: 1px solid #24402D; }
        section { padding: 4rem 1.25rem; }
        .sec-white { background: #FFFFFF; border-top: 1px solid #D5DFD7; border-bottom: 1px solid #D5DFD7; }
        .sec-title { text-align: center; font-size: 1.9rem; margin: 0 0 .5rem; color: #1E2923; }
        .sec-sub { text-align: center; color: #526358; max-width: 680px; margin: 0 auto 2.5rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; }
        .card { background: #FFFFFF; border: 1px solid #D5DFD7; border-radius: 14px; padding: 1.5rem; box-shadow: 0 4px 14px rgba(14,28,19,.05); }
        .card h3 { margin-top: 0; color: #1E2923; }
        .card p { color: #526358; margin-bottom: 0; }
        .badge { display: inline-block; background: rgba(78,160,56,.13); color: #2E6F1E; padding: .25rem .72rem; border-radius: 999px; font-size: .75rem; font-weight: 700; margin-bottom: .6rem; }
        .badge-amber { background: rgba(30,41,35,.09); color: #1E2923; }
        footer { background: #0E1C13; color: #C2D0C6; padding: 2.75rem 1.25rem; text-align: center; font-size: .88rem; border-top: 1px solid #223B2A; }
        .nav-toggle { display: none; background: transparent; border: 1px solid #4EA038; color: #8CE076; padding: .45rem .8rem; border-radius: 8px; font-weight: 700; cursor: pointer; min-height: 40px; }
        @media (max-width: 900px) {
            .hero-grid { grid-template-columns: 1fr; }
            .nav-toggle { display: inline-flex; align-items: center; }
            .nav-links { display: none; width: 100%; flex-direction: column; align-items: flex-start; padding-top: .75rem; border-top: 1px solid #223B2A; }
            .nav-links.open { display: flex; }
        }
        @media (max-width: 640px) {
            .hero { padding: 3rem 1rem; }
            section { padding: 2.75rem 1rem; }
            .mock-grid { grid-template-columns: 1fr; }
            .btn { width: 100%; min-height: 44px; }
        }
    </style>
</head>
<body>
<header>
    <div class="nav">
        @include('components.logo', ['size' => 'md', 'theme' => 'dark', 'showSlogan' => false])
        <button type="button" class="nav-toggle" onclick="document.getElementById('landing-nav').classList.toggle('open')">Menu</button>
        <nav id="landing-nav" class="nav-links">
            <a href="#plataforma">Funcionalidades</a>
            <a href="#como-funciona">Como Funciona</a>
            <a href="#operacoes">Operações</a>
            <a href="#planos">Planos</a>
            <a href="#faq">FAQ</a>
            <a href="#contato-saas">Demonstração</a>
            <a href="/login" class="btn btn-outline">Entrar</a>
        </nav>
    </div>
</header>

<main>
@php $wa = \App\Models\SaasConfig::whatsappConfig(); @endphp
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="badge">Brewery Operations Platform</span>
            <h1>Sua cervejaria merece uma operação mais inteligente.</h1>
            <p>Centralize produção, estoque, barris, financeiro e operações em uma única plataforma. Tenha controle sobre seu negócio e tome decisões com mais segurança.</p>
            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <a href="#contato-saas" class="btn btn-cyan">Solicitar Demonstração</a>
                <a href="#planos" class="btn btn-outline">Ver Planos</a>
                @if($wa['ativo'])
                    <a href="https://wa.me/{{ $wa['numero'] }}?text={{ rawurlencode($wa['mensagem']) }}" target="_blank" rel="noopener" class="btn btn-amber">Falar no WhatsApp</a>
                @endif
            </div>
        </div>
        <div class="mock">
            <div style="display:flex;justify-content:space-between;align-items:center;font-weight:700;">
                <span style="color:#FFFFFF;">Centro de Operações</span>
                <span style="font-size:.75rem;color:#8CE076;">Multi-Tenant Isolado</span>
            </div>
            <div class="mock-grid">
                <div class="mock-card"><div style="font-size:.78rem;color:#C2D0C6;">Produção &amp; Tanques</div><div style="font-size:1.25rem;font-weight:800;color:#8CE076;">Lotes &amp; OPs</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#C2D0C6;">Barris &amp; Chopeiras</div><div style="font-size:1.25rem;font-weight:800;color:#FFFFFF;">QR Code Mobile</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#C2D0C6;">Gestão Financeira</div><div style="font-size:1.25rem;font-weight:800;color:#8CE076;">DRE &amp; Fluxo</div></div>
                <div class="mock-card"><div style="font-size:.78rem;color:#C2D0C6;">Site da Cervejaria</div><div style="font-size:1.25rem;font-weight:800;color:#FFFFFF;">Domínio Próprio</div></div>
            </div>
        </div>
    </div>
</section>

<section id="plataforma">
    <div class="container">
        <h2 class="sec-title">Plataforma completa para cervejarias e brewpubs</h2>
        <p class="sec-sub">Tecnologia, organização e rastreabilidade ponta a ponta para substituir planilhas soltas e operar do tanque ao copo em qualquer tela.</p>
        <div class="grid-4">
            <div class="card"><span class="badge badge-amber">Produção &amp; Preço</span><h3>Produção, Tanques &amp; Precificação Real</h3><p>Receitas e fichas técnicas, ordens de produção (brassagem a envase), perdas, custo real por litro e simulador de preço para eventos e B2B.</p></div>
            <div class="card"><span class="badge">Logística</span><h3>Eventos, Barris, Chopeiras &amp; QR Code</h3><p>Ciclo completo do barril, fim da reserva dupla, proposta em PDF, aprovação digital pelo cliente, rota de entregas e leitura QR no celular.</p></div>
            <div class="card"><span class="badge">Taproom &amp; TV</span><h3>Taplist Digital &amp; Modo TV</h3><p>Cardápio ao vivo para a TV do taproom e QR Code de mesa, mostrando estilos, ABV, IBU, preços e disponibilidade em tempo real.</p></div>
            <div class="card"><span class="badge badge-amber">IoT &amp; Pagamento</span><h3>Chopeira Inteligente ESP32 (PIX &amp; Cartão)</h3><p>Autoatendimento na torneira com sensor de fluxo, liberação automática após PIX/Cartão, baixa no lote e conexão Wi-Fi Plug &amp; Play.</p></div>
            <div class="card"><span class="badge">Tempo Real</span><h3>Agenda Unificada &amp; Alertas</h3><p>Pedidos do site entram direto na agenda com sininho de alertas, radar de conflitos no dia, exportação .ics e lembretes via WhatsApp.</p></div>
            <div class="card"><span class="badge badge-amber">Presença Digital</span><h3>Site Próprio em 5 Passos &amp; Domínio</h3><p>Construtor guiado com hospedagem instantânea, banners, galeria, catálogo cervejeiro, calculadora de chope e conexão de domínio próprio.</p></div>
            <div class="card"><span class="badge">Financeiro</span><h3>Financeiro, DRE &amp; Insumos</h3><p>Contas a pagar/receber, conciliação OFX/CSV, DRE gerencial automática, centro de custos por evento e alertas de estoque mínimo.</p></div>
            <div class="card"><span class="badge badge-amber">Vendas B2B</span><h3>Portal de Revendedores B2B</h3><p>Tabela de preços exclusiva para bares e empórios parceiros, acompanhamento de entregas e recompra em 1 clique.</p></div>
        </div>
    </div>
</section>

<section id="como-funciona" class="sec-white">
    <div class="container">
        <h2 class="sec-title">Como Funciona na Prática</h2>
        <p class="sec-sub">Comece em minutos, no celular, tablet ou computador.</p>
        <div class="grid-3">
            <div class="card"><span class="badge">Passo 1</span><h3>1. Escolha seu plano</h3><p>Selecione o plano ideal para o momento da sua cervejaria e faça sua solicitação ou contratação online.</p></div>
            <div class="card"><span class="badge badge-amber">Passo 2</span><h3>2. Configure sua cervejaria e site</h3><p>Defina sua equipe, cadastre produtos, personalize seu site em 5 passos e conecte seu domínio próprio.</p></div>
            <div class="card"><span class="badge">Passo 3</span><h3>3. Opere em qualquer tela</h3><p>Controle tanques, barris, eventos, taplist, ESP32 e financeiro no celular, tablet ou computador com dados isolados.</p></div>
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
                @php $descAnual = $plano->descontoCiclo(12); @endphp
                <div class="card" style="{{ ($plano->slug ?? '') === 'completo' ? 'border:2px solid #4EA038;' : '' }}">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:.4rem;flex-wrap:wrap;">
                        <span class="badge">{{ ($plano->modo_liberacao ?? 'automatico_pagamento') === 'aprovacao_admin' ? 'Gratuito — Uso Único' : 'Liberação Automática' }}</span>
                        @if($descAnual > 0)
                            <span class="badge badge-amber">Até {{ number_format($descAnual, 0) }}% OFF no anual</span>
                        @endif
                    </div>
                    <h3>{{ $plano->nome }}</h3>
                    <div style="font-size:1.75rem;font-weight:800;color:#07172E;margin:.5rem 0;">
                        R$ {{ number_format((float) $plano->valor, 2, ',', '.') }}
                        <span style="font-size:.85rem;color:#52627A;font-weight:500;">/ {{ $plano->intervalo_dias }} dias</span>
                    </div>
                    <p style="margin-bottom:.75rem;">{{ $plano->descricao }}</p>
                    <ul style="padding-left:1.1rem;margin:0 0 1.25rem;font-size:.85rem;color:#52627A;">
                        @foreach(array_slice($plano->modulosAtivosNomes(), 0, 8) as $modNome)
                            <li>{{ $modNome }}</li>
                        @endforeach
                    </ul>
                    @if(($plano->slug ?? '') === 'enterprise-iot' || str_contains(mb_strtolower((string) ($plano->nome ?? '')), 'enterprise'))
                        <p style="font-size:.78rem;color:#92400E;background:#FFFBEB;border:1px solid #F59E0B;border-radius:8px;padding:.55rem .7rem;margin:0 0 .9rem;">
                            <strong>Software + documentação + suporte de montagem.</strong> Equipamentos físicos não inclusos (aquisição pelo contratante).
                        </p>
                    @endif
                    <a href="/contratar/{{ $plano->slug ?: $plano->id }}" class="btn btn-cyan" style="width:100%;">
                        {{ ($plano->modo_liberacao ?? 'automatico_pagamento') === 'aprovacao_admin' ? 'Solicitar Plano' : 'Contratar Plano' }}
                    </a>
                </div>
            @empty
                <div class="card">
                    <span class="badge">Básico Gratuito</span>
                    <h3>Site &amp; Taplist</h3>
                    <p style="margin-bottom:1.25rem;">Site profissional com domínio próprio, catálogo de rótulos, clientes e Taplist Digital ao vivo.</p>
                    <a href="#contato-saas" class="btn btn-cyan" style="width:100%;">Solicitar Acesso</a>
                </div>
                <div class="card">
                    <span class="badge badge-amber">Eventos</span>
                    <h3>Chope &amp; Logística</h3>
                    <p style="margin-bottom:1.25rem;">Tudo do Básico + controle completo de barris, chopeiras, QR Code mobile e agenda unificada.</p>
                    <a href="#contato-saas" class="btn btn-cyan" style="width:100%;">Contratar</a>
                </div>
                <div class="card" style="border:2px solid #4EA038;">
                    <span class="badge">Completo</span>
                    <h3>Produção, Financeiro &amp; B2B</h3>
                    <p style="margin-bottom:1.25rem;">Tudo do Eventos + tanques, OPs, insumos, simulador de precificação, DRE e portal de revendedores.</p>
                    <a href="#contato-saas" class="btn btn-cyan" style="width:100%;">Contratar</a>
                </div>
                <div class="card">
                    <span class="badge badge-amber">Enterprise IoT</span>
                    <h3>Chopeira ESP32 &amp; API</h3>
                    <p style="margin-bottom:1.25rem;">Sistemas Chopeira Inteligente ESP32 (PIX/Cartão), Wi-Fi Plug &amp; Play, API Mobile, documentação completa e suporte técnico para orientação na montagem (equipamentos físicos não inclusos).</p>
                    <a href="#contato-saas" class="btn btn-cyan" style="width:100%;">Contratar</a>
                </div>
            @endforelse
        </div>
        <div style="margin-top:1.5rem;">
            @include('components.enterprise_iot_disclaimer', ['compact' => true])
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
        <p class="sec-sub">Preencha os dados da sua cervejaria e nossa equipe entra em contato para ativar seu ambiente na plataforma LughBier.</p>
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
            <div style="grid-column:1/-1;"><button type="submit" class="btn btn-cyan" style="width:100%;">Quero Conhecer a LughBier</button></div>
        </form>
    </div>
</section>
</main>

<footer>
    <div style="margin-bottom:.9rem;display:flex;justify-content:center;">@include('components.logo', ['size' => 'lg', 'variant' => 'vertical', 'theme' => 'dark'])</div>
    <p><strong>LughBier</strong> — Gestão Inteligente para Cervejarias · Conformidade LGPD</p>
    <p style="margin:.45rem 0;color:#C2D0C6;display:flex;justify-content:center;flex-wrap:wrap;gap:.65rem 1.25rem;">
        <span>CNPJ: 58.453.955/0001-84</span>
        <span>E-mail: <a href="mailto:contato@lughbier.com.br" style="color:#8CE076;text-decoration:none;">contato@lughbier.com.br</a></span>
        @if($wa['ativo'])
            <span>Telefone / WhatsApp: <a href="https://wa.me/{{ $wa['numero'] }}" target="_blank" rel="noopener" style="color:#8CE076;text-decoration:none;font-weight:700;">{{ $wa['exibicao'] }}</a></span>
        @endif
    </p>
    <p><a href="/termos-de-uso" style="color:#8CE076;">Termos de Uso</a> · <a href="/privacidade-plataforma" style="color:#8CE076;">Política de Privacidade</a></p>
</footer>
@if($wa['ativo'])
<a href="https://wa.me/{{ $wa['numero'] }}?text={{ rawurlencode($wa['mensagem']) }}"
   target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
   style="position:fixed;right:20px;bottom:20px;z-index:60;display:inline-flex;align-items:center;gap:.5rem;background:#4EA038;color:#FFFFFF;padding:.75rem 1.05rem;border-radius:999px;font-weight:800;font-size:.9rem;text-decoration:none;box-shadow:0 10px 26px rgba(14,28,19,.32);">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.46 0 .1 5.36.1 11.96c0 2.11.55 4.17 1.6 5.98L0 24l6.23-1.63a11.93 11.93 0 0 0 5.83 1.49h.01c6.6 0 11.96-5.36 11.96-11.96 0-3.19-1.24-6.19-3.51-8.42zm-8.46 18.36h-.01a9.9 9.9 0 0 1-5.05-1.38l-.36-.22-3.7.97.99-3.61-.24-.37a9.89 9.89 0 0 1-1.52-5.27c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.46-4.44 9.9-9.91 9.88zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z"/></svg>
    <span>WhatsApp</span>
</a>
@endif
</body>
</html>
