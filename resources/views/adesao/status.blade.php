<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <title>Status da Solicitação — {{ config('saas.nome_produto') }}</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #FFFFFF; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .wrap { width: 100%; max-width: 620px; background: #FFFFFF; color: #07172E; border-radius: 16px; padding: 2rem; text-align: center; }
        .badge { display: inline-block; background: rgba(8,198,209,.15); color: #07172E; padding: .35rem .85rem; border-radius: 999px; font-weight: 800; margin-bottom: .75rem; }
        .btn { display: inline-block; background: #08C6D1; color: #07172E; font-weight: 800; border-radius: 8px; padding: .85rem 1.5rem; text-decoration: none; margin-top: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <span class="badge">{{ strtoupper(str_replace('_', ' ', $pedido->status)) }}</span>
    <h2 style="margin:.25rem 0;">{{ $pedido->razao_social }}</h2>
    <p style="color:#52627A;">Plano: <strong>{{ $pedido->plano?->nome }}</strong> · Valor: <strong>R$ {{ number_format($pedido->valor_final, 2, ',', '.') }}</strong></p>

    @if(($pedido->plano?->slug ?? '') === 'enterprise-iot' || str_contains(mb_strtolower((string) ($pedido->plano?->nome ?? '')), 'enterprise'))
        @include('components.enterprise_iot_disclaimer', ['compact' => true])
    @endif

    @if($pedido->status === 'aguardando_aprovacao')
        <p>Sua solicitação foi recebida pela administração da plataforma. Assim que aprovada, suas credenciais de acesso serão enviadas para <strong>{{ $pedido->email }}</strong>.</p>
    @elseif($pedido->status === 'aguardando_pagamento')
        <p>Aguardando confirmação do pagamento ({{ strtoupper($pedido->gateway_provedor ?? 'Gateway') }} · Ref: <code>{{ $pedido->gateway_referencia }}</code>). Assim que confirmado, você poderá criar seu login e senha imediatamente.</p>
    @elseif($pedido->status === 'pagamento_confirmado')
        <p>Pagamento confirmado! Clique abaixo para criar seu login e senha de acesso:</p>
        <a href="/ativar-conta/{{ $pedido->token_ativacao }}" class="btn">Criar Login e Senha</a>
    @elseif($pedido->status === 'ativo')
        <p>Sua conta já está ativa!</p>
        <a href="/login" class="btn">Acessar Plataforma</a>
    @else
        <p>{{ $pedido->observacao_admin ?: 'Solicitação recusada.' }}</p>
    @endif
</div>
</body>
</html>
