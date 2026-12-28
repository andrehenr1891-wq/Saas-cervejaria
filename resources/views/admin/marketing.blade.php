@extends('layouts.painel')
@section('title', 'Plataforma — CRM, Leads & Marketing')
@section('content')
<div class="grid">
    <div class="card"><div>Total de Leads</div><h2>{{ $totalLeads }}</h2></div>
    <div class="card"><div>Leads Convertidos</div><h2 style="color:#15803d;">{{ $convertidos }}</h2></div>
    <div class="card"><div>Taxa de Conversão</div><h2 style="color:#b45309;">{{ $taxaConversao }}%</h2></div>
    <div class="card"><div>Cervejarias em Win-Back</div><h2 style="color:#dc2626;">{{ $winBackEmpresas->count() }}</h2></div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
        <h3 style="margin:0">Funil de Leads da Landing Page</h3>
        <form method="GET" action="/admin/marketing" style="display:flex;gap:8px">
            <select name="status" style="margin:0;width:auto">
                <option value="">Todos</option>
                <option value="novo" @selected(request('status') === 'novo')>Novo</option>
                <option value="contato" @selected(request('status') === 'contato')>Em Contato</option>
                <option value="trial" @selected(request('status') === 'trial')>Trial</option>
                <option value="convertido" @selected(request('status') === 'convertido')>Convertido</option>
                <option value="perdido" @selected(request('status') === 'perdido')>Perdido</option>
            </select>
            <button type="submit">Filtrar</button>
        </form>
    </div>

    <table>
        <thead><tr><th>Cervejaria</th><th>Responsável</th><th>Contato</th><th>Volume / UTM</th><th>Etapa</th><th>Converter</th></tr></thead>
        <tbody>
            @forelse($leads as $l)
                <tr>
                    <td><strong>{{ $l->nome_cervejaria }}</strong><br><small>{{ $l->cidade_uf }}</small></td>
                    <td>{{ $l->responsavel }}</td>
                    <td>
                        {{ $l->email }}<br>
                        @php $w = preg_replace('/\D+/', '', $l->whatsapp); @endphp
                        <a href="https://wa.me/{{ $w }}" target="_blank" rel="noopener">{{ $l->whatsapp }}</a>
                    </td>
                    <td>{{ $l->volume_mensal ?: '-' }}<br><small>{{ $l->origem_utm ?: 'direto' }}</small></td>
                    <td>
                        <form method="POST" action="/admin/marketing/leads/{{ $l->id }}/status">
                            @csrf
                            <select name="status" onchange="this.form.submit()" style="margin:0;padding:.3rem">
                                @foreach(['novo','contato','trial','convertido','perdido'] as $st)
                                    <option value="{{ $st }}" @selected($l->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                        @if($l->empresa_id)
                            <span class="badge">Empresa #{{ $l->empresa_id }}</span>
                        @else
                            <form method="POST" action="/admin/marketing/leads/{{ $l->id }}/converter" style="display:flex;gap:4px;flex-wrap:wrap">
                                @csrf
                                <input type="text" name="cpf_cnpj" placeholder="CNPJ" required style="width:110px;margin:0;padding:.3rem">
                                <input type="text" name="dono_login" placeholder="Login" required style="width:85px;margin:0;padding:.3rem">
                                <input type="password" name="dono_senha" placeholder="Senha 8+" minlength="8" required style="width:85px;margin:0;padding:.3rem">
                                <button type="submit">Criar Cervejaria</button>
                            </form>
                        @endif
                        <form method="POST" action="/admin/marketing/leads/{{ $l->id }}" onsubmit="return confirm('Excluir lead?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Nenhum lead capturado ainda.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div style="margin-top:10px">{{ $leads->links() }}</div>
</div>

<div class="grid">
    <div class="card">
        <h3>Reativação (Win-Back) — Cervejarias que Não Renovaram / Bloqueadas</h3>
        <table>
            <thead><tr><th>Cervejaria</th><th>Contato</th><th>Status</th><th>Ação WhatsApp</th></tr></thead>
            <tbody>
                @forelse($winBackEmpresas as $e)
                    @php $wEmp = preg_replace('/\D+/', '', (string) $e->telefone); @endphp
                    <tr>
                        <td>{{ $e->nome_fantasia ?? $e->razao_social }}</td>
                        <td>{{ $e->email }}<br><small>{{ $e->telefone }}</small></td>
                        <td><span class="badge">{{ $e->status ? 'Inadimplente' : 'Bloqueada' }}</span></td>
                        <td>
                            @if($wEmp)
                                <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://wa.me/{{ $wEmp }}?text={{ rawurlencode('Olá! Sentimos sua falta na LughBier. Temos uma condição especial para reativar sua cervejaria!') }}">Reativar WhatsApp</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Nenhuma cervejaria em risco ou inadimplente.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Campanhas de Marketing &amp; Retenção</h3>
        <form method="POST" action="/admin/marketing/campanhas">
            @csrf
            <label>Título da Campanha</label><input type="text" name="titulo" required placeholder="Retorno com 20% OFF">
            <div class="grid">
                <div>
                    <label>Público-Alvo</label>
                    <select name="publico_alvo">
                        <option value="inadimplentes">Inadimplentes</option>
                        <option value="canceladas">Canceladas</option>
                        <option value="leads">Leads em Aberto</option>
                        <option value="todos">Todos</option>
                    </select>
                </div>
                <div>
                    <label>Cupom Vinculado</label>
                    <select name="cupom_id">
                        <option value="">Sem cupom</option>
                        @foreach($cupons as $c)
                            <option value="{{ $c->id }}">{{ $c->codigo }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <label>Mensagem</label><textarea name="mensagem_template" rows="2" required placeholder="Reative seu acesso na LughBier com o cupom VOLTA20!"></textarea>
            <button type="submit">Criar Campanha</button>
        </form>
        <table>
            <thead><tr><th>Campanha</th><th>Público</th><th>Disparos</th><th>Ação</th></tr></thead>
            <tbody>
                @foreach($campanhas as $camp)
                    <tr>
                        <td>{{ $camp->titulo }} @if($camp->cupom)<br><small>Cupom: {{ $camp->cupom->codigo }}</small>@endif</td>
                        <td>{{ ucfirst($camp->publico_alvo) }}</td>
                        <td>{{ $camp->disparos_count }}</td>
                        <td style="display:flex;gap:4px;flex-wrap:wrap">
                            <form method="POST" action="/admin/marketing/campanhas/{{ $camp->id }}/disparar">
                                @csrf
                                <button type="submit" class="btn-secondary">Disparar</button>
                            </form>
                            <form method="POST" action="/admin/marketing/campanhas/{{ $camp->id }}" onsubmit="return confirm('Excluir campanha?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger">Excluir</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
