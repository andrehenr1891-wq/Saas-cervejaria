@extends('layouts.painel')
@section('title', 'WhatsApp & Contato — Super Admin')
@section('content')
<div class="card" style="border-left:4px solid {{ ($whatsappConfig['ativo'] ?? true) ? '#16a34a' : '#dc2626' }};">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;">
        <div>
            <h3 style="margin:0;">Botão e Ícone Flutuante do WhatsApp (Landing Page)</h3>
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
@endsection
