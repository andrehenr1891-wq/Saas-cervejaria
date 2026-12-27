@extends('layouts.painel')
@section('title', 'Agenda Unificada — Eventos, Lotes & Manutenção')
@section('content')
<div class="card">
    <h3>Próximos Compromissos Operacionais</h3>
    <table>
        <thead><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Status / Ação</th></tr></thead>
        <tbody>
            @forelse($itens as $item)
                <tr>
                    <td><strong>{{ \Carbon\Carbon::parse($item['data'])->format('d/m/Y') }}</strong></td>
                    <td><span class="badge">{{ $item['tipo'] }}</span></td>
                    <td>{{ $item['descricao'] }}</td>
                    <td>{{ $item['detalhe'] }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhum evento, vencimento de lote ou manutenção agendada.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
