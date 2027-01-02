<?php

namespace App\Http\Controllers;

use App\Models\AgendaCompromisso;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\Lote;
use App\Models\ManutencaoChopeira;
use App\Models\PedidoEvento;
use App\Models\SiteSolicitacao;
use App\Services\AlertaAgendaService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class AgendaUnificadaController extends Controller
{
    public function index(Request $request, AlertaAgendaService $alertaService)
    {
        $alertaService->sincronizarAlertasTenant();

        $periodo = (string) $request->query('periodo', 'todos');
        $categoria = (string) $request->query('categoria', 'todos');

        $itens = collect();

        // 1. Pedidos recebidos pelo Site Público
        foreach (SiteSolicitacao::orderByDesc('id')->limit(50)->get() as $sol) {
            $data = $sol->data_evento ?? $sol->created_at;
            if ($data) {
                $itens->push([
                    'data' => \Carbon\Carbon::parse($data)->toDateString(),
                    'hora' => '09:00',
                    'categoria' => 'pedido_site',
                    'badge' => 'Pedido do Site',
                    'titulo' => "Orçamento Site: {$sol->nome} ({$sol->status})",
                    'detalhe' => ($sol->publico_estimado ? $sol->publico_estimado . ' pessoas · ' : '') . $sol->email,
                    'url' => '/site/solicitacoes',
                    'whatsapp' => $sol->telefone,
                ]);
            }
        }

        // 2. Pedidos de Eventos (Entrega + Retirada)
        foreach (PedidoEvento::whereNotIn('status', ['cancelado'])->orderBy('data_evento')->limit(80)->get() as $ev) {
            if ($ev->data_evento) {
                $itens->push([
                    'data' => $ev->data_evento->toDateString(),
                    'hora' => '10:00',
                    'categoria' => 'eventos',
                    'badge' => 'Entrega Evento',
                    'titulo' => "{$ev->codigo_publico} — {$ev->cliente_nome} ({$ev->litros_solicitados}L)",
                    'detalhe' => "Status: {$ev->status}",
                    'url' => '/eventos/painel',
                    'whatsapp' => $ev->cliente_telefone,
                ]);
            }
            if ($ev->data_retirada_prevista) {
                $itens->push([
                    'data' => $ev->data_retirada_prevista->toDateString(),
                    'hora' => '14:00',
                    'categoria' => 'eventos',
                    'badge' => 'Retirada Barril',
                    'titulo' => "Retirada {$ev->codigo_publico} — {$ev->cliente_nome}",
                    'detalhe' => "Recolher barris/chopeira",
                    'url' => '/eventos/entregas',
                    'whatsapp' => $ev->cliente_telefone,
                ]);
            }
        }

        // 3. Compromissos da Equipe
        $compromissos = Schema::hasTable('agenda_compromissos')
            ? AgendaCompromisso::orderBy('data_hora_inicio')->get()
            : collect();

        foreach ($compromissos as $c) {
            $itens->push([
                'data' => $c->data_hora_inicio->toDateString(),
                'hora' => $c->data_hora_inicio->format('H:i'),
                'categoria' => 'compromissos',
                'badge' => 'Compromisso (' . ucfirst($c->tipo) . ')',
                'titulo' => $c->titulo . " [{$c->status}]",
                'detalhe' => ($c->responsavel_nome ? "Resp.: {$c->responsavel_nome} · " : '') . ($c->observacoes ?: "Prioridade: {$c->prioridade}"),
                'url' => '/eventos/agenda',
                'compromisso_id' => $c->id,
                'whatsapp' => null,
            ]);
        }

        // 4. Lotes (Validade)
        foreach (Lote::where('status', 'ativo')->orderBy('data_validade')->limit(40)->get() as $lt) {
            if ($lt->data_validade) {
                $itens->push([
                    'data' => $lt->data_validade->toDateString(),
                    'hora' => '08:00',
                    'categoria' => 'producao',
                    'badge' => 'Validade Lote',
                    'titulo' => "Vencimento Lote {$lt->codigo_lote} ({$lt->estilo})",
                    'detalhe' => "Saldo: {$lt->volume_disponivel_litros}L",
                    'url' => '/producao/painel',
                    'whatsapp' => null,
                ]);
            }
        }

        // 5. Manutenções de Chopeiras
        foreach (ManutencaoChopeira::whereNotNull('proxima_manutencao')->limit(40)->get() as $man) {
            $itens->push([
                'data' => $man->proxima_manutencao->toDateString(),
                'hora' => '09:00',
                'categoria' => 'manutencao',
                'badge' => 'Manutenção',
                'titulo' => "Manutenção preventiva Chopeira #{$man->chopeira_id}",
                'detalhe' => $man->descricao,
                'url' => '/eventos/painel',
                'whatsapp' => null,
            ]);
        }

        // 6. Financeiro (Contas a Receber / Pagar)
        foreach (ContaReceber::where('status', 0)->limit(40)->get() as $cr) {
            if ($cr->data_vencimento) {
                $itens->push([
                    'data' => $cr->data_vencimento->toDateString(),
                    'hora' => '17:00',
                    'categoria' => 'financeiro',
                    'badge' => 'A Receber',
                    'titulo' => "Receber: {$cr->referencia} (R$ " . number_format((float) $cr->valor_integral, 2, ',', '.') . ")",
                    'detalhe' => 'Vencimento financeiro',
                    'url' => '/financeiro/painel',
                    'whatsapp' => null,
                ]);
            }
        }
        foreach (ContaPagar::where('status', 0)->limit(40)->get() as $cp) {
            if ($cp->data_vencimento) {
                $itens->push([
                    'data' => $cp->data_vencimento->toDateString(),
                    'hora' => '17:00',
                    'categoria' => 'financeiro',
                    'badge' => 'A Pagar',
                    'titulo' => "Pagar: {$cp->referencia} (R$ " . number_format((float) $cp->valor_integral, 2, ',', '.') . ")",
                    'detalhe' => 'Vencimento financeiro',
                    'url' => '/financeiro/painel',
                    'whatsapp' => null,
                ]);
            }
        }

        $hoje = now()->toDateString();
        $fimSemana = now()->addDays(7)->toDateString();
        $fimMes = now()->addDays(30)->toDateString();

        $filtrados = $itens->filter(function ($item) use ($periodo, $categoria, $hoje, $fimSemana, $fimMes) {
            if ($categoria !== 'todos' && $item['categoria'] !== $categoria) {
                return false;
            }
            if ($periodo === 'hoje') {
                return $item['data'] === $hoje;
            }
            if ($periodo === 'semana') {
                return $item['data'] >= $hoje && $item['data'] <= $fimSemana;
            }
            if ($periodo === 'mes') {
                return $item['data'] >= $hoje && $item['data'] <= $fimMes;
            }
            return true;
        })->sortBy(fn ($i) => $i['data'] . ' ' . $i['hora'])->values();

        $conflitosPorDia = $filtrados
            ->whereIn('categoria', ['eventos', 'pedido_site'])
            ->groupBy('data')
            ->map->count()
            ->filter(fn ($qtd) => $qtd >= 2);

        return view('eventos.agenda', [
            'itens' => $filtrados,
            'compromissos' => $compromissos,
            'conflitosPorDia' => $conflitosPorDia,
            'periodo' => $periodo,
            'categoria' => $categoria,
        ]);
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('agenda_compromissos')) {
            return back()->withErrors(['agenda' => 'Tabela agenda_compromissos pendente de migração. Acesse /admin como Super Admin e clique em "Atualizar Banco (Migrações)".']);
        }

        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'tipo' => ['required', 'in:entrega,retirada,producao,manutencao,financeiro,comercial,geral'],
            'data_hora_inicio' => ['required', 'date'],
            'prioridade' => ['required', 'in:baixa,media,alta,critica'],
            'responsavel_nome' => ['nullable', 'string', 'max:120'],
            'alerta_antecedencia_horas' => ['nullable', 'integer', 'min:1', 'max:720'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ]);

        AgendaCompromisso::create(array_merge($dados, [
            'status' => 'pendente',
            'alerta_antecedencia_horas' => $dados['alerta_antecedencia_horas'] ?? 24,
        ]));

        return back()->with('flash_sucesso', 'Compromisso adicionado à Agenda Unificada.');
    }

    public function update(Request $request, int $id)
    {
        $comp = AgendaCompromisso::findOrFail($id);
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'tipo' => ['required', 'in:entrega,retirada,producao,manutencao,financeiro,comercial,geral'],
            'data_hora_inicio' => ['required', 'date'],
            'prioridade' => ['required', 'in:baixa,media,alta,critica'],
            'status' => ['required', 'in:pendente,concluido,cancelado'],
            'responsavel_nome' => ['nullable', 'string', 'max:120'],
        ]);

        $comp->update($dados);
        return back()->with('flash_sucesso', 'Compromisso atualizado.');
    }

    public function concluir(int $id)
    {
        $comp = AgendaCompromisso::findOrFail($id);
        $comp->status = 'concluido';
        $comp->save();
        return back()->with('flash_sucesso', 'Compromisso marcado como concluído.');
    }

    public function destroy(int $id)
    {
        AgendaCompromisso::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Compromisso excluído.');
    }

    public function exportarIcs(int $id): Response
    {
        $comp = AgendaCompromisso::findOrFail($id);
        $inicio = $comp->data_hora_inicio->utc()->format('Ymd\THis\Z');
        $fim = ($comp->data_hora_fim ?: $comp->data_hora_inicio->copy()->addHour())->utc()->format('Ymd\THis\Z');
        $titulo = str_replace(["\r", "\n"], ' ', $comp->titulo);
        $desc = str_replace(["\r", "\n"], ' ', (string) $comp->observacoes);

        $ics = "BEGIN:VCALENDAR\r\n"
            . "VERSION:2.0\r\n"
            . "PRODID:-//BREWOPS//Agenda Unificada//PT-BR\r\n"
            . "BEGIN:VEVENT\r\n"
            . "UID:brewops-{$comp->id}@brewops\r\n"
            . "DTSTAMP:" . now()->utc()->format('Ymd\THis\Z') . "\r\n"
            . "DTSTART:{$inicio}\r\n"
            . "DTEND:{$fim}\r\n"
            . "SUMMARY:{$titulo}\r\n"
            . "DESCRIPTION:{$desc}\r\n"
            . "END:VEVENT\r\n"
            . "END:VCALENDAR\r\n";

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"compromisso-{$comp->id}.ics\"",
        ]);
    }
}
