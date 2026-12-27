@extends('layouts.painel')
@section('title', 'Solicitações & Compras de Planos')
@section('content')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.75rem;">
        <h3 style="margin:0;">Fila de Solicitações e Contratações ({{ $pedidos->total() }})</h3>
        <form method="GET" action="/admin/solicitacoes" style="display:flex;gap:.4rem;">
            <select name="status" style="margin:0;width:190px;">
                <option value="">Todos os status</option>
                @foreach(['aguardando_aprovacao' => 'Aguardando Aprovação', 'aguardando_pagamento' => 'Aguardando Pagamento', 'pagamento_confirmado' => 'Pagamento Confirmado', 'ativo' => 'Ativo', 'recusado' => 'Recusado'] as $st => $label)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit">Filtrar</button>
        </form>
    </div>
    <table>
        <thead><tr><th>Cervejaria</th><th>Contato</th><th>Plano</th><th>Valor Final</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($pedidos as $pd)
            <tr>
                <td><strong>{{ $pd->razao_social }}</strong><br><small>{{ $pd->cpf_cnpj }} · {{ $pd->cidade_uf }}</small></td>
                <td>{{ $pd->email }}<br><small>{{ $pd->whatsapp }}</small></td>
                <td>{{ $pd->plano?->nome ?? '-' }}</td>
                <td>R$ {{ number_format($pd->valor_final, 2, ',', '.') }}</td>
                <td><span class="badge">{{ $pd->status }}</span></td>
                <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                    @if($pd->status === 'aguardando_aprovacao')
                        <form method="POST" action="/admin/solicitacoes/{{ $pd->id }}/aprovar">
                            @csrf
                            <button type="submit">Aprovar &amp; Enviar Credenciais</button>
                        </form>
                    @elseif($pd->status === 'aguardando_pagamento')
                        <form method="POST" action="/admin/solicitacoes/{{ $pd->id }}/confirmar-pagamento">
                            @csrf
                            <button type="submit" class="btn-secondary">Confirmar Pagamento</button>
                        </form>
                    @endif
                    @if(!in_array($pd->status, ['ativo', 'recusado'], true))
                        <form method="POST" action="/admin/solicitacoes/{{ $pd->id }}/recusar">
                            @csrf
                            <button type="submit" class="btn-danger">Recusar</button>
                        </form>
                    @endif
                    <form method="POST" action="/admin/solicitacoes/{{ $pd->id }}" onsubmit="return confirm('Excluir solicitação?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Nenhuma solicitação encontrada.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:.75rem;">{{ $pedidos->links() }}</div>
</div>

<div class="card">
    <h3>Bloqueios Anti-Abuso — Plano Gratuito ({{ $bloqueios->count() }})</h3>
    <table>
        <thead><tr><th>ID</th><th>Tentativas Bloqueadas</th><th>Exceção</th><th>Registrado em</th><th>Ação</th></tr></thead>
        <tbody>
        @forelse($bloqueios as $bl)
            <tr>
                <td>#{{ $bl->id }}</td>
                <td><strong>{{ $bl->tentativas_bloqueadas }}</strong></td>
                <td>{{ $bl->excecao_liberada ? 'Liberada' : 'Bloqueado' }}</td>
                <td>{{ $bl->created_at?->format('d/m/Y H:i') }}</td>
                <td>
                    @if(!$bl->excecao_liberada)
                        <form method="POST" action="/admin/solicitacoes/bloqueios/{{ $bl->id }}/liberar">
                            @csrf
                            <button type="submit" class="btn-secondary">Liberar Exceção</button>
                        </form>
                    @else
                        Exceção ativa
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum registro anti-abuso até o momento.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
