<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#b45309">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>@yield('title', config('saas.nome_produto'))</title>
    <style>
        :root { --primary: #b45309; --primary-dark: #92400e; --accent: #f59e0b; --bg: #f8fafc; --dark: #0f172a; --dark-2: #1e293b; --card: #ffffff; --border: #e2e8f0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: var(--bg); color: var(--dark); display: flex; min-height: 100vh; }
        aside { width: 264px; background: linear-gradient(180deg, #0f172a 0%, #111827 100%); color: #e2e8f0; padding: 1.25rem 1rem; flex-shrink: 0; display: flex; flex-direction: column; gap: .25rem; border-right: 1px solid #1e293b; }
        .brand { padding-bottom: 1rem; margin-bottom: .5rem; border-bottom: 1px solid #1e293b; }
        aside a { color: #cbd5e1; text-decoration: none; padding: .6rem .85rem; border-radius: 8px; font-size: .9rem; font-weight: 500; display: flex; align-items: center; transition: .15s; }
        aside a:hover { background: rgba(255,255,255,.06); color: #fcd34d; }
        aside a.active { background: rgba(180,83,9,.28); color: #fef3c7; border-left: 3px solid var(--accent); font-weight: 600; }
        .sep { border-top: 1px solid #1e293b; margin: .65rem 0 .25rem; font-size: .7rem; text-transform: uppercase; letter-spacing: .06em; color: #94a3b8; padding: .65rem .4rem .2rem; }
        main { flex: 1; padding: 1.5rem; max-width: 1360px; width: 100%; overflow-x: hidden; }
        .topbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; margin-bottom: 1.25rem; background: var(--card); padding: .95rem 1.25rem; border-radius: 12px; box-shadow: 0 1px 4px rgba(15,23,42,.05); border: 1px solid var(--border); }
        .badge { background: #fef3c7; color: #92400e; padding: .22rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 700; }
        .card { background: var(--card); padding: 1.25rem; border-radius: 12px; box-shadow: 0 1px 6px rgba(15,23,42,.05); border: 1px solid var(--border); margin-bottom: 1rem; overflow-x: auto; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; }
        table { width: 100%; border-collapse: collapse; margin-top: .75rem; font-size: .88rem; }
        th { background: #f8fafc; font-weight: 600; color: #475569; }
        th, td { padding: .65rem; border-bottom: 1px solid var(--border); text-align: left; }
        label { font-size: .82rem; font-weight: 600; color: #334155; display: block; }
        input, select, textarea { width: 100%; padding: .55rem .7rem; margin: .25rem 0 .75rem; border: 1px solid #cbd5e1; border-radius: 7px; font-size: .9rem; }
        button, .btn { background: var(--primary); color: #fff; border: 0; padding: .55rem 1rem; border-radius: 7px; font-weight: 600; font-size: .88rem; cursor: pointer; text-decoration: none; display: inline-block; }
        button:hover, .btn:hover { background: var(--primary-dark); }
        .btn-danger { background: #dc2626; padding: .38rem .7rem; font-size: .8rem; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-secondary { background: #334155; padding: .38rem .7rem; font-size: .8rem; }
        .ok { background: #dcfce7; color: #166534; padding: .75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-weight: 500; }
        .err { background: #fee2e2; color: #991b1b; padding: .75rem 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .mobile-toggle { display: none; background: var(--dark); color: #fff; padding: .75rem 1rem; justify-content: space-between; align-items: center; }
        @media (max-width: 860px) {
            body { flex-direction: column; }
            .mobile-toggle { display: flex; }
            aside { width: 100%; display: none; }
            aside.open { display: flex; }
        }
    </style>
</head>
<body>
<div class="mobile-toggle">
    @include('components.logo')
    <button type="button" onclick="document.getElementById('sidebar').classList.toggle('open')">Menu</button>
</div>
<aside id="sidebar">
    <div class="brand">@include('components.logo')</div>
    <a href="/gestao/indicadores" class="{{ request()->is('gestao*') ? 'active' : '' }}">Indicadores &amp; Gráficos</a>
    <a href="/financeiro/painel" class="{{ request()->is('financeiro*') ? 'active' : '' }}">Financeiro &amp; Caixa</a>
    <a href="/clientes/painel" class="{{ request()->is('clientes/painel*') ? 'active' : '' }}">Clientes</a>
    <a href="/clientes/crm" class="{{ request()->is('clientes/crm*') ? 'active' : '' }}">CRM &amp; Recompra</a>
    <a href="/produtos/painel" class="{{ request()->is('produtos*') ? 'active' : '' }}">Produtos &amp; Catálogo</a>
    <a href="/eventos/painel" class="{{ request()->is('eventos/painel*') ? 'active' : '' }}">Chope &amp; Eventos</a>
    <a href="/eventos/agenda" class="{{ request()->is('eventos/agenda*') ? 'active' : '' }}">Agenda Unificada</a>
    <a href="/eventos/entregas" class="{{ request()->is('eventos/entregas*') ? 'active' : '' }}">Rota de Entregas</a>
    <a href="/producao/painel" class="{{ request()->is('producao/painel*') ? 'active' : '' }}">Produção Cervejeira</a>
    <a href="/producao/insumos" class="{{ request()->is('producao/insumos*') ? 'active' : '' }}">Estoque de Insumos</a>
    <a href="/revendedores/painel" class="{{ request()->is('revendedores*') ? 'active' : '' }}">Revendedores</a>
    <a href="/equipe/painel" class="{{ request()->is('equipe*') ? 'active' : '' }}">Equipe &amp; Perfis</a>
    <a href="/site/editor" class="{{ request()->is('site/editor*') ? 'active' : '' }}">Editor do Site</a>
    <a href="/site/solicitacoes" class="{{ request()->is('site/solicitacoes*') ? 'active' : '' }}">Leads &amp; Orçamentos</a>
    <a href="/dominios/painel" class="{{ request()->is('dominios*') ? 'active' : '' }}">Domínios Próprios</a>
    @if(!empty(session('user_logged')['super']))
        <div class="sep">Plataforma (Super Admin)</div>
        <a href="/admin" class="{{ request()->is('admin') ? 'active' : '' }}">Cervejarias, Planos &amp; Gateways</a>
        <a href="/admin/financeiro" class="{{ request()->is('admin/financeiro*') ? 'active' : '' }}">Financeiro da Plataforma</a>
        <a href="/admin/marketing" class="{{ request()->is('admin/marketing*') ? 'active' : '' }}">CRM, Leads &amp; Marketing</a>
    @endif
    <div class="sep">Conta</div>
    <a href="/perfil" class="{{ request()->is('perfil*') ? 'active' : '' }}">Minha Conta &amp; 2FA</a>
    <a href="/login/logoff">Sair</a>
</aside>
<main>
    <div class="topbar">
        <strong style="font-size:1.1rem;">@yield('title', 'Painel')</strong>
        <div style="display:flex;align-items:center;gap:.5rem;">
            <span>{{ session('user_logged')['nome'] ?? '' }}</span>
            @if(!empty(session('user_logged')['super']))
                <span class="badge">Super Admin</span>
            @endif
        </div>
    </div>
    @if(session('impersonator_user_logged'))
        <div class="card" style="background:#fef3c7;border-left:4px solid #b45309;display:flex;justify-content:space-between;align-items:center;">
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
<script>if ('serviceWorker' in navigator) { navigator.serviceWorker.register('/sw.js').catch(()=>{}); }</script>
</body>
</html>
