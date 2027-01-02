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

        @if(!empty($assinatura))
            <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.25rem 0">
            <h3 style="margin-top:0;">Assinatura &amp; Renovação</h3>
            <p style="font-size:.9rem;">
                Plano: <strong>{{ $assinatura->plano?->nome ?? '-' }}</strong> ·
                Ciclo: <strong>{{ $assinatura->ciclo_meses ?: 1 }} mês(es)</strong> ·
                Status: <span class="badge">{{ $assinatura->status }}</span>
            </p>
            @if($assinatura->plano && !$assinatura->plano->ehGratuito())
                <form method="POST" action="/perfil/renovacao">
                    @csrf
                    <button type="submit" class="btn-secondary">
                        {{ $assinatura->renovacao_automatica ? 'Desativar Renovação Automática' : 'Ativar Renovação Automática' }}
                    </button>
                </form>
            @else
                <p style="font-size:.82rem;color:#64748b;">Plano gratuito não possui renovação automática.</p>
            @endif
            @if(($assinatura->plano?->slug ?? '') === 'enterprise-iot' || str_contains(mb_strtolower((string) ($assinatura->plano?->nome ?? '')), 'enterprise'))
                @include('components.enterprise_iot_disclaimer', ['compact' => true])
            @endif
        @endif
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.75rem;">
        <h3 style="margin:0;">Sessões Ativas</h3>
        <form method="POST" action="/perfil/sessoes/revogar-outras" style="margin:0;">
            @csrf
            <button type="submit" class="btn-secondary">Encerrar Outras Sessões</button>
        </form>
    </div>
    <table>
        <thead><tr><th>Data/Hora</th><th>IP</th><th>Status</th><th>Ação</th></tr></thead>
        <tbody>
        @forelse($sessoesAtivas ?? [] as $ac)
            <tr>
                <td>{{ $ac->created_at }}</td>
                <td>{{ $ac->ip_address ?: '-' }}</td>
                <td>
                    @if(($ac->hash ?? '') === (session('user_logged')['hash'] ?? ''))
                        <span class="badge" style="background:#dcfce7;color:#166534;">Sessão Atual</span>
                    @else
                        <span class="badge">Ativa</span>
                    @endif
                </td>
                <td>
                    @if(($ac->hash ?? '') !== (session('user_logged')['hash'] ?? ''))
                    <form method="POST" action="/perfil/sessoes/{{ $ac->id }}/revogar" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-danger">Encerrar</button>
                    </form>
                    @else
                    <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Nenhuma sessão ativa registrada.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
