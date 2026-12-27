<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('saas.nome_produto'))</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; display: flex; min-height: 100vh; }
        aside { width: 250px; background: #0f172a; color: #e2e8f0; padding: 1.25rem 1rem; flex-shrink: 0; display: flex; flex-direction: column; gap: .3rem; }
        aside h2 { font-size: 1.05rem; margin: 0 0 1rem; color: #fbbf24; }
        aside a { color: #cbd5e1; text-decoration: none; padding: .5rem .75rem; border-radius: 6px; font-size: .9rem; display: block; }
        aside a:hover, aside a.active { background: #1e293b; color: #fff; }
        .sep { border-top: 1px solid #334155; margin: .55rem 0; font-size: .72rem; text-transform: uppercase; color: #94a3b8; padding-top: .55rem; }
        main { flex: 1; padding: 1.5rem; max-width: 1240px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; background: #fff; padding: .85rem 1.25rem; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.05); }
        .card { background: #fff; padding: 1.25rem; border-radius: 8px; box-shadow: 0 1px 6px rgba(0,0,0,.06); margin-bottom: 1rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; }
        table { width: 100%; border-collapse: collapse; margin-top: .75rem; font-size: .9rem; }
        th, td { padding: .6rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
        input, select, textarea { width: 100%; padding: .55rem; margin: .25rem 0 .7rem; border: 1px solid #cbd5e1; border-radius: 6px; }
        button, .btn { background: #b45309; color: #fff; border: 0; padding: .6rem 1rem; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; }
        .ok { background: #dcfce7; color: #166534; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
        @media (max-width: 768px) { body { flex-direction: column; } aside { width: 100%; } }
    </style>
</head>
<body>
<aside>
    <h2>{{ config('saas.nome_produto') }}</h2>
    <a href="/gestao/indicadores">Indicadores</a>
    <a href="/clientes/painel">Clientes</a>
    <a href="/produtos/painel">Produtos &amp; Catálogo</a>
    <a href="/eventos/painel">Chope &amp; Eventos</a>
    <a href="/producao/painel">Produção Cervejeira</a>
    <a href="/revendedores/painel">Revendedores</a>
    <a href="/site/editor">Editor do Site</a>
    <a href="/dominios/painel">Domínios Próprios</a>
    @if(!empty(session('user_logged')['super']))
        <div class="sep">Plataforma (Super Admin)</div>
        <a href="/admin">Cervejarias, Planos &amp; Gateways</a>
    @endif
    <div class="sep">Conta</div>
    <a href="/login/logoff">Sair</a>
</aside>
<main>
    <div class="topbar">
        <strong>@yield('title', 'Painel')</strong>
        <span>Usuário: <strong>{{ session('user_logged')['nome'] ?? '' }}</strong>
            @if(!empty(session('user_logged')['super'])) (Super Admin) @endif
        </span>
    </div>
    @if(session('flash_sucesso'))
        <div class="ok">{{ session('flash_sucesso') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
