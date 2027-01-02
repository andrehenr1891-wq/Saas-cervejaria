<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <title>Troca Obrigatória de Senha — {{ config('saas.nome_produto') }}</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #07172E; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .wrap { width: 100%; max-width: 460px; background: #FFFFFF; border-radius: 16px; padding: 2rem; box-shadow: 0 20px 45px rgba(0,0,0,.35); }
        label { display: block; font-size: .85rem; font-weight: 600; margin-top: .85rem; }
        input { width: 100%; padding: .75rem; border: 1px solid #DCE3EC; border-radius: 8px; box-sizing: border-box; margin-top: .25rem; }
        .btn { background: #08C6D1; color: #07172E; font-weight: 800; border: 0; border-radius: 8px; padding: .85rem; width: 100%; cursor: pointer; font-size: 1rem; margin-top: 1.25rem; }
        .err { background: #FEE2E2; color: #991B1B; padding: .75rem; border-radius: 8px; margin-bottom: 1rem; font-size: .9rem; }
        .info { background: #FEF3C7; color: #92400E; padding: .75rem; border-radius: 8px; margin-bottom: 1rem; font-size: .88rem; border-left: 4px solid #FFAE22; }
        ul.reqs { margin: .5rem 0 0 1.1rem; padding: 0; color: #52627A; font-size: .82rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h2 style="margin-top:0;">Alteração Obrigatória de Senha</h2>
    <div class="info">
        Olá, <strong>{{ $usuario->nome }}</strong>. Por segurança do Plano Básico, você precisa definir uma nova senha pessoal antes de acessar o painel.
    </div>
    @if($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="/auth/trocar-senha">
        @csrf
        <label>Nova Senha</label>
        <input type="password" name="nova_senha" required minlength="8" autocomplete="new-password">
        <label>Confirmar Nova Senha</label>
        <input type="password" name="nova_senha_confirmation" required minlength="8" autocomplete="new-password">
        <ul class="reqs">
            <li>Mínimo de 8 caracteres com letras e números (ou frase-senha com 12+ caracteres).</li>
            <li>Não reutilize a senha temporária recebida no provisionamento.</li>
        </ul>
        <button type="submit" class="btn">Salvar Nova Senha e Acessar</button>
    </form>
    <p style="text-align:center;margin-top:1rem;margin-bottom:0;">
        <a href="/login/logoff" style="color:#64748b;font-size:.85rem;">Sair desta conta</a>
    </p>
</div>
</body>
</html>
