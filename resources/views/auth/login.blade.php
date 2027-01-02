<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E1C13">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <link rel="apple-touch-icon" href="/images/lughbier-logo.png">
    <title>Acesso — {{ config('saas.nome_produto') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            margin: 0; min-height: 100vh; display: grid; grid-template-columns: 1.15fr 1fr;
            background: #0E1C13; color: #FFFFFF;
        }
        .brand-pane {
            position: relative; overflow: hidden;
            background: #0E1C13; color: #FFFFFF; padding: 3rem;
            display: flex; flex-direction: column; justify-content: space-between;
            border-right: 1px solid #223B2A;
        }
        .brand-bg {
            position: absolute; inset: 0; pointer-events: none; opacity: .22;
            background-image: radial-gradient(circle at 82% 18%, #4EA038 0%, transparent 45%),
                              radial-gradient(circle at 18% 85%, #2E6F1E 0%, transparent 42%);
        }
        .brand-content { position: relative; z-index: 2; }
        .brand-hero h1 { font-size: clamp(1.85rem, 3vw, 2.5rem); line-height: 1.15; margin: 1.5rem 0 .85rem; color: #FFFFFF; }
        .brand-hero p { font-size: 1.02rem; color: #C2D0C6; max-width: 470px; line-height: 1.6; }
        .pill-list { display: flex; flex-wrap: wrap; gap: .55rem; margin-top: 1.5rem; }
        .pill { background: rgba(78, 160, 56, .16); border: 1px solid rgba(78, 160, 56, .45); color: #8CE076; padding: .35rem .82rem; border-radius: 999px; font-size: .78rem; font-weight: 700; }
        .form-pane { background: #F4F6F5; color: #1E2923; display: flex; align-items: center; justify-content: center; padding: 2rem 1.25rem; }
        .card { background: #FFFFFF; padding: 2.35rem; border-radius: 18px; width: 100%; max-width: 430px; box-shadow: 0 18px 40px rgba(14, 28, 19, .08); border: 1px solid #D5DFD7; }
        .mobile-logo { display: none; justify-content: center; margin-bottom: 1.35rem; background: #0E1C13; padding: 1.15rem; border-radius: 14px; }
        h2 { margin: 0 0 .35rem; font-size: 1.38rem; color: #1E2923; }
        .sub { margin: 0 0 1.5rem; font-size: .9rem; color: #526358; }
        label { font-size: .82rem; font-weight: 600; color: #1E2923; display: block; }
        input { width: 100%; padding: .75rem .85rem; margin: .35rem 0 1rem; border: 1px solid #D5DFD7; border-radius: 9px; font-size: .95rem; background: #FFFFFF; color: #1E2923; }
        input:focus { outline: none; border-color: #4EA038; box-shadow: 0 0 0 3px rgba(78, 160, 56, .2); }
        button { width: 100%; padding: .88rem; background: #4EA038; color: #FFFFFF; border: 0; border-radius: 9px; font-weight: 800; font-size: 1rem; cursor: pointer; transition: .15s; }
        button:hover { background: #3D852A; }
        .err { background: #FEE2E2; color: #991B1B; padding: .7rem .85rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1rem; border-left: 4px solid #DC2626; }
        .ok { background: rgba(78, 160, 56, .14); color: #2E6F1E; padding: .7rem .85rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1rem; border-left: 4px solid #4EA038; }
        .help-row { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; font-size: .82rem; color: #526358; }
        .help-row a { color: #1E2923; font-weight: 700; text-decoration: none; }
        @media (max-width: 860px) {
            body { grid-template-columns: 1fr; background: #0E1C13; }
            .brand-pane { display: none; }
            .form-pane { background: #0E1C13; }
            .mobile-logo { display: flex; }
        }
    </style>
</head>
<body>
<section class="brand-pane">
    <div class="brand-bg"></div>
    <div class="brand-content">@include('components.logo', ['size' => 'xl', 'variant' => 'vertical', 'theme' => 'dark'])</div>
    <div class="brand-content brand-hero">
        <h1>Sua cervejaria merece uma operação mais inteligente.</h1>
        <p>Centralize produção no tanque, estoque de insumos, barris com QR Code, eventos e financeiro em uma única plataforma conectada.</p>
        <div class="pill-list">
            <span class="pill">Produção &amp; Tanques</span>
            <span class="pill">Barris &amp; QR Code</span>
            <span class="pill">DRE &amp; Financeiro</span>
            <span class="pill">Chopeira ESP32</span>
        </div>
    </div>
    <div class="brand-content" style="font-size:.8rem;color:#9FB0A4;">&copy; {{ date('Y') }} {{ config('saas.slogan') }}</div>
</section>
<section class="form-pane">
    <div class="card">
        <div class="mobile-logo">@include('components.logo', ['size' => 'lg', 'variant' => 'vertical', 'theme' => 'dark'])</div>
        <h2>Acessar Plataforma</h2>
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