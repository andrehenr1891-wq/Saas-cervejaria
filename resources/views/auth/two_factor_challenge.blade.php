<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificação em Duas Etapas — {{ config('saas.nome_produto') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f5f7; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.08); width: 100%; max-width: 380px; }
        h1 { font-size: 1.25rem; margin-top: 0; }
        input { width: 100%; padding: .75rem; font-size: 1.1rem; letter-spacing: .2rem; text-align: center; box-sizing: border-box; margin: .75rem 0; border: 1px solid #cbd5e1; border-radius: 6px; }
        button { width: 100%; padding: .75rem; background: #1e293b; color: #fff; border: 0; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .error { color: #b91c1c; font-size: .875rem; margin-bottom: .75rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Autenticação em 2 Etapas</h1>
        <p>Informe o código de 6 dígitos do seu aplicativo autenticador.</p>
        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ url('/2fa/verificar') }}">
            @csrf
            <input type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus placeholder="000000">
            <button type="submit">Verificar</button>
        </form>
    </div>
</body>
</html>
