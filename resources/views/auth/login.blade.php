<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — {{ config('saas.nome_produto') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #0f172a; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 2rem; border-radius: 10px; width: 100%; max-width: 380px; }
        input { width: 100%; padding: .7rem; margin: .4rem 0 .9rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: .8rem; background: #b45309; color: #fff; border: 0; border-radius: 6px; font-weight: 700; cursor: pointer; }
        .err { color: #b91c1c; font-size: .875rem; margin-bottom: .75rem; }
    </style>
</head>
<body>
<div class="card">
    <h1>{{ config('saas.nome_produto') }}</h1>
    @if($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ url('/login/request') }}">
        @csrf
        <label>Usuário</label>
        <input type="text" name="login" required autofocus>
        <label>Senha</label>
        <input type="password" name="senha" required>
        <button type="submit">Entrar</button>
    </form>
</div>
</body>
</html>
