<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <title>Contratar {{ $plano->nome }} — {{ config('saas.nome_produto') }}</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, sans-serif; background: #07172E; color: #FFFFFF; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .wrap { width: 100%; max-width: 760px; background: #FFFFFF; color: #07172E; border-radius: 16px; padding: 2rem; box-shadow: 0 24px 48px rgba(0,0,0,.35); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
        label { display: block; font-size: .85rem; font-weight: 600; margin-bottom: .25rem; }
        input { width: 100%; padding: .7rem; border: 1px solid #DCE3EC; border-radius: 8px; box-sizing: border-box; }
        .btn { background: #08C6D1; color: #07172E; font-weight: 800; border: 0; border-radius: 8px; padding: .85rem 1.25rem; width: 100%; cursor: pointer; font-size: 1rem; margin-top: 1rem; }
        .err { background: #FEE2E2; color: #991B1B; padding: .75rem; border-radius: 8px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem;">
        <div>
            <h2 style="margin:0;">Plano {{ $plano->nome }}</h2>
            <p style="margin:.25rem 0 0;color:#52627A;">R$ {{ number_format((float) $plano->valor, 2, ',', '.') }} / {{ $plano->intervalo_dias }} dias · {{ ($plano->modo_liberacao ?? 'automatico_pagamento') === 'aprovacao_admin' ? 'Liberação após aprovação do administrador' : 'Liberação automática após confirmação do pagamento' }}</p>
        </div>
        <a href="/" style="color:#08C6D1;font-weight:700;text-decoration:none;">Voltar</a>
    </div>
    @if($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="/contratar/{{ $plano->slug ?: $plano->id }}">
        @csrf
        <div class="grid">
            <div><label>Razão Social *</label><input type="text" name="razao_social" required></div>
            <div><label>Nome Fantasia</label><input type="text" name="nome_fantasia"></div>
            <div><label>CPF / CNPJ *</label><input type="text" name="cpf_cnpj" required></div>
            <div><label>E-mail (para acesso) *</label><input type="email" name="email" required></div>
            <div><label>WhatsApp *</label><input type="text" name="whatsapp" required></div>
            <div><label>Cidade / UF</label><input type="text" name="cidade_uf"></div>
            @if(!$plano->ehGratuito())
                <div>
                    <label>Ciclo de Contratação</label>
                    <select name="ciclo_meses" style="width:100%;padding:.7rem;border:1px solid #DCE3EC;border-radius:8px;">
                        @foreach([1 => 'Mensal (1 mês)', 3 => 'Trimestral (3 meses)', 6 => 'Semestral (6 meses)', 12 => 'Anual (12 meses)'] as $m => $lbl)
                            @php $c = $plano->calcularValorCiclo($m); @endphp
                            <option value="{{ $m }}">
                                {{ $lbl }} — R$ {{ number_format($c['valor_final'], 2, ',', '.') }}
                                @if($c['desconto_percentual'] > 0) ({{ number_format($c['desconto_percentual'], 0) }}% OFF) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div><label>Cupom Promocional (opcional)</label><input type="text" name="cupom_codigo" placeholder="EXEMPLO20"></div>
            @endif
        </div>
        @if(!$plano->ehGratuito() && $plano->permiteRecorrencia())
            <label style="display:flex;align-items:center;gap:.45rem;margin-top:.85rem;font-weight:600;">
                <input type="checkbox" name="renovacao_automatica" value="1" checked style="width:auto;margin:0;">
                Ativar pagamento recorrente e renovação automática ao fim do ciclo
            </label>
        @elseif($plano->ehGratuito())
            <p style="font-size:.82rem;color:#52627A;margin-top:.85rem;">Uso único por cervejaria/dispositivo. Planos gratuitos não permitem renovação.</p>
        @endif

        @if(($plano->slug ?? '') === 'enterprise-iot' || str_contains(mb_strtolower((string) ($plano->nome ?? '')), 'enterprise'))
            @include('components.enterprise_iot_disclaimer', ['compact' => false])
            <label style="display:flex;align-items:flex-start;gap:.55rem;margin-top:.85rem;padding:.85rem;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-weight:600;font-size:.86rem;line-height:1.45;cursor:pointer;">
                <input type="checkbox" name="ciencia_equipamentos_nao_inclusos" value="1" required style="width:18px;height:18px;margin-top:.15rem;flex-shrink:0;">
                <span>{{ config('enterprise_iot.texto_ciencia_checkout') }}</span>
            </label>
        @endif

        <button type="submit" class="btn">{{ ($plano->modo_liberacao ?? 'automatico_pagamento') === 'aprovacao_admin' ? 'Enviar Solicitação para Aprovação' : 'Continuar para Pagamento' }}</button>
    </form>
</div>
</body>
</html>
