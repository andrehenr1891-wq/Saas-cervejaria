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
                    <a href="/proposta/{{ $p->token_aprovacao }}" target="_blank">Link</a>
                    @if($p->cliente_telefone)
                        · <a href="https://api.whatsapp.com/send?phone={{ preg_replace('/\D/', '', $p->cliente_telefone) }}&text={{ rawurlencode('Proposta ' . $p->codigo_publico . ': ' . url('/proposta/' . $p->token_aprovacao)) }}" target="_blank">WhatsApp</a>
                    @endif
                    <details style="margin-top:.3rem;">
                        <summary style="cursor:pointer;font-size:.82rem;">Editar / Excluir</summary>
                        <form method="POST" action="/eventos/pedidos/{{ $p->id }}" style="display:flex;gap:.25rem;flex-wrap:wrap;margin-top:.3rem;">
                            @csrf @method('PUT')
                            <input type="text" name="cliente_nome" value="{{ $p->cliente_nome }}" required style="width:120px;margin:0;padding:.25rem;">
                            <input type="date" name="data_evento" value="{{ $p->data_evento->toDateString() }}" required style="width:130px;margin:0;padding:.25rem;">
                            <input type="number" step="1" name="litros_solicitados" value="{{ $p->litros_solicitados }}" required style="width:65px;margin:0;padding:.25rem;">
                            <input type="number" step="0.01" name="valor_total" value="{{ $p->valor_total }}" required style="width:80px;margin:0;padding:.25rem;">
                            <select name="status" style="width:105px;margin:0;padding:.25rem;">
                                @foreach(['orcamento','aprovado','em_evento','finalizado','cancelado'] as $stOpt)
                                    <option value="{{ $stOpt }}" @selected($p->status === $stOpt)>{{ ucfirst($stOpt) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn-secondary">Salvar</button>
                        </form>
                        <form method="POST" action="/eventos/pedidos/{{ $p->id }}" onsubmit="return confirm('Excluir pedido {{ $p->codigo_publico }}?');" style="margin-top:.25rem;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </details>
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
                <form method="POST" action="/eventos/barris/{{ $b->id }}" style="display:flex;gap:.25rem;flex-wrap:wrap;margin-top:.25rem;">
                    @csrf @method('PUT')
                    <input type="text" name="codigo" value="{{ $b->codigo }}" required style="width:70px;margin:0;padding:.2rem;">
                    <input type="number" step="1" name="capacidade_litros" value="{{ $b->capacidade_litros }}" required style="width:60px;margin:0;padding:.2rem;">
                    <select name="status" style="width:105px;margin:0;padding:.2rem;">
                        @foreach(['vazio','cheio','reservado','em_evento','lavagem','manutencao'] as $stB)
                            <option value="{{ $stB }}" @selected($b->status === $stB)>{{ ucfirst($stB) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-secondary">Salvar</button>
                </form>
                <form method="POST" action="/eventos/barris/{{ $b->id }}" onsubmit="return confirm('Excluir barril {{ $b->codigo }}?');" style="display:inline;">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger" style="margin-top:.2rem;">Excluir</button>
                </form>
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
    <div class="card">
        <h3>Chopeiras ({{ $chopeiras->count() }})</h3>
        @forelse($chopeiras as $c)
            <div style="padding:.4rem 0;border-bottom:1px solid #e2e8f0;">
                <strong>#{{ $c->id }} {{ $c->codigo }}</strong> — {{ $c->modelo }} ({{ $c->status }}) · <a href="/eventos/qr/{{ $c->codigo }}" target="_blank">QR Mobile</a>
                <form method="POST" action="/eventos/chopeiras/{{ $c->id }}" style="display:flex;gap:.25rem;flex-wrap:wrap;margin-top:.25rem;">
                    @csrf @method('PUT')
                    <input type="text" name="codigo" value="{{ $c->codigo }}" required style="width:70px;margin:0;padding:.2rem;">
                    <input type="text" name="modelo" value="{{ $c->modelo }}" required style="width:100px;margin:0;padding:.2rem;">
                    <input type="number" name="torneiras" value="{{ $c->torneiras }}" required style="width:50px;margin:0;padding:.2rem;">
                    <select name="status" style="width:105px;margin:0;padding:.2rem;">
                        @foreach(['disponivel','reservada','em_evento','manutencao'] as $stC)
                            <option value="{{ $stC }}" @selected($c->status === $stC)>{{ ucfirst($stC) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-secondary">Salvar</button>
                </form>
                <form method="POST" action="/eventos/chopeiras/{{ $c->id }}" onsubmit="return confirm('Excluir chopeira {{ $c->codigo }}?');" style="display:inline;">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger" style="margin-top:.2rem;">Excluir</button>
                </form>
            </div>
        @empty
            <p>Nenhuma chopeira.</p>
        @endforelse
    </div>
    <div class="card">
        <h3>Lotes Ativos ({{ $lotes->count() }})</h3>
        @forelse($lotes as $l)
            <div style="padding:.4rem 0;border-bottom:1px solid #e2e8f0;">
                <strong>{{ $l->codigo_lote }}</strong> — {{ $l->estilo }} ({{ $l->volume_disponivel_litros }}L)
                <form method="POST" action="/eventos/lotes/{{ $l->id }}" style="display:flex;gap:.25rem;flex-wrap:wrap;margin-top:.25rem;">
                    @csrf @method('PUT')
                    <input type="text" name="codigo_lote" value="{{ $l->codigo_lote }}" required style="width:80px;margin:0;padding:.2rem;">
                    <input type="text" name="estilo" value="{{ $l->estilo }}" required style="width:90px;margin:0;padding:.2rem;">
                    <input type="number" step="1" name="volume_disponivel_litros" value="{{ $l->volume_disponivel_litros }}" required style="width:65px;margin:0;padding:.2rem;">
                    <input type="date" name="data_validade" value="{{ $l->data_validade->toDateString() }}" required style="width:125px;margin:0;padding:.2rem;">
                    <select name="status" style="width:90px;margin:0;padding:.2rem;">
                        @foreach(['ativo','esgotado','vencido'] as $stL)
                            <option value="{{ $stL }}" @selected($l->status === $stL)>{{ ucfirst($stL) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-secondary">Salvar</button>
                </form>
                <form method="POST" action="/eventos/lotes/{{ $l->id }}" onsubmit="return confirm('Excluir lote {{ $l->codigo_lote }}?');" style="display:inline;">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger" style="margin-top:.2rem;">Excluir</button>
                </form>
            </div>
        @empty
            <p>Nenhum lote.</p>
        @endforelse
    </div>
</div>

<div class="card">
    <h3>Acessórios de Eventos ({{ $acessorios->count() }})</h3>
    <form method="POST" action="/eventos/acessorios" style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.75rem;">
        @csrf
        <input type="text" name="codigo" placeholder="Código (CO2-01)" required style="width:130px;margin:0;">
        <input type="text" name="nome" placeholder="Nome (Cilindro 6kg)" required style="width:180px;margin:0;">
        <select name="tipo" style="width:150px;margin:0;">
            <option value="cilindro_co2">Cilindro CO2</option>
            <option value="manometro">Manômetro</option>
            <option value="pingadeira">Pingadeira</option>
            <option value="outro">Outro</option>
        </select>
        <button type="submit">Cadastrar Acessório</button>
    </form>
    <table>
        <thead><tr><th>Código</th><th>Nome</th><th>Tipo</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($acessorios as $ac)
            <tr>
                <td>{{ $ac->codigo }}</td>
                <td>{{ $ac->nome }}</td>
                <td>{{ $ac->tipo }}</td>
                <td><span class="badge">{{ $ac->status }}</span></td>
                <td style="display:flex;gap:.3rem;flex-wrap:wrap;">
                    <form method="POST" action="/eventos/acessorios/{{ $ac->id }}" style="display:flex;gap:.25rem;">
                        @csrf @method('PUT')
                        <input type="text" name="codigo" value="{{ $ac->codigo }}" required style="width:80px;margin:0;padding:.2rem;">
                        <input type="text" name="nome" value="{{ $ac->nome }}" required style="width:120px;margin:0;padding:.2rem;">
                        <select name="tipo" style="width:110px;margin:0;padding:.2rem;">
                            @foreach(['cilindro_co2','manometro','pingadeira','outro'] as $tpA)
                                <option value="{{ $tpA }}" @selected($ac->tipo === $tpA)>{{ $tpA }}</option>
                            @endforeach
                        </select>
                        <select name="status" style="width:105px;margin:0;padding:.2rem;">
                            @foreach(['disponivel','em_evento','manutencao'] as $stA)
                                <option value="{{ $stA }}" @selected($ac->status === $stA)>{{ $stA }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary">Salvar</button>
                    </form>
                    <form method="POST" action="/eventos/acessorios/{{ $ac->id }}" onsubmit="return confirm('Excluir acessório?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum acessório cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
