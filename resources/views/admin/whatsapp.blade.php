@extends('layouts.painel')
@section('title', 'WhatsApp & Automação — Super Admin')
@section('content')
<div class="card" style="border-left:4px solid {{ ($whatsappConfig['ativo'] ?? true) ? '#16a34a' : '#dc2626' }};">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;">
        <div>
            <h3 style="margin:0;">1. Botão e Ícone Flutuante do WhatsApp (Landing Page)</h3>
            <div class="muted">Configure o número oficial ou oculte completamente os botões e o ícone flutuante de WhatsApp na página inicial.</div>
        </div>
        <span class="badge" style="background:{{ ($whatsappConfig['ativo'] ?? true) ? '#16a34a' : '#dc2626' }};color:#fff;">
            {{ ($whatsappConfig['ativo'] ?? true) ? 'Visível na Landing Page' : 'Oculto na Landing Page' }}
        </span>
    </div>

    <form method="POST" action="/admin/configuracoes/whatsapp" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;align-items:end;">
        @csrf
        <div>
            <label>Número WhatsApp (somente dígitos com DDI)</label>
            <input type="text" name="whatsapp_numero" value="{{ $whatsappConfig['numero'] ?? '5531996373847' }}" required style="margin:0;">
        </div>
        <div>
            <label>Texto de Exibição (Rodapé)</label>
            <input type="text" name="whatsapp_exibicao" value="{{ $whatsappConfig['exibicao'] ?? '(31) 99637-3847' }}" style="margin:0;">
        </div>
        <div style="grid-column:1 / -1;">
            <label>Mensagem Automática ao Clicar</label>
            <input type="text" name="whatsapp_mensagem" value="{{ $whatsappConfig['mensagem'] ?? '' }}" style="margin:0;">
        </div>
        <div style="grid-column:1 / -1;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;padding-top:.5rem;">
            <label style="display:flex;align-items:center;gap:.55rem;margin:0;cursor:pointer;font-weight:600;">
                <input type="hidden" name="whatsapp_ativo" value="0">
                <input type="checkbox" name="whatsapp_ativo" value="1" @checked($whatsappConfig['ativo'] ?? true) style="width:18px;height:18px;margin:0;">
                Exibir botão e ícone flutuante do WhatsApp na Landing Page
            </label>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <a href="/" target="_blank" class="btn-secondary" style="text-decoration:none;">Ver Landing Page</a>
                <button type="submit">Salvar Configuração</button>
            </div>
        </div>
    </form>
</div>

<div class="grid">
    <div class="card">
        <h3>2. Conector da API de WhatsApp Automatizado</h3>
        <form method="POST" action="/admin/whatsapp/api">
            @csrf
            <label>Provedor</label>
            <select name="provedor">
                <option value="dry_run" @selected(($apiConfig['provedor'] ?? '') === 'dry_run')>Simulado / Fila Interna (Sem API Externa)</option>
                <option value="evolution_api" @selected(($apiConfig['provedor'] ?? '') === 'evolution_api')>Evolution API (WhatsApp Web / QR Code)</option>
                <option value="zapi" @selected(($apiConfig['provedor'] ?? '') === 'zapi')>Z-API</option>
                <option value="meta_cloud" @selected(($apiConfig['provedor'] ?? '') === 'meta_cloud')>WhatsApp Cloud API (Meta Oficial)</option>
            </select>
            <label>URL Base da API</label>
            <input type="url" name="url" value="{{ $apiConfig['url'] ?? '' }}" placeholder="https://api.seudominio.com.br">
            <label>Instância / Phone Number ID</label>
            <input type="text" name="instancia" value="{{ $apiConfig['instancia'] ?? '' }}" placeholder="lughbier-oficial">
            <label>Token / API Key {{ !empty($apiConfig['tem_token']) ? '(criptografado — preencha apenas para alterar)' : '' }}</label>
            <input type="password" name="token" placeholder="••••••••••••••••" autocomplete="new-password">
            <label>Webhook de Captação Automática de Leads</label>
            <input type="text" readonly value="{{ url('/webhooks/whatsapp/' . ($apiConfig['webhook_token'] ?? '')) }}" onclick="this.select();">
            <button type="submit">Salvar API</button>
        </form>
    </div>

    <div class="card">
        <h3>Testar Disparo &amp; Régua D-3</h3>
        <form method="POST" action="/admin/whatsapp/testar" style="margin-bottom:1.25rem;">
            @csrf
            <label>Telefone Destino (com DDD)</label>
            <input type="text" name="telefone_teste" required placeholder="31999998888">
            <label>Template para Teste</label>
            <select name="evento">
                @foreach($templates ?? [] as $tpl)
                    <option value="{{ $tpl->evento }}">{{ $tpl->titulo }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary">Testar Disparo</button>
        </form>

        <hr style="border:0;border-top:1px solid #e2e8f0;margin:1rem 0;">
        <p class="muted" style="font-size:.86rem;">Executa imediatamente a verificação de vencimento (3 dias antes) para Plano Básico e assinaturas não recorrentes.</p>
        <form method="POST" action="/admin/whatsapp/executar-regua">
            @csrf
            <button type="submit" style="width:100%;">Executar Régua D-3 Agora</button>
        </form>
    </div>
</div>

<div class="card">
    <h3>3. Templates Automáticos Editáveis</h3>
    <p class="muted" style="font-size:.85rem;">Variáveis disponíveis: <code>{nome}</code>, <code>{cervejaria}</code>, <code>{plano}</code>, <code>{login}</code>, <code>{senha_temporaria}</code>, <code>{link_acesso}</code>, <code>{link_assinatura}</code>, <code>{data_vencimento}</code>.</p>
    <div style="display:grid;gap:1rem;">
        @foreach($templates ?? [] as $tpl)
            <form method="POST" action="/admin/whatsapp/templates/{{ $tpl->id }}" style="border:1px solid #e2e8f0;border-radius:10px;padding:.85rem;">
                @csrf
                @method('PUT')
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem;">
                    <strong>{{ $tpl->titulo }} <span class="badge">{{ $tpl->evento }}</span></strong>
                    <div style="display:flex;align-items:center;gap:.75rem;">
                        <label style="margin:0;display:flex;align-items:center;gap:.3rem;">
                            Dias antes: <input type="number" name="dias_antes" value="{{ $tpl->dias_antes }}" min="0" max="30" style="width:65px;margin:0;padding:.25rem;">
                        </label>
                        <label style="margin:0;display:flex;align-items:center;gap:.35rem;cursor:pointer;">
                            <input type="checkbox" name="ativo" value="1" @checked($tpl->ativo) style="width:auto;margin:0;"> Ativo
                        </label>
                    </div>
                </div>
                <textarea name="mensagem_template" rows="3" required style="margin-bottom:.5rem;">{{ $tpl->mensagem_template }}</textarea>
                <button type="submit" class="btn-secondary">Salvar Template</button>
            </form>
        @endforeach
    </div>
</div>

<div class="card">
    <h3>4. Histórico e Fila de Disparos Automáticos</h3>
    <table>
        <thead><tr><th>Data</th><th>Evento</th><th>Telefone</th><th>Mensagem (senhas ocultas)</th><th>Status</th><th>Ação</th></tr></thead>
        <tbody>
        @forelse($disparos ?? [] as $d)
            <tr>
                <td>{{ $d->created_at }}</td>
                <td><span class="badge">{{ $d->evento }}</span></td>
                <td>{{ $d->telefone }}</td>
                <td style="max-width:340px;font-size:.82rem;">{{ $d->mensagem_resumo }}</td>
                <td>{{ $d->status }}</td>
                <td>
                    @if($d->status === 'falha')
                        <form method="POST" action="/admin/whatsapp/disparos/{{ $d->id }}/reenviar" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn-secondary">Reenviar</button>
                        </form>
                    @else
                        <span class="muted">{{ $d->provedor }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Nenhum disparo automático registrado ainda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
