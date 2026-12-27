<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#b45309">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Login — {{ config('saas.nome_produto') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; margin: 0; min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; background: #0f172a; color: #0f172a; }
        .brand-pane { background: radial-gradient(circle at top right, #78350f 0%, #0f172a 65%); color: #f8fafc; padding: 3rem; display: flex; flex-direction: column; justify-content: space-between; }
        .brand-hero h1 { font-size: 2.25rem; line-height: 1.15; margin: 1.5rem 0 .75rem; color: #fef3c7; }
        .brand-hero p { font-size: 1.05rem; color: #cbd5e1; max-width: 440px; line-height: 1.6; }
        .pill-list { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.5rem; }
        .pill { background: rgba(251, 191, 36, .14); border: 1px solid rgba(251, 191, 36, .35); color: #fcd34d; padding: .35rem .75rem; border-radius: 999px; font-size: .8rem; font-weight: 600; }
        .form-pane { background: #f8fafc; display: flex; align-items: center; justify-content: center; padding: 2rem 1.25rem; }
        .card { background: #fff; padding: 2.25rem; border-radius: 16px; width: 100%; max-width: 410px; box-shadow: 0 12px 32px rgba(15, 23, 42, .08); border: 1px solid #e2e8f0; }
        .mobile-logo { display: none; justify-content: center; margin-bottom: 1.25rem; }
        h2 { margin: 0 0 .35rem; font-size: 1.35rem; color: #0f172a; }
        .sub { margin: 0 0 1.5rem; font-size: .9rem; color: #64748b; }
        label { font-size: .82rem; font-weight: 600; color: #334155; display: block; }
        input { width: 100%; padding: .75rem .85rem; margin: .35rem 0 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: .95rem; background: #fff; }
        input:focus { outline: 2px solid #d97706; border-color: transparent; }
        button { width: 100%; padding: .85rem; background: #b45309; color: #fff; border: 0; border-radius: 8px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: .15s; }
        button:hover { background: #92400e; }
        .err { background: #fee2e2; color: #991b1b; padding: .7rem .85rem; border-radius: 8px; font-size: .875rem; margin-bottom: 1rem; border-left: 4px solid #dc2626; }
        @media (max-width: 860px) {
            body { grid-template-columns: 1fr; background: linear-gradient(160deg, #0f172a 0%, #451a03 100%); }
            .brand-pane { display: none; }
            .form-pane { background: transparent; }
            .mobile-logo { display: flex; }
        }
    </style>
</head>
<body>
<section class="brand-pane">
    <div>@include('components.logo', ['size' => 'lg'])</div>
    <div class="brand-hero">
        <h1>Gestão completa para cervejarias artesanais.</h1>
        <p>Controle da produção no tanque, rastreio de barris e chopeiras por QR Code, eventos, financeiro e site com domínio próprio.</p>
        <div class="pill-list">
            <span class="pill">Multi-tenant Seguro</span>
            <span class="pill">Chope &amp; Eventos</span>
            <span class="pill">Produção &amp; Lotes</span>
            <span class="pill">DRE &amp; Financeiro</span>
        </div>
    </div>
    <div style="font-size:.8rem;color:#94a3b8;">&copy; {{ date('Y') }} {{ config('saas.nome_produto') }}</div>
</section>
<section class="form-pane">
    <div class="card">
        <div class="mobile-logo">@include('components.logo', ['size' => 'lg', 'textColor' => '#0F172A', 'subColor' => '#B45309'])</div>
        <h2>Acessar Plataforma</h2>
        <p class="sub">Informe suas credenciais para entrar no painel.</p>
        @if($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="/login/request">
            @csrf
            <label>Usuário</label>
            <input type="text" name="login" required autofocus placeholder="Seu login">
            <label>Senha</label>
            <input type="password" name="senha" required placeholder="••••••••">
            <button type="submit">Entrar na Plataforma</button>
        </form>
    </div>
</section>
</body>
</html>
