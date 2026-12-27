@extends('layouts.painel')
@section('title', 'Chope para Eventos')
@section('content')
<div class="grid">
    <div class="card">
        <h3>Novo Lote</h3>
        <form method="POST" action="/eventos/lotes">
            @csrf
            <label>Código do Lote</label><input type="text" name="codigo_lote" required placeholder="LT-001">
            <label>Estilo</label><input type="text" name="estilo" required placeholder="Pilsen">
            <label>Volume (L)</label><input type="number" step="1" name="volume_inicial_litros" required>
            <label>Data Envase</label><input type="date" name="data_envase" required>
            <label>Validade</label><input type="date" name="data_validade" required>
            <button type="submit">Cadastrar Lote</button>
        </form>
    </div>
    <div class="card">
        <h3>Novo Barril</h3>
        <form method="POST" action="/eventos/barris">
            @csrf
            <label>Código / QR</label><input type="text" name="codigo" required placeholder="BR-01">
            <label>Capacidade (L)</label><input type="number" step="1" name="capacidade_litros" value="50" required>
            <button type="submit">Cadastrar Barril</button>
        </form>
    </div>
    <div class="card">
        <h3>Nova Chopeira</h3>
        <form method="POST" action="/eventos/chopeiras">
            @csrf
            <label>Código / QR</label><input type="text" name="codigo" required placeholder="CH-01">
            <label>Modelo</label><input type="text" name="modelo" required placeholder="Elétrica 2T">
            <label>Torneiras</label><input type="number" name="torneiras" value="2" required>
            <button type="submit">Cadastrar Chopeira</button>
        </form>
    </div>
</div>

<div class="card">
    <h3>Novo Pedido de Evento</h3>
    <form method="POST" action="/eventos/pedidos">
        @csrf
        <div class="grid">
            <div><label>Cliente / Organizador</label><input type="text" name="cliente_nome" required></div>
            <div><label>WhatsApp</label><input type="text" name="cliente_telefone"></div>
            <div><label>Data do Evento</label><input type="date" name="data_evento" required></div>
            <div><label>Litros Solicitados</label><input type="number" step="1" name="litros_solicitados" required></div>
            <div><label>Valor Total (R$)</label><input type="number" step="0.01" name="valor_total" value="0"></div>
            <div><label>Custo Estimado (R$)</label><input type="number" step="0.01" name="custo_estimado" value="0"></div>
        </div>
        <button type="submit">Criar Pedido de Evento</button>
    </form>
</div>

<div class="card">
    <h3>Ativos Fora (Em Clientes) — {{ count($ativosFora) }}</h3>
    <table>
        <thead><tr><th>Tipo</th><th>Código</th><th>Pedido</th><th>Cliente</th><th>Dias Fora</th></tr></thead>
        <tbody>
        @forelse($ativosFora as $a)
            <tr><td>{{ strtoupper($a['tipo']) }}</td><td>{{ $a['codigo'] }}</td><td>{{ $a['pedido_codigo'] }}</td><td>{{ $a['cliente'] }}</td><td><strong>{{ $a['dias_fora'] }} dia(s)</strong></td></tr>
        @empty
            <tr><td colspan="5">Nenhum ativo fora no momento.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
        <h3 style="margin:0;">Pedidos de Eventos ({{ $pedidos->total() }})</h3>
        <form method="GET" action="/eventos/painel" style="display:flex;gap:.4rem;">
            <select name="status" style="margin:0;width:160px;">
                <option value="">Todos os status</option>
                @foreach(['solicitado','orcado','aprovado','reservado','entregue','retornado','finalizado'] as $st)
                    <option value="{{ $st }}" @selected(($status ?? '') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button type="submit">Filtrar</button>
        </form>
    </div>
    <table>
        <thead><tr><th>Código</th><th>Cliente</th><th>Data</th><th>Litros</th><th>Status</th><th>Reservar Ativo</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($pedidos as $p)
            <tr>
                <td>{{ $p->codigo_publico }}</td>
                <td>{{ $p->cliente_nome }}</td>
                <td>{{ $p->data_evento->format('d/m/Y') }}</td>
                <td>{{ $p->litros_solicitados }} L</td>
                <td><span class="badge">{{ $p->status }}</span></td>
                <td>
                    <form method="POST" action="/eventos/pedidos/{{ $p->id }}/reservar" style="display:flex;gap:.25rem;align-items:center;">
                        @csrf
                        <input type="hidden" name="data_inicio" value="{{ $p->data_evento->toDateString() }}">
                        <input type="hidden" name="data_fim" value="{{ ($p->data_retirada_prevista ?? $p->data_evento)->toDateString() }}">
                        <select name="tipo_ativo" style="margin:0;width:95px;">
                            <option value="barril">Barril</option>
                            <option value="chopeira">Chopeira</option>
                        </select>
                        <input type="number" name="ativo_id" placeholder="ID" required style="margin:0;width:60px;">
                        <button type="submit" class="btn-secondary">Reservar</button>
                    </form>
                </td>
                <td>
                    <a href="/eventos/pedidos/{{ $p->id }}/pdf" target="_blank">PDF</a> ·
                    <a href="/proposta/{{ $p->token_aprovacao }}" target="_blank">Link</a> ·
                    @if($p->cliente_telefone)
                        <a href="https://api.whatsapp.com/send?phone={{ preg_replace('/\D/', '', $p->cliente_telefone) }}&text={{ rawurlencode('Proposta ' . $p->codigo_publico . ': ' . url('/proposta/' . $p->token_aprovacao)) }}" target="_blank">WhatsApp</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Nenhum pedido de evento cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:.75rem;">{{ $pedidos->links() }}</div>
</div>

<div class="grid">
    <div class="card">
        <h3>Barris ({{ $barris->count() }})</h3>
        @foreach($barris as $b)
            <div style="padding:.4rem 0;border-bottom:1px solid #e2e8f0;">
                <strong>#{{ $b->id }} {{ $b->codigo }}</strong> — {{ $b->capacidade_litros }}L ({{ $b->status }})
                · <a href="/eventos/qr/{{ $b->codigo }}" target="_blank">QR Mobile</a>
                @if($b->status === 'vazio' && $lotes->count() > 0)
                    <form method="POST" action="/eventos/barris/{{ $b->id }}/encher" style="display:flex;gap:.3rem;margin-top:.3rem;">
                        @csrf
                        <select name="lote_id" style="margin:0;">
                            @foreach($lotes as $lt)
                                <option value="{{ $lt->id }}">{{ $lt->codigo_lote }} ({{ $lt->volume_disponivel_litros }}L)</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary">Encher</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    <div class="card"><h3>Chopeiras ({{ $chopeiras->count() }})</h3><ul>@forelse($chopeiras as $c)<li>#{{ $c->id }} {{ $c->codigo }} — {{ $c->modelo }} ({{ $c->status }}) · <a href="/eventos/qr/{{ $c->codigo }}" target="_blank">QR Mobile</a></li>@empty<li>Nenhuma chopeira.</li>@endforelse</ul></div>
    <div class="card"><h3>Lotes Ativos ({{ $lotes->count() }})</h3><ul>@forelse($lotes as $l)<li>{{ $l->codigo_lote }} — {{ $l->estilo }} ({{ $l->volume_disponivel_litros }}L)</li>@empty<li>Nenhum lote.</li>@endforelse</ul></div>
</div>
@endsection
