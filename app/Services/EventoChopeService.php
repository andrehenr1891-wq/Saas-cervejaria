<?php

namespace App\Services;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\Lote;
use App\Models\Movimentacao;
use App\Models\PedidoEvento;
use App\Models\Reserva;
use DomainException;
use Illuminate\Support\Facades\DB;

class EventoChopeService
{
    public function encherBarril(Barril $barril, Lote $lote): Barril
    {
        if ($barril->status !== 'vazio') {
            throw new DomainException('Apenas barris vazios podem ser cheios.');
        }

        if ($lote->status !== 'ativo' || $lote->isVencido()) {
            throw new DomainException('Lote vencido ou indisponível não pode ser envasado.');
        }

        if ($lote->volume_disponivel_litros < $barril->capacidade_litros) {
            throw new DomainException('Volume disponível no lote é insuficiente.');
        }

        return DB::transaction(function () use ($barril, $lote) {
            $lote->volume_disponivel_litros -= $barril->capacidade_litros;
            if ($lote->volume_disponivel_litros <= 0) {
                $lote->status = 'esgotado';
            }
            $lote->save();

            $barril->status = 'cheio';
            $barril->lote_atual_id = $lote->id;
            $barril->save();

            Movimentacao::create([
                'tipo_ativo' => 'barril',
                'ativo_id' => $barril->id,
                'lote_id' => $lote->id,
                'tipo_movimento' => 'enchimento',
                'litros_enviados' => $barril->capacidade_litros,
                'usuario_id' => get_id_user(),
            ]);

            return $barril;
        });
    }

    public function reservarAtivo(
        PedidoEvento $pedido,
        string $tipoAtivo,
        int $ativoId,
        string $dataInicio,
        string $dataFim
    ): Reserva {
        $conflito = Reserva::where('tipo_ativo', $tipoAtivo)
            ->where('ativo_id', $ativoId)
            ->whereIn('status', ['ativa', 'entregue'])
            ->where(function ($q) use ($dataInicio, $dataFim) {
                $q->where('data_inicio', '<=', $dataFim)
                    ->where('data_fim', '>=', $dataInicio);
            })
            ->exists();

        if ($conflito) {
            throw new DomainException('Ativo já possui reserva para o período informado.');
        }

        return DB::transaction(function () use ($pedido, $tipoAtivo, $ativoId, $dataInicio, $dataFim) {
            $loteId = null;

            if ($tipoAtivo === 'barril') {
                $barril = Barril::findOrFail($ativoId);
                if ($barril->status !== 'cheio') {
                    throw new DomainException('Barril precisa estar cheio para ser reservado.');
                }
                if (!$barril->loteAtual || $barril->loteAtual->isVencido()) {
                    throw new DomainException('Lote vencido não pode ser reservado.');
                }
                $loteId = $barril->lote_atual_id;
                $barril->status = 'reservado';
                $barril->pedido_atual_id = $pedido->id;
                $barril->save();
            } else {
                $chopeira = Chopeira::findOrFail($ativoId);
                if ($chopeira->status !== 'disponivel') {
                    throw new DomainException('Chopeira indisponível para reserva.');
                }
                $chopeira->status = 'reservada';
                $chopeira->pedido_atual_id = $pedido->id;
                $chopeira->save();
            }

            $reserva = Reserva::create([
                'pedido_evento_id' => $pedido->id,
                'tipo_ativo' => $tipoAtivo,
                'ativo_id' => $ativoId,
                'lote_id' => $loteId,
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
                'status' => 'ativa',
            ]);

            Movimentacao::create([
                'tipo_ativo' => $tipoAtivo,
                'ativo_id' => $ativoId,
                'pedido_evento_id' => $pedido->id,
                'lote_id' => $loteId,
                'tipo_movimento' => 'reserva',
                'usuario_id' => get_id_user(),
            ]);

            $pedido->status = 'reservado';
            $pedido->save();

            return $reserva;
        });
    }

    public function registrarSaida(PedidoEvento $pedido, string $tipoAtivo, int $ativoId): void
    {
        DB::transaction(function () use ($pedido, $tipoAtivo, $ativoId) {
            $litros = 0.0;
            $loteId = null;

            if ($tipoAtivo === 'barril') {
                $barril = Barril::findOrFail($ativoId);
                if (!in_array($barril->status, ['cheio', 'reservado'], true)) {
                    throw new DomainException('Barril não está apto para saída.');
                }
                if (!$barril->loteAtual || $barril->loteAtual->isVencido()) {
                    throw new DomainException('Lote vencido não pode sair para entrega.');
                }
                $litros = (float) $barril->capacidade_litros;
                $loteId = $barril->lote_atual_id;
                $barril->status = 'no_cliente';
                $barril->pedido_atual_id = $pedido->id;
                $barril->enviado_em = now();
                $barril->save();
            } else {
                $chopeira = Chopeira::findOrFail($ativoId);
                if (!in_array($chopeira->status, ['disponivel', 'reservada'], true)) {
                    throw new DomainException('Chopeira não está apta para saída.');
                }
                $chopeira->status = 'no_cliente';
                $chopeira->pedido_atual_id = $pedido->id;
                $chopeira->enviado_em = now();
                $chopeira->save();
            }

            Reserva::where('pedido_evento_id', $pedido->id)
                ->where('tipo_ativo', $tipoAtivo)
                ->where('ativo_id', $ativoId)
                ->where('status', 'ativa')
                ->update(['status' => 'entregue']);

            Movimentacao::create([
                'tipo_ativo' => $tipoAtivo,
                'ativo_id' => $ativoId,
                'pedido_evento_id' => $pedido->id,
                'lote_id' => $loteId,
                'tipo_movimento' => 'saida_entrega',
                'litros_enviados' => $litros,
                'usuario_id' => get_id_user(),
            ]);

            $pedido->status = 'entregue';
            $pedido->save();
        });
    }

    public function registrarRetorno(string $tipoAtivo, int $ativoId, float $litrosDevolvidos = 0, ?string $observacao = null): void
    {
        DB::transaction(function () use ($tipoAtivo, $ativoId, $litrosDevolvidos, $observacao) {
            if ($tipoAtivo === 'barril') {
                $barril = Barril::findOrFail($ativoId);
                if ($barril->status !== 'no_cliente') {
                    throw new DomainException('Barril não está em cliente.');
                }
                $pedidoId = $barril->pedido_atual_id;
                $loteId = $barril->lote_atual_id;
                $barril->status = 'a_higienizar';
                $barril->pedido_atual_id = null;
                $barril->lote_atual_id = null;
                $barril->enviado_em = null;
                $barril->save();
            } else {
                $chopeira = Chopeira::findOrFail($ativoId);
                if ($chopeira->status !== 'no_cliente') {
                    throw new DomainException('Chopeira não está em cliente.');
                }
                $pedidoId = $chopeira->pedido_atual_id;
                $loteId = null;
                $chopeira->status = 'disponivel';
                $chopeira->pedido_atual_id = null;
                $chopeira->enviado_em = null;
                $chopeira->save();
            }

            if ($pedidoId) {
                Reserva::where('pedido_evento_id', $pedidoId)
                    ->where('tipo_ativo', $tipoAtivo)
                    ->where('ativo_id', $ativoId)
                    ->where('status', 'entregue')
                    ->update(['status' => 'retornada']);
            }

            Movimentacao::create([
                'tipo_ativo' => $tipoAtivo,
                'ativo_id' => $ativoId,
                'pedido_evento_id' => $pedidoId,
                'lote_id' => $loteId,
                'tipo_movimento' => 'retorno',
                'litros_devolvidos' => $litrosDevolvidos,
                'usuario_id' => get_id_user(),
                'observacao' => $observacao,
            ]);

            if ($pedidoId) {
                $pendentes = Reserva::where('pedido_evento_id', $pedidoId)
                    ->whereIn('status', ['ativa', 'entregue'])
                    ->exists();
                if (!$pendentes) {
                    PedidoEvento::where('id', $pedidoId)->update(['status' => 'retornado']);
                }
            }
        });
    }

    public function higienizarBarril(Barril $barril): Barril
    {
        if ($barril->status !== 'a_higienizar') {
            throw new DomainException('Apenas barris aguardando higienização podem voltar a vazio.');
        }

        $barril->status = 'vazio';
        $barril->save();

        Movimentacao::create([
            'tipo_ativo' => 'barril',
            'ativo_id' => $barril->id,
            'tipo_movimento' => 'higienizacao',
            'usuario_id' => get_id_user(),
        ]);

        return $barril;
    }

    public function ativosFora(): array
    {
        $barris = Barril::with('pedidoAtual')->where('status', 'no_cliente')->get()->map(fn (Barril $b) => [
            'tipo' => 'barril',
            'id' => $b->id,
            'codigo' => $b->codigo,
            'pedido_codigo' => $b->pedidoAtual?->codigo_publico,
            'cliente' => $b->pedidoAtual?->cliente_nome,
            'enviado_em' => $b->enviado_em?->toDateTimeString(),
            'dias_fora' => $b->enviado_em ? (int) $b->enviado_em->diffInDays(now()) : 0,
        ]);

        $chopeiras = Chopeira::with('pedidoAtual')->where('status', 'no_cliente')->get()->map(fn (Chopeira $c) => [
            'tipo' => 'chopeira',
            'id' => $c->id,
            'codigo' => $c->codigo,
            'pedido_codigo' => $c->pedidoAtual?->codigo_publico,
            'cliente' => $c->pedidoAtual?->cliente_nome,
            'enviado_em' => $c->enviado_em?->toDateTimeString(),
            'dias_fora' => $c->enviado_em ? (int) $c->enviado_em->diffInDays(now()) : 0,
        ]);

        return $barris->concat($chopeiras)->values()->all();
    }

    public function resultadoEvento(PedidoEvento $pedido): array
    {
        $enviados = (float) Movimentacao::where('pedido_evento_id', $pedido->id)
            ->where('tipo_movimento', 'saida_entrega')
            ->sum('litros_enviados');

        $devolvidos = (float) Movimentacao::where('pedido_evento_id', $pedido->id)
            ->where('tipo_movimento', 'retorno')
            ->sum('litros_devolvidos');

        $consumidos = max(0.0, $enviados - $devolvidos);

        return [
            'litros_enviados' => $enviados,
            'litros_devolvidos' => $devolvidos,
            'litros_consumidos' => $consumidos,
            'valor_total' => (float) $pedido->valor_total,
            'custo_estimado' => (float) $pedido->custo_estimado,
            'resultado_financeiro' => (float) $pedido->valor_total - (float) $pedido->custo_estimado,
        ];
    }
}
