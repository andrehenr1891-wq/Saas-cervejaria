@extends('layouts.painel')
@section('title', 'Rota de Entregas & Recolhimentos')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
        <strong>Painel Mobile do Entregador</strong>
        <p style="margin:4px 0 0;color:#475569;font-size:.9rem">Acompanhe entregas de barris/chopeiras e escaneie o QR Code na saída ou retorno.</p>
    </div>
    <a href="/eventos/painel" class="btn">Voltar para Eventos</a>
</div>

<div class="grid">
    @forelse($pedidos as $p)
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <strong>{{ $p->codigo_publico }} — {{ $p->cliente_nome }}</strong>
                <span class="badge">{{ ucfirst(str_replace('_', ' ', $p->status)) }}</span>
            </div>
            <p style="margin:4px 0"><strong>Data do Evento:</strong> {{ $p->data_evento?->format('d/m/Y') ?? '-' }}</p>
            <p style="margin:4px 0"><strong>Endereço:</strong> {{ $p->endereco_evento ?: 'A confirmar com cliente' }}</p>
            <p style="margin:4px 0"><strong>Volume:</strong> {{ number_format((float) $p->litros_solicitados, 0, ',', '.') }} L</p>
            @if($p->cliente_telefone)
                @php $whats = preg_replace('/\D+/', '', $p->cliente_telefone); @endphp
                <p style="margin:6px 0"><a href="https://wa.me/{{ $whats }}" target="_blank" rel="noopener" class="btn btn-secondary">WhatsApp: {{ $p->cliente_telefone }}</a></p>
            @endif
            <div style="margin-top:10px;border-top:1px solid #e2e8f0;padding-top:8px">
                <strong style="font-size:.85rem">Ativos Reservados ({{ $p->reservas->count() }}):</strong>
                @forelse($p->reservas as $res)
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px;font-size:.85rem">
                        <span>{{ ucfirst($res->tipo_ativo) }} #{{ $res->ativo_id }} ({{ $res->status }})</span>
                        <a href="/eventos/qr/{{ strtoupper($res->tipo_ativo) }}-{{ $res->ativo_id }}" class="btn" style="padding:.25rem .6rem;font-size:.78rem">Escanear QR</a>
                    </div>
                @empty
                    <p style="font-size:.84rem;color:#64748b;margin:4px 0 0">Nenhum barril/chopeira reservado ainda.</p>
                @endforelse
            </div>
        </div>
    @empty
        <div class="card"><p>Nenhuma entrega ou recolhimento pendente.</p></div>
    @endforelse
</div>
@endsection
