@extends('layouts.painel')
@section('title', 'Minha Conta & Segurança')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Meus Dados</h3>
        <form method="POST" action="/perfil">
            @csrf
            <label>Login</label>
            <input type="text" value="{{ $usuario->login }}" disabled>
            <label>Nome Completo</label>
            <input type="text" name="nome" value="{{ old('nome', $usuario->nome) }}" required>
            <hr style="border:0;border-top:1px solid #e2e8f0;margin:1rem 0">
            <h4 style="margin:0 0 .5rem">Alterar Senha (opcional)</h4>
            <label>Senha Atual</label>
            <input type="password" name="senha_atual" autocomplete="current-password">
            <label>Nova Senha (mínimo 8 caracteres)</label>
            <input type="password" name="nova_senha" autocomplete="new-password">
            <label>Confirmar Nova Senha</label>
            <input type="password" name="nova_senha_confirmation" autocomplete="new-password">
            <button type="submit">Salvar Alterações</button>
        </form>
    </div>

    <div class="card">
        <h3>Autenticação em 2 Fatores (2FA)</h3>
        <p>Status atual:
            @if($usuario->two_factor_enabled)
                <span class="badge" style="background:#dcfce7;color:#166534">Ativado</span>
            @else
                <span class="badge">Desativado</span>
            @endif
        </p>
        <p style="color:#475569;font-size:.9rem">Proteja o acesso administrativo da sua cervejaria com códigos TOTP no aplicativo autenticador.</p>
        <a href="/2fa/setup" class="btn">Configurar 2FA</a>
    </div>
</div>
@endsection
