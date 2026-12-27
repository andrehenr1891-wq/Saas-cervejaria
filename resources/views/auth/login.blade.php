<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07172E">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Acesso — {{ config('saas.nome_produto') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            margin: 0; min-height: 100vh; display: grid; grid-template-columns: 1.15fr 1fr;
            background: #07172E; color: #FFFFFF;
        }
        .brand-pane {
            position: relative; overflow: hidden;
            background: #07172E; color: #FFFFFF; padding: 3rem;
            display: flex; flex-direction: column; justify-content: space-between;
            border-right: 1px solid #1D355B;
        }
        .brand-bg {
            position: absolute; inset: 0; pointer-events: none; opacity: .22;
            background-image: radial-gradient(circle at 85% 15%, #08C6D1 0%, transparent 40%),
                              radial-gradient(circle at 15% 85%, #FFAE22 0%, transparent 38%);
        }
        .brand-content { position: relative; z-index: 2; }
        .brand-hero h1 { font-size: clamp(1.85rem, 3vw, 2.5rem); line-height: 1.15; margin: 1.5rem 0 .85rem; color: #FFFFFF; }
        .brand-hero p { font-size: 1.02rem; color: #AAB6C5; max-width: 460px; line-height: 1.6; }
        .pill-list { display: flex; flex-wrap: wrap; gap: .55rem; margin-top: 1.5rem; }
        .pill { background: rgba(8, 198, 209, .12); border: 1px solid rgba(8, 198, 209, .35); color: #08C6D1; padding: .35rem .8rem; border-radius: 999px; font-size: .78rem; font-weight: 700; }
        .pill-amber { background: rgba(255, 174, 34, .12); border-color: rgba(255, 174, 34, .35); color: #FFAE22; }
        .form-pane { background: #F5F7FA; color: #07172E; display: flex; align-items: center; justify-content: center; padding: 2rem 1.25rem; }
        .card { background: #FFFFFF; padding: 2.25rem; border-radius: 16px; width: 100%; max-width: 420px; box-shadow: 0 14px 36px rgba(7, 23, 46, .08); border: 1px solid #DCE3EC; }
        .mobile-logo { display: none; justify-content: center; margin-bottom: 1.25rem; }
        h2 { margin: 0 0 .35rem; font-size: 1.35rem; color: #07172E; }
        .sub { margin: 0 0 1.5rem; font-size: .9rem; color: #52627A; }
        label { font-size: .82rem; font-weight: 600; color: #334155; display: block; }
        input { width: 100%; padding: .75rem .85rem; margin: .35rem 0 1rem; border: 1px solid #DCE3EC; border-radius: 8px; font-size: .95rem; background: #FFFFFF; color: #07172E; }
        input:focus { outline: 2px solid #08C6D1; border-color: transparent; }
        button { width: 100%; padding: .85rem; background: #08C6D1; color: #07172E; border: 0; border-radius: 8px; font-weight: 800; font-size: 1rem; cursor: pointer; transition: .15s; }
        button:hover { background: #06A9B3; }
        .err { background: #FEE2E2; color: #991B1B; padding: .7rem .85rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1rem; border-left: 4px solid #DC2626; }
        .ok { background: #DCFCE7; color: #166534; padding: .7rem .85rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1rem; border-left: 4px solid #16A34A; }
        .help-row { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; font-size: .82rem; color: #52627A; }
        .help-row a { color: #07172E; font-weight: 600; text-decoration: none; }
        @media (max-width: 860px) {
            body { grid-template-columns: 1fr; background: #07172E; }
            .brand-pane { display: none; }
            .form-pane { background: #07172E; }
            .mobile-logo { display: flex; }
        }
    </style>
</head>
<body>
<section class="brand-pane">
    <div class="brand-bg"></div>
    <div class="brand-content">@include('components.logo', ['size' => 'lg', 'theme' => 'dark'])</div>
    <div class="brand-content brand-hero">
        <h1>Sua cervejaria merece uma operação mais inteligente.</h1>
        <p>Centralize produção no tanque, estoque de insumos, barris com QR Code, eventos e financeiro em uma única plataforma conectada.</p>
        <div class="pill-list">
            <span class="pill">Brewery Operations Platform</span>
            <span class="pill pill-amber">Produção &amp; Tanques</span>
            <span class="pill">Barris &amp; QR Code</span>
            <span class="pill pill-amber">DRE &amp; Financeiro</span>
        </div>
    </div>
    <div class="brand-content" style="font-size:.8rem;color:#AAB6C5;">&copy; {{ date('Y') }} {{ config('saas.nome_produto') }} — {{ config('saas.slogan') }}</div>
</section>
<section class="form-pane">
    <div class="card">
        <div class="mobile-logo">@include('components.logo', ['size' => 'lg', 'theme' => 'light'])</div>
        <h2>Acessar {{ config('saas.nome_produto') }}</h2>
        <p class="sub">Informe suas credenciais para entrar no centro de operações.</p>
        @if(session('flash_sucesso'))
            <div class="ok">{{ session('flash_sucesso') }}</div>
        @endif
        @if($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="/login/request" onsubmit="const b=this.querySelector('button');b.disabled=true;b.textContent='Autenticando...';">
            @csrf
            <label>Usuário</label>
            <input type="text" name="login" required autofocus placeholder="Seu login">
            <label>Senha</label>
            <input type="password" name="senha" required placeholder="••••••••">
            <button type="submit">Entrar na Plataforma</button>
        </form>
        <div class="help-row">
            <span>Esqueceu a senha? Solicite ao gestor da cervejaria.</span>
            <a href="/">Voltar ao site</a>
        </div>
    </div>
</section>
</body>
</html>
