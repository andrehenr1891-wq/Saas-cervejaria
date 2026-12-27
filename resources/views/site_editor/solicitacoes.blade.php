@extends('layouts.painel')
@section('title', 'Leads & Orçamentos do Site')
@section('content')
<div class="card">
    <form method="GET" action="/site/solicitacoes" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end">
        <div>
            <label>Tipo</label>
            <select name="tipo">
                <option value="">Todos</option>
                <option value="orcamento" @selected(request('tipo') === 'orcamento')>Orçamento</option>
                <option value="contato" @selected(request('tipo') === 'contato')>Contato</option>
            </select>
        </div>
        <div>
            <label>Status</label>
            <select name="status">
                <option value="">Todos</option>
                <option value="novo" @selected(request('status') === 'novo')>Novo</option>
                <option value="em_atendimento" @selected(request('status') === 'em_atendimento')>Em atendimento</option>
                <option value="convertido" @selected(request('status') === 'convertido')>Convertido</option>
                <option value="arquivado" @selected(request('status') === 'arquivado')>Arquivado</option>
            </select>
        </div>
        <div><button type="submit">Filtrar</button></div>
    </form>
</div>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Tipo</th>
                <th>Cliente</th>
                <th>Contato</th>
                <th>Evento / Público</th>
                <th>Mensagem</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            @forelse($solicitacoes as $s)
                <tr>
                    <td>{{ $s->created_at?->format('d/m/Y H:i') }}</td>
                    <td><span class="badge">{{ ucfirst($s->tipo) }}</span></td>
                    <td><strong>{{ $s->nome }}</strong></td>
                    <td>
                        {{ $s->email }}<br>
                        @if($s->telefone)
                            @php $digits = preg_replace('/\D+/', '', $s->telefone); @endphp
                            <a href="https://wa.me/{{ $digits }}" target="_blank" rel="noopener">{{ $s->telefone }}</a>
                        @endif
                    </td>
                    <td>
                        {{ $s->data_evento ? \Carbon\Carbon::parse($s->data_evento)->format('d/m/Y') : '-' }}
                        @if($s->publico_estimado)
                            <br><span class="muted">{{ $s->publico_estimado }} pessoas (~{{ ceil($s->publico_estimado * 1.5) }}L)</span>
                        @endif
                    </td>
                    <td style="max-width:260px">{{ $s->mensagem }}</td>
                    <td>
                        <form method="POST" action="/site/solicitacoes/{{ $s->id }}/status">
                            @csrf
                            <select name="status" onchange="this.form.submit()" style="margin:0;padding:.35rem">
                                <option value="novo" @selected(($s->status ?? 'novo') === 'novo')>Novo</option>
                                <option value="em_atendimento" @selected($s->status === 'em_atendimento')>Em atendimento</option>
                                <option value="convertido" @selected($s->status === 'convertido')>Convertido</option>
                                <option value="arquivado" @selected($s->status === 'arquivado')>Arquivado</option>
                            </select>
                        </form>
                    </td>
                    <td>
                        @if($s->pedido_evento_id)
                            <a href="/eventos/painel" class="btn btn-secondary">Ver Pedido #{{ $s->pedido_evento_id }}</a>
                        @else
                            <form method="POST" action="/site/solicitacoes/{{ $s->id }}/converter" style="display:flex;gap:4px;align-items:center">
                                @csrf
                                <input type="number" step="0.01" name="valor_total" placeholder="Valor R$" style="width:95px;margin:0;padding:.35rem">
                                <button type="submit">Converter em Evento</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Nenhuma solicitação recebida pelo site ainda.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px">{{ $solicitacoes->links() }}</div>
</div>
@endsection
