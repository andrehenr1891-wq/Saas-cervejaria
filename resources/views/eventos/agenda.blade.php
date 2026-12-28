@extends('layouts.painel')
@section('title', 'Agenda Unificada & Compromissos')
@section('content')
@if($conflitosPorDia->count() > 0)
    <div class="card" style="border-left:4px solid #FFAE22;margin-bottom:1rem;">
        <strong style="color:#FFAE22;">Radar de Conflito / Sobrecarga:</strong>
        <span>Dias com múltiplos eventos ou pedidos simultâneos:
            @foreach($conflitosPorDia as $dia => $qtd)
                <strong>{{ \Carbon\Carbon::parse($dia)->format('d/m/Y') }}</strong> ({{ $qtd }} itens){{ !$loop->last ? ' · ' : '' }}
            @endforeach
        </span>
    </div>
@endif

<div class="grid" style="margin-bottom:1rem;">
    <div class="card">
        <h3>Novo Compromisso / Ação Programada</h3>
        <form method="POST" action="/eventos/agenda">
            @csrf
            <label>Título</label><input type="text" name="titulo" required placeholder="Ex.: Entrega Chope Casamento / Compra Lúpulo">
            <div class="grid">
                <div>
                    <label>Tipo</label>
                    <select name="tipo">
                        <option value="entrega">Entrega</option>
                        <option value="retirada">Retirada</option>
                        <option value="comercial">Comercial / Orçamento</option>
                        <option value="producao">Produção</option>
                        <option value="manutencao">Manutenção</option>
                        <option value="financeiro">Financeiro</option>
                        <option value="geral">Geral</option>
                    </select>
                </div>
                <div><label>Data e Hora</label><input type="datetime-local" name="data_hora_inicio" required></div>
                <div>
                    <label>Prioridade</label>
                    <select name="prioridade">
                        <option value="media">Média</option>
                        <option value="alta">Alta</option>
                        <option value="critica">Crítica</option>
                        <option value="baixa">Baixa</option>
                    </select>
                </div>
                <div><label>Responsável</label><input type="text" name="responsavel_nome" placeholder="Nome do membro"></div>
                <div><label>Alertar antes (horas)</label><input type="number" name="alerta_antecedencia_horas" value="24" min="1"></div>
            </div>
            <label>Observações</label><input type="text" name="observacoes" placeholder="Detalhes adicionais">
            <button type="submit">Agendar Compromisso</button>
        </form>
    </div>

    <div class="card">
        <h3>Filtrar Linha do Tempo Unificada</h3>
        <form method="GET" action="/eventos/agenda" style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <select name="periodo" style="width:160px;margin:0;">
                <option value="todos" @selected($periodo === 'todos')>Todos os períodos</option>
                <option value="hoje" @selected($periodo === 'hoje')>Hoje</option>
                <option value="semana" @selected($periodo === 'semana')>Próximos 7 dias</option>
                <option value="mes" @selected($periodo === 'mes')>Próximos 30 dias</option>
            </select>
            <select name="categoria" style="width:190px;margin:0;">
                <option value="todos" @selected($categoria === 'todos')>Todas as categorias</option>
                <option value="pedido_site" @selected($categoria === 'pedido_site')>Pedidos do Site</option>
                <option value="eventos" @selected($categoria === 'eventos')>Eventos &amp; Entregas</option>
                <option value="compromissos" @selected($categoria === 'compromissos')>Compromissos da Equipe</option>
                <option value="producao" @selected($categoria === 'producao')>Produção &amp; Lotes</option>
                <option value="manutencao" @selected($categoria === 'manutencao')>Manutenção</option>
                <option value="financeiro" @selected($categoria === 'financeiro')>Financeiro</option>
            </select>
            <button type="submit">Filtrar</button>
        </form>
        <p class="muted" style="margin-top:.75rem;font-size:.85rem;">Unifica automaticamente orçamentos recebidos do site, entregas/retiradas de eventos, compromissos da equipe, validade de lotes, manutenções e vencimentos financeiros.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <h3>Linha do Tempo Unificada ({{ $itens->count() }})</h3>
    <table>
        <thead><tr><th>Data / Hora</th><th>Categoria</th><th>Item</th><th>Detalhes</th><th>Ações</th></tr></thead>
        <tbody>
        @forelse($itens as $it)
            <tr>
                <td><strong>{{ \Carbon\Carbon::parse($it['data'])->format('d/m/Y') }}</strong> {{ $it['hora'] }}</td>
                <td><span class="badge">{{ $it['badge'] }}</span></td>
                <td>{{ $it['titulo'] }}</td>
                <td>{{ $it['detalhe'] }}</td>
                <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                    <a href="{{ $it['url'] }}" class="btn-secondary" style="text-decoration:none;padding:4px 8px;border-radius:6px;">Abrir</a>
                    @if(!empty($it['compromisso_id']))
                        <a href="/eventos/agenda/{{ $it['compromisso_id'] }}/ics" class="btn-secondary" style="text-decoration:none;padding:4px 8px;border-radius:6px;">.ICS</a>
                    @endif
                    @if(!empty($it['whatsapp']))
                        <a href="https://api.whatsapp.com/send?phone={{ preg_replace('/\D/', '', $it['whatsapp']) }}&text={{ rawurlencode('Lembrete Maltaris: ' . $it['titulo']) }}" target="_blank" class="btn-secondary" style="text-decoration:none;padding:4px 8px;border-radius:6px;">WhatsApp</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum item agendado para este filtro.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if($compromissos->count() > 0)
<div class="card">
    <h3>Gerenciar Compromissos da Equipe ({{ $compromissos->count() }})</h3>
    <table>
        <thead><tr><th>Título</th><th>Data/Hora</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        @foreach($compromissos as $c)
            <tr>
                <td>{{ $c->titulo }}</td>
                <td>{{ $c->data_hora_inicio->format('d/m/Y H:i') }}</td>
                <td><span class="badge">{{ $c->status }}</span></td>
                <td style="display:flex;gap:.35rem;flex-wrap:wrap;">
                    @if($c->status !== 'concluido')
                        <form method="POST" action="/eventos/agenda/{{ $c->id }}/concluir">
                            @csrf
                            <button type="submit">Concluir</button>
                        </form>
                    @endif
                    <a href="/eventos/agenda/{{ $c->id }}/ics" class="btn-secondary" style="text-decoration:none;padding:6px 10px;border-radius:6px;">Exportar .ICS</a>
                    <form method="POST" action="/eventos/agenda/{{ $c->id }}" onsubmit="return confirm('Excluir compromisso?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">Excluir</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
