<?php

namespace App\Services;

use App\Models\AgendaCompromisso;
use App\Models\ContaPagar;
use App\Models\ContaReceber;
use App\Models\InsumoEstoque;
use App\Models\Lote;
use App\Models\ManutencaoChopeira;
use App\Models\PedidoEvento;
use App\Models\TenantAlerta;
use Illuminate\Support\Facades\Schema;

class AlertaAgendaService
{
    public function registrarSeNovo(string $categoria, string $titulo, string $mensagem, string $nivel = 'atencao', ?string $url = null): void
    {
        if (!Schema::hasTable('tenant_alertas')) {
            return;
        }

        $jaExiste = TenantAlerta::where('lido', false)
            ->where('categoria', $categoria)
            ->where('titulo', $titulo)
            ->whereDate('created_at', now()->toDateString())
            ->exists();

        if (!$jaExiste) {
            TenantAlerta::create([
                'categoria' => $categoria,
                'titulo' => $titulo,
                'mensagem' => $mensagem,
                'nivel' => $nivel,
                'url_destino' => $url,
                'lido' => false,
            ]);
        }
    }

    public function sincronizarAlertasTenant(): void
    {
        if (!Schema::hasTable('tenant_alertas')) {
            return;
        }

        if (Schema::hasTable('agenda_compromissos')) {
            $compromissos = AgendaCompromisso::where('status', 'pendente')->get();
            foreach ($compromissos as $c) {
                $antecedencia = max(1, (int) $c->alerta_antecedencia_horas);
                if ($c->data_hora_inicio && $c->data_hora_inicio->lte(now()->addHours($antecedencia))) {
                    $atrasado = $c->data_hora_inicio->isPast();
                    $this->registrarSeNovo(
                        'agenda',
                        ($atrasado ? 'Compromisso atrasado: ' : 'Compromisso próximo: ') . $c->titulo,
                        'Agendado para ' . $c->data_hora_inicio->format('d/m/Y H:i'),
                        $atrasado ? 'urgente' : 'atencao',
                        '/eventos/agenda'
                    );
                }
            }
        }

        $hoje = now()->toDateString();
        $pedidosHoje = PedidoEvento::whereDate('data_evento', $hoje)->whereIn('status', ['aprovado', 'reservado'])->get();
        foreach ($pedidosHoje as $p) {
            $this->registrarSeNovo(
                'logistica',
                "Entrega hoje: {$p->codigo_publico} ({$p->cliente_nome})",
                "Litros: {$p->litros_solicitados}L",
                'urgente',
                '/eventos/entregas'
            );
        }

        $em7Dias = now()->addDays(7)->toDateString();
        foreach (Lote::where('status', 'ativo')->where('data_validade', '<=', $em7Dias)->get() as $l) {
            $this->registrarSeNovo(
                'estoque',
                "Lote {$l->codigo_lote} próximo do vencimento",
                "Estilo {$l->estilo} vence em " . ($l->data_validade?->format('d/m/Y') ?? '-'),
                'atencao',
                '/eventos/painel'
            );
        }

        foreach (InsumoEstoque::get()->filter->abaixoDoMinimo() as $ins) {
            $this->registrarSeNovo(
                'estoque',
                "Estoque baixo: {$ins->nome}",
                "Saldo {$ins->saldo_atual} {$ins->unidade} (mínimo {$ins->estoque_minimo})",
                'atencao',
                '/producao/insumos'
            );
        }

        foreach (ManutencaoChopeira::whereNotNull('proxima_manutencao')->where('proxima_manutencao', '<=', $em7Dias)->get() as $m) {
            $this->registrarSeNovo(
                'manutencao',
                "Manutenção preventiva chopeira #{$m->chopeira_id}",
                "Programada para " . ($m->proxima_manutencao?->format('d/m/Y') ?? '-'),
                'atencao',
                '/eventos/painel'
            );
        }

        $contasVenc = ContaReceber::where('status', 0)->where('data_vencimento', '<=', $hoje)->count()
            + ContaPagar::where('status', 0)->where('data_vencimento', '<=', $hoje)->count();
        if ($contasVenc > 0) {
            $this->registrarSeNovo(
                'financeiro',
                "{$contasVenc} conta(s) vencida(s) ou vencendo hoje",
                'Verifique contas a pagar e receber no financeiro.',
                'urgente',
                '/financeiro/painel'
            );
        }
    }
}
