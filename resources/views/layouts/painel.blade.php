<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E1C13">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <link rel="apple-touch-icon" href="/images/lughbier-logo.png">
    <link rel="stylesheet" href="/css/brewops-ds.css">
    <title>@yield('title', config('saas.nome_produto')) — {{ config('saas.nome_produto') }}</title>
    <style>
        body { display: flex; min-height: 100vh; }
        aside {
            width: 272px; background: #0E1C13; color: #FFFFFF; padding: 1.15rem .9rem;
            flex-shrink: 0; display: flex; flex-direction: column; gap: .2rem;
            border-right: 1px solid #223B2A;
        }
        .brand { padding: .35rem .25rem 1rem; margin-bottom: .5rem; border-bottom: 1px solid #223B2A; display: flex; justify-content: center; }
        aside a {
            color: #C2D0C6; text-decoration: none; padding: .52rem .75rem; border-radius: 9px;
            font-size: .87rem; font-weight: 500; display: flex; align-items: center; gap: .55rem; transition: .15s;
        }
        aside a:hover { background: rgba(78, 160, 56, .12); color: #FFFFFF; }
        aside a.active { background: rgba(78, 160, 56, .2); color: #8CE076; border-left: 3px solid #4EA038; font-weight: 700; }
        aside a svg { width: 16px; height: 16px; flex-shrink: 0; opacity: .9; }
        .sep { border-top: 1px solid #223B2A; margin: .55rem 0 .2rem; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: #7C9283; padding: .55rem .4rem .15rem; }
        main { flex: 1; padding: 1.35rem; max-width: 1400px; width: 100%; overflow-x: hidden; }
        .topbar {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem;
            margin-bottom: 1.25rem; background: var(--bo-surface); padding: .85rem 1.2rem;
            border-radius: 14px; box-shadow: var(--bo-shadow); border: 1px solid var(--bo-border);
        }
        .mobile-toggle { display: none; background: #0E1C13; color: #FFFFFF; padding: .65rem 1rem; justify-content: space-between; align-items: center; border-bottom: 1px solid #223B2A; }
        @media (max-width: 1024px) {
            body { flex-direction: column; overflow-x: hidden; }
            .mobile-toggle { display: flex; }
            aside { width: 100%; display: none; }
            aside.open { display: flex; }
            main { padding: .9rem .75rem; }
        }
    </style>
    <script>
        (function () {
            const saved = localStorage.getItem('lughbier_theme') || localStorage.getItem('maltaris_theme') || localStorage.getItem('brewops_theme');
            if (saved === 'dark' || saved === 'light') {
                document.documentElement.setAttribute('data-theme', saved);
            }
        })();
    </script>
</head>
<body>
<div class="mobile-toggle">
    @include('components.logo', ['size' => 'sm', 'theme' => 'dark', 'showSlogan' => false])
    <button type="button" onclick="document.getElementById('sidebar').classList.toggle('open')">Menu</button>
</div>
<aside id="sidebar">
    <div class="brand">@include('components.logo', ['size' => 'lg', 'variant' => 'vertical', 'theme' => 'dark'])</div>

    <div class="sep">Visão Geral</div>
    <a href="/gestao/indicadores" class="{{ request()->is('gestao/indicadores*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        Indicadores &amp; Operação
    </a>
    @if(\App\Models\Plano::tenantPermite('alertas'))
    <a href="/gestao/alertas" class="{{ request()->is('gestao/alertas*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        Central de Alertas
    </a>
    @endif

    @if(\App\Models\Plano::tenantPermite('producao') || \App\Models\Plano::tenantPermite('insumos') || \App\Models\Plano::tenantPermite('produtos'))
    <div class="sep">Produção &amp; Estoque</div>
    @if(\App\Models\Plano::tenantPermite('producao'))
    <a href="/producao/painel" class="{{ request()->is('producao/painel*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 3h6v4l4 6v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-6l4-6V3z"/></svg>
        Tanques, Receitas &amp; Lotes
    </a>
    @endif
    @if(\App\Models\Plano::tenantPermite('insumos'))
    <a href="/producao/insumos" class="{{ request()->is('producao/insumos*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        Estoque de Insumos
    </a>
    @endif
    @if(\App\Models\Plano::tenantPermite('precificacao'))
    <a href="/producao/precificacao" class="{{ request()->is('producao/precificacao*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        Precificação &amp; Margem
    </a>
    @endif
    @if(\App\Models\Plano::tenantPermite('produtos'))
    <a href="/produtos/painel" class="{{ request()->is('produtos*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
        Produtos &amp; Catálogo
    </a>
    @endif
    @endif

    <div class="sep">Barris, Eventos &amp; Comercial</div>
    @if(\App\Models\Plano::tenantPermite('eventos_barris'))
    <a href="/eventos/painel" class="{{ request()->is('eventos/painel*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="7" ry="3"/><path d="M5 5v14c0 1.66 3.13 3 7 3s7-1.34 7-3V5"/></svg>
        Barris, Chope &amp; Eventos
    </a>
    <a href="/eventos/agenda" class="{{ request()->is('eventos/agenda*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        Agenda Unificada
    </a>
    <a href="/eventos/entregas" class="{{ request()->is('eventos/entregas*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        Rota de Entregas &amp; QR
    </a>
    @endif
    @if(\App\Models\Plano::tenantPermite('taplist'))
    <a href="/taplist" class="{{ request()->is('taplist*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
        Taplist Digital &amp; TV
    </a>
    @endif
    @if(\App\Models\Plano::tenantPermite('tap_iot'))
    <a href="/tap-iot" class="{{ request()->is('tap-iot') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83"/></svg>
        Chopeira ESP32 &amp; IoT
    </a>
    <a href="/tap-iot/conectar" class="{{ request()->is('tap-iot/conectar*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
        Conectar Wi-Fi (ESP32)
    </a>
    <a href="/tap-iot/montagem" class="{{ request()->is('tap-iot/montagem*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
        Montagem &amp; Firmware ESP32
    </a>
    @endif
    @if(\App\Models\Plano::tenantPermite('clientes_crm'))
    <a href="/clientes/painel" class="{{ request()->is('clientes/painel*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        Clientes
    </a>
    <a href="/clientes/crm" class="{{ request()->is('clientes/crm*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
        CRM &amp; Recompra
    </a>
    @endif
    @if(\App\Models\Plano::tenantPermite('revendedores'))
    <a href="/revendedores/painel" class="{{ request()->is('revendedores*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
        Revendedores B2B
    </a>
    @endif

    @if(\App\Models\Plano::tenantPermite('financeiro'))
    <div class="sep">Financeiro &amp; Relatórios</div>
    <a href="/financeiro/painel" class="{{ request()->is('financeiro*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        Financeiro, DRE &amp; Caixa
    </a>
    @endif

    @if(\App\Models\Plano::tenantPermite('site_publico'))
    <div class="sep">Site da Cervejaria</div>
    <a href="/site/editor" class="{{ request()->is('site/editor*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        Editor do Site
    </a>
    <a href="/site/solicitacoes" class="{{ request()->is('site/solicitacoes*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        Leads &amp; Orçamentos
    </a>
    <a href="/dominios/painel" class="{{ request()->is('dominios*') ? 'active' : '' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/></svg>
        Domínios Próprios
    </a>
    @endif

    @if(!empty(session('user_logged')['super']))
        @php
            try {
                $chatNaoLidas = (int) \App\Models\SaasChatConversa::sum('nao_lidas_admin');
            } catch (\Throwable) {
                $chatNaoLidas = 0;
            }
        @endphp
        <div class="sep">Plataforma (Super Admin)</div>
        <a href="/admin" class="{{ request()->is('admin') ? 'active' : '' }}">Cervejarias, Planos &amp; Gateways</a>
        <a href="/admin/chat" class="{{ request()->is('admin/chat*') ? 'active' : '' }}">
            <span>Chat &amp; Solicitações</span>
            @if($chatNaoLidas > 0)
                <span class="badge" style="background:#dc2626;color:#fff;margin-left:auto;">{{ $chatNaoLidas }}</span>
            @endif
        </a>
        <a href="/admin/solicitacoes" class="{{ request()->is('admin/solicitacoes*') ? 'active' : '' }}">Solicitações &amp; Compras</a>
        <a href="/admin/financeiro" class="{{ request()->is('admin/financeiro*') ? 'active' : '' }}">Financeiro da Plataforma</a>
        <a href="/admin/marketing" class="{{ request()->is('admin/marketing*') ? 'active' : '' }}">CRM, Leads &amp; Marketing</a>
        <a href="/admin/iot-hardware" class="{{ request()->is('admin/iot-hardware*') ? 'active' : '' }}">Engenharia ESP32 (IoT)</a>
        <a href="/admin/backups" class="{{ request()->is('admin/backups*') ? 'active' : '' }}">Backups da Plataforma</a>
    @endif

    <div class="sep">Configurações</div>
    <a href="/equipe/painel" class="{{ request()->is('equipe*') ? 'active' : '' }}">Equipe &amp; Perfis</a>
    <a href="/backup" class="{{ request()->is('backup*') ? 'active' : '' }}">Backup &amp; Restauração</a>
    <a href="/perfil" class="{{ request()->is('perfil*') ? 'active' : '' }}">Minha Conta &amp; 2FA</a>
    <a href="/login/logoff">Sair</a>
</aside>
<main>
    <div class="topbar">
        <strong style="font-size:1.1rem;">@yield('title', 'Centro de Operações')</strong>
        <div style="display:flex;align-items:center;gap:.65rem;flex-wrap:wrap;">
            @if(!empty(session('user_logged')['super']))
                @php
                    try {
                        $adminAlertas = \App\Models\SaasAdminAlerta::where('lido', false)->count();
                    } catch (\Throwable) {
                        $adminAlertas = 0;
                    }
                @endphp
                <a href="/admin/chat" class="btn-secondary" style="text-decoration:none;display:inline-flex;align-items:center;gap:.35rem;">
                    Chat &amp; Alertas
                    @if($adminAlertas > 0)
                        <span class="badge" style="background:#dc2626;color:#fff;">{{ $adminAlertas }}</span>
                    @endif
                </a>
            @endif
            @if(\App\Models\Plano::tenantPermite('alertas') && app(\App\Support\TenantContext::class)->hasTenant())
                @php
                    try {
                        $naoLidos = \App\Models\TenantAlerta::where('lido', false)->count();
                    } catch (\Throwable) {
                        $naoLidos = 0;
                    }
                @endphp
                <a href="/gestao/alertas" class="btn-secondary" style="text-decoration:none;display:inline-flex;align-items:center;gap:.35rem;">
                    Alertas
                    @if($naoLidos > 0)
                        <span class="badge" style="background:#dc2626;color:#fff;">{{ $naoLidos }}</span>
                    @endif
                </a>
            @endif
            <button type="button" class="btn-secondary" onclick="toggleBrewOpsTheme()" id="theme-btn">Tema Escuro</button>
            <span style="font-weight:600;font-size:.9rem;">{{ session('user_logged')['nome'] ?? '' }}</span>
            @if(!empty(session('user_logged')['super']))
                <span class="badge">Super Admin</span>
            @endif
        </div>
    </div>
    @if(session('impersonator_user_logged'))
        <div class="card" style="border-left:4px solid #FFAE22;display:flex;justify-content:space-between;align-items:center;">
            <span><strong>Modo Impersonação:</strong> Visualizando empresa #{{ session('user_logged')['empresa'] ?? '' }}.</span>
            <form method="POST" action="/admin/sair-impersonacao">@csrf<button type="submit" class="btn-secondary">Voltar ao Super Admin</button></form>
        </div>
    @endif
    @if(session('flash_sucesso'))
        <div class="ok">{{ session('flash_sucesso') }}</div>
    @endif
    @if($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    @yield('content')
</main>
<script>
function updateThemeBtn() {
    const t = document.documentElement.getAttribute('data-theme') || 'light';
    const b = document.getElementById('theme-btn');
    if (b) b.textContent = t === 'dark' ? 'Tema Claro' : 'Tema Escuro';
}
function toggleBrewOpsTheme() {
    const cur = document.documentElement.getAttribute('data-theme') || 'light';
    const next = cur === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('lughbier_theme', next);
    updateThemeBtn();
}
updateThemeBtn();
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('table').forEach(function (tbl) {
        if (!tbl.parentElement.classList.contains('table-wrap')) {
            const w = document.createElement('div');
            w.className = 'table-wrap';
            tbl.parentNode.insertBefore(w, tbl);
            w.appendChild(tbl);
        }
    });
    const prefetched = new Set();
    document.querySelectorAll('aside a[href^="/"]').forEach(function (link) {
        link.addEventListener('mouseenter', function () {
            const href = link.getAttribute('href');
            if (!href || href === '/login/logoff' || prefetched.has(href)) return;
            prefetched.add(href);
            const pf = document.createElement('link');
            pf.rel = 'prefetch';
            pf.href = href;
            document.head.appendChild(pf);
        }, { passive: true });
    });
});
if ('serviceWorker' in navigator) { navigator.serviceWorker.register('/sw.js').catch(()=>{}); }
</script>
</body>
</html>
