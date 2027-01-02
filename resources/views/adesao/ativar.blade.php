<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <title>Criar Acesso — {{ config('saas.nome_produto') }}</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #FFFFFF; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .wrap { width: 100%; max-width: 460px; background: #FFFFFF; color: #07172E; border-radius: 16px; padding: 2rem; }
        label { display: block; font-size: .85rem; font-weight: 600; margin-top: .75rem; }
        input { width: 100%; padding: .75rem; border: 1px solid #DCE3EC; border-radius: 8px; box-sizing: border-box; margin-top: .25rem; }
        .btn { background: #08C6D1; color: #07172E; font-weight: 800; border: 0; border-radius: 8px; padding: .85rem; width: 100%; cursor: pointer; font-size: 1rem; margin-top: 1.25rem; }
        .err { background: #FEE2E2; color: #991B1B; padding: .75rem; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h2 style="margin-top:0;">Ativar Conta — {{ $pedido->razao_social }}</h2>
    <p style="color:#52627A;">Pagamento confirmado! Defina seu usuário e senha para acessar a LughBier.</p>
    @if($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="/ativar-conta/{{ $pedido->token_ativacao }}">
        @csrf
        <label>Nome do Responsável</label>
        <input type="text" name="dono_nome" value="{{ old('dono_nome', $pedido->nome_fantasia ?: $pedido->razao_social) }}" placeholder="Nome completo do administrador">
        <label>Login de Acesso</label>
        <input type="text" name="login" value="{{ old('login') }}" required placeholder="Ex.: cervejaria.cedros">
        <label>Senha (mín. 8 caracteres com letras e números, ou frase-senha de 12+ caracteres)</label>
        <input type="password" name="senha" required minlength="8">
        <label>Confirmar Senha</label>
        <input type="password" name="senha_confirmation" required minlength="8">
        <button type="submit" class="btn">Ativar Conta e Ir para Login</button>
    </form>
</div>
</body>
</html>
