<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <title>Verificação 2FA — {{ config('saas.nome_produto') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; background: linear-gradient(135deg, #0f172a 0%, #451a03 100%); display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 1rem; }
        .card { background: #fff; padding: 2rem; border-radius: 14px; box-shadow: 0 16px 36px rgba(0,0,0,.3); width: 100%; max-width: 390px; }
        .logo-wrap { display: flex; justify-content: center; margin-bottom: 1.25rem; }
        h1 { font-size: 1.2rem; margin: 0 0 .35rem; text-align: center; color: #0f172a; }
        p { font-size: .88rem; color: #64748b; text-align: center; margin: 0 0 1rem; }
        input { width: 100%; padding: .8rem; font-size: 1.2rem; letter-spacing: .25rem; text-align: center; margin: .5rem 0 1rem; border: 1px solid #cbd5e1; border-radius: 8px; }
        button { width: 100%; padding: .85rem; background: #b45309; color: #fff; border: 0; border-radius: 8px; font-weight: 700; cursor: pointer; }
        button:hover { background: #92400e; }
        .error { background: #fee2e2; color: #991b1b; padding: .65rem; border-radius: 8px; font-size: .875rem; margin-bottom: .75rem; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo-wrap">@include('components.logo', ['textColor' => '#0F172A', 'subColor' => '#B45309'])</div>
    <h1>Autenticação em 2 Etapas</h1>
    <p>Informe o código de 6 dígitos do seu aplicativo autenticador.</p>
    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="/2fa/verificar">
        @csrf
        <input type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus placeholder="000000">
        <button type="submit">Verificar Código</button>
    </form>
</div>
</body>
</html>
