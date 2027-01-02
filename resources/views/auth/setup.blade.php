<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <title>Configuração Inicial — {{ config('saas.nome_produto') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: #07172E; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 1rem; }
        .card { background: #FFFFFF; padding: 2rem; border-radius: 14px; box-shadow: 0 18px 40px rgba(0,0,0,.35); width: 100%; max-width: 450px; border: 1px solid #DCE3EC; }
        .logo-wrap { display: flex; justify-content: center; margin-bottom: 1rem; }
        h1 { font-size: 1.25rem; margin: 0 0 .25rem; text-align: center; color: #07172E; }
        p { font-size: .88rem; color: #52627A; text-align: center; margin: 0 0 1.25rem; }
        label { font-size: .82rem; font-weight: 600; color: #334155; display: block; }
        input { width: 100%; padding: .7rem .8rem; margin: .3rem 0 .85rem; border: 1px solid #DCE3EC; border-radius: 8px; font-size: .95rem; }
        input:focus { outline: 2px solid #08C6D1; border-color: transparent; }
        button { width: 100%; padding: .85rem; background: #08C6D1; color: #07172E; border: 0; border-radius: 8px; font-weight: 800; cursor: pointer; font-size: 1rem; }
        .err { background: #FEE2E2; color: #991B1B; padding: .65rem; border-radius: 8px; font-size: .875rem; margin-bottom: .75rem; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo-wrap">@include('components.logo', ['size' => 'md', 'theme' => 'light'])</div>
    <h1>Configuração Inicial da Plataforma</h1>
    <p>Crie o primeiro Super Admin e a cervejaria piloto para iniciar.</p>
    @if($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="/setup" onsubmit="const b=this.querySelector('button');b.disabled=true;b.textContent='Criando...';">
        @csrf
        <label>Nome da Cervejaria</label><input type="text" name="nome_fantasia" value="Cedros Bier" required>
        <label>CNPJ</label><input type="text" name="cpf_cnpj" value="00.000.000/0001-00" required>
        <label>E-mail</label><input type="email" name="email" required placeholder="contato@cervejaria.com.br">
        <label>Seu Nome</label><input type="text" name="dono_nome" required placeholder="Administrador">
        <label>Login do Super Admin</label><input type="text" name="dono_login" required placeholder="admin">
        <label>Senha (mín. 8 caracteres)</label><input type="password" name="dono_senha" minlength="8" required>
        <button type="submit">Criar e Acessar Painel</button>
    </form>
</div>
</body>
</html>
