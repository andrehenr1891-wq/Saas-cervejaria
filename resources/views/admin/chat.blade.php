@extends('layouts.painel')
@section('title', 'Chat & Alertas da Plataforma')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h3 style="margin:0;">Central de Chat &amp; Solicitações (Super Admin)</h3>
        <p class="muted" style="margin:.2rem 0 0;">Receba em tempo real pedidos de demonstração, cadastros e solicitações do plano gratuito.</p>
    </div>
    <form method="GET" action="/admin/chat" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
        <select name="tipo" style="margin:0;width:auto;">
            <option value="">Todos os tipos</option>
            <option value="demonstracao" {{ $tipo === 'demonstracao' ? 'selected' : '' }}>Demonstração / Cadastro</option>
            <option value="plano_gratuito" {{ $tipo === 'plano_gratuito' ? 'selected' : '' }}>Plano Gratuito</option>
            <option value="plano_pago" {{ $tipo === 'plano_pago' ? 'selected' : '' }}>Plano Pago</option>
        </select>
        <select name="status" style="margin:0;width:auto;">
            <option value="">Todos os status</option>
            <option value="aberto" {{ $status === 'aberto' ? 'selected' : '' }}>Aberto</option>
            <option value="em_atendimento" {{ $status === 'em_atendimento' ? 'selected' : '' }}>Em atendimento</option>
            <option value="resolvido" {{ $status === 'resolvido' ? 'selected' : '' }}>Resolvido</option>
        </select>
        <button type="submit" class="btn-secondary">Filtrar</button>
    </form>
</div>

@if($alertas->where('lido', false)->count() > 0)
<div class="card" style="border-left:4px solid var(--bo-amber);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem;">
        <strong>Alertas Recentes ({{ $alertas->where('lido', false)->count() }} não lidos)</strong>
        <form method="POST" action="/admin/chat/alertas/ler-todos" style="margin:0;">
            @csrf
            <button type="submit" class="btn-secondary">Marcar todos como lidos</button>
        </form>
    </div>
    <div style="display:flex;flex-direction:column;gap:.4rem;">
        @foreach($alertas->where('lido', false)->take(5) as $al)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;font-size:.86rem;">
                <span><span class="badge badge-amber">{{ $al->tipo === 'plano_gratuito' ? 'Plano Gratuito' : 'Demonstração' }}</span> <strong>{{ $al->titulo }}</strong> — {{ $al->descricao }}</span>
                @if($al->link)<a href="{{ $al->link }}" class="btn-secondary" style="text-decoration:none;">Abrir Chat</a>@endif
            </div>
        @endforeach
    </div>
</div>
@endif

<div style="display:grid;grid-template-columns:minmax(260px, 340px) 1fr;gap:1rem;align-items:start;">
    <div class="card" style="padding:.85rem;">
        <h4 style="margin:0 0 .75rem;">Conversas ({{ $conversas->count() }})</h4>
        @forelse($conversas as $conv)
            @php $isAtiva = $ativa && $ativa->id === $conv->id; @endphp
            <a href="/admin/chat?conversa={{ $conv->id }}&tipo={{ $tipo }}&status={{ $status }}"
               style="display:block;text-decoration:none;padding:.75rem;border-radius:10px;margin-bottom:.45rem;border:1px solid {{ $isAtiva ? 'var(--bo-amber)' : 'var(--bo-border)' }};background:{{ $isAtiva ? 'var(--bo-amber-soft)' : 'var(--bo-surface-alt)' }};color:var(--bo-text);">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.4rem;">
                    <strong style="font-size:.9rem;">{{ $conv->nome_cervejaria }}</strong>
                    @if($conv->nao_lidas_admin > 0)
                        <span class="badge" style="background:#dc2626;color:#fff;">{{ $conv->nao_lidas_admin }}</span>
                    @endif
                </div>
                <div class="muted" style="font-size:.78rem;margin-top:.2rem;">{{ $conv->nome_contato }} · {{ $conv->assunto }}</div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.35rem;font-size:.72rem;">
                    <span class="badge {{ $conv->tipo === 'plano_gratuito' ? 'badge-amber' : '' }}">{{ $conv->tipo === 'plano_gratuito' ? 'Plano Gratuito' : ($conv->tipo === 'demonstracao' ? 'Demonstração' : $conv->tipo) }}</span>
                    <span class="muted">{{ $conv->status }}</span>
                </div>
            </a>
        @empty
            <div class="empty-state">Nenhuma solicitação recebida no chat ainda.</div>
        @endforelse
    </div>

    <div class="card">
        @if($ativa)
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.75rem;padding-bottom:.85rem;border-bottom:1px solid var(--bo-border);margin-bottom:1rem;">
                <div>
                    <h3 style="margin:0;">{{ $ativa->nome_cervejaria }}</h3>
                    <div class="muted" style="margin-top:.25rem;">
                        Contato: <strong>{{ $ativa->nome_contato }}</strong>
                        @if($ativa->email) · E-mail: <strong>{{ $ativa->email }}</strong>@endif
                        @if($ativa->whatsapp) · WhatsApp: <strong>{{ $ativa->whatsapp }}</strong>@endif
                        @if($ativa->cidade_uf) · {{ $ativa->cidade_uf }}@endif
                    </div>
                </div>
                <div style="display:flex;gap:.45rem;flex-wrap:wrap;align-items:center;">
                    @if($ativa->whatsapp)
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $ativa->whatsapp) }}?text={{ rawurlencode('Olá ' . $ativa->nome_contato . ', recebemos sua solicitação na LughBier!') }}"
                           target="_blank" rel="noopener" class="btn btn-hop" style="text-decoration:none;">Chamar no WhatsApp</a>
                    @endif
                    @if($ativa->tipo === 'plano_gratuito')
                        <a href="/admin/solicitacoes" class="btn-secondary" style="text-decoration:none;">Aprovar em Solicitações</a>
                    @else
                        <a href="/admin/marketing" class="btn-secondary" style="text-decoration:none;">Ver no CRM</a>
                    @endif
                    <form method="POST" action="/admin/chat/{{ $ativa->id }}/status" style="display:inline-flex;gap:.3rem;margin:0;">
                        @csrf
                        <select name="status" onchange="this.form.submit()" style="margin:0;width:auto;padding:.35rem .55rem;">
                            <option value="aberto" {{ $ativa->status === 'aberto' ? 'selected' : '' }}>Aberto</option>
                            <option value="em_atendimento" {{ $ativa->status === 'em_atendimento' ? 'selected' : '' }}>Em atendimento</option>
                            <option value="resolvido" {{ $ativa->status === 'resolvido' ? 'selected' : '' }}>Resolvido</option>
                        </select>
                    </form>
                    <form method="POST" action="/admin/chat/{{ $ativa->id }}" onsubmit="return confirm('Excluir esta conversa?');" style="margin:0;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:.75rem;max-height:420px;overflow-y:auto;padding:.5rem .25rem;margin-bottom:1rem;">
                @foreach($ativa->mensagens as $msg)
                    @php $ehAdmin = $msg->remetente_tipo === 'admin'; @endphp
                    <div style="align-self:{{ $ehAdmin ? 'flex-end' : 'flex-start' }};max-width:85%;background:{{ $ehAdmin ? 'var(--bo-amber-soft)' : 'var(--bo-surface-alt)' }};border:1px solid var(--bo-border);border-radius:12px;padding:.75rem .95rem;">
                        <div style="font-size:.74rem;font-weight:700;color:var(--bo-muted);margin-bottom:.25rem;">
                            {{ $msg->remetente_nome }} · {{ $msg->created_at?->format('d/m/Y H:i') }}
                        </div>
                        <div style="white-space:pre-line;font-size:.9rem;">{{ $msg->mensagem }}</div>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="/admin/chat/{{ $ativa->id }}/responder">
                @csrf
                <label>Registrar nota ou resposta no histórico</label>
                <textarea name="mensagem" rows="3" required placeholder="Digite uma resposta ou anotação de atendimento..."></textarea>
                <button type="submit">Enviar no Chat</button>
            </form>
        @else
            <div class="empty-state">Selecione uma conversa à esquerda para visualizar os detalhes do solicitante.</div>
        @endif
    </div>
</div>
@endsection