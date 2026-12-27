<?php

namespace App\Services;

use App\Models\Barril;
use App\Models\EtapaProducao;
use App\Models\FichaTecnicaCerveja;
use App\Models\Lote;
use App\Models\Movimentacao;
use App\Models\OrdemProducao;
use App\Models\PedidoEvento;
use App\Models\RastreioInsumoLote;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProducaoCervejeiraService
{
    private const TRANSICOES = [
        'planejada' => 'brassagem',
        'brassagem' => 'fermentacao',
        'fermentacao' => 'maturacao',
        'maturacao' => 'envase',
    ];

    public function criarOrdem(
        FichaTecnicaCerveja $ficha,
        float $volumePlanejadoLitros,
        array $insumosUtilizados = [],
        float $custoOperacional = 0.0
    ): OrdemProducao {
        return DB::transaction(function () use ($ficha, $volumePlanejadoLitros, $insumosUtilizados, $custoOperacional) {
            $op = OrdemProducao::create([
                'ficha_tecnica_id' => $ficha->id,
                'codigo_op' => 'OP-' . strtoupper(Str::random(6)),
                'estagio' => 'planejada',
                'volume_planejado_litros' => $volumePlanejadoLitros,
                'custo_operacional' => $custoOperacional,
            ]);

            $custoInsumos = 0.0;
            foreach ($insumosUtilizados as $insumo) {
                $custo = (float) ($insumo['custo_total'] ?? 0);
                $custoInsumos += $custo;

                RastreioInsumoLote::create([
                    'ordem_producao_id' => $op->id,
                    'nome_insumo' => $insumo['nome_insumo'],
                    'lote_fornecedor' => $insumo['lote_fornecedor'],
                    'quantidade_utilizada' => $insumo['quantidade_utilizada'],
                    'unidade' => $insumo['unidade'] ?? 'kg',
                    'custo_total' => $custo,
                ]);
            }

            $op->custo_insumos = $custoInsumos;
            $op->custo_total = $custoInsumos + $custoOperacional;
            $op->save();

            return $op;
        });
    }

    public function registrarEtapa(
        OrdemProducao $op,
        string $etapa,
        ?float $temperaturaC = null,
        ?float $densidade = null,
        float $perdaLitros = 0.0,
        ?string $observacao = null
    ): OrdemProducao {
        $esperada = self::TRANSICOES[$op->estagio] ?? null;
        if ($esperada !== $etapa) {
            throw new DomainException("Transição inválida de '{$op->estagio}' para '{$etapa}'.");
        }

        return DB::transaction(function () use ($op, $etapa, $temperaturaC, $densidade, $perdaLitros, $observacao) {
            EtapaProducao::create([
                'ordem_producao_id' => $op->id,
                'etapa' => $etapa,
                'temperatura_c' => $temperaturaC,
                'densidade' => $densidade,
                'perda_litros' => $perdaLitros,
                'usuario_id' => get_id_user(),
                'observacao' => $observacao,
            ]);

            $op->estagio = $etapa;
            $op->perdas_litros += $perdaLitros;
            if ($etapa === 'brassagem' && !$op->iniciada_em) {
                $op->iniciada_em = now();
            }
            $op->save();

            return $op;
        });
    }

    public function concluirEnvase(OrdemProducao $op, ?string $codigoLote = null, float $perdaEnvase = 0.0): Lote
    {
        if ($op->estagio !== 'envase') {
            throw new DomainException('A OP precisa estar no estágio de envase para ser concluída.');
        }

        return DB::transaction(function () use ($op, $codigoLote, $perdaEnvase) {
            $op->perdas_litros += $perdaEnvase;
            $volumeLiquido = max(0.0, $op->volume_planejado_litros - $op->perdas_litros);
            $ficha = $op->fichaTecnica;

            $lote = Lote::create([
                'produto_id' => $ficha->produto_id,
                'codigo_lote' => $codigoLote ?: ('LT-' . $op->codigo_op),
                'estilo' => $ficha->estilo,
                'volume_inicial_litros' => $volumeLiquido,
                'volume_disponivel_litros' => $volumeLiquido,
                'data_envase' => now()->toDateString(),
                'data_validade' => now()->addDays($ficha->validade_dias ?? 60)->toDateString(),
                'status' => 'ativo',
            ]);

            $op->lote_id = $lote->id;
            $op->volume_envasado_litros = $volumeLiquido;
            $op->custo_total = $op->custo_insumos + $op->custo_operacional;
            $op->custo_por_litro = $volumeLiquido > 0 ? round($op->custo_total / $volumeLiquido, 4) : 0;
            $op->estagio = 'concluida';
            $op->concluida_em = now();
            $op->save();

            RastreioInsumoLote::where('ordem_producao_id', $op->id)->update(['lote_id' => $lote->id]);

            return $lote;
        });
    }

    /**
     * Rastreia do insumo/lote de fornecedor até os clientes/eventos atendidos.
     */
    public function rastrearPorLoteFornecedor(string $loteFornecedor): array
    {
        $rastreios = RastreioInsumoLote::where('lote_fornecedor', $loteFornecedor)->get();
        $loteIds = $rastreios->pluck('lote_id')->filter()->unique()->values();

        $movs = Movimentacao::whereIn('lote_id', $loteIds)
            ->where('tipo_movimento', 'saida_entrega')
            ->get();

        $pedidos = PedidoEvento::whereIn('id', $movs->pluck('pedido_evento_id')->filter()->unique())->get();
        $barris = Barril::whereIn('id', $movs->pluck('ativo_id')->filter()->unique())->get();

        return [
            'lote_fornecedor' => $loteFornecedor,
            'insumos' => $rastreios->toArray(),
            'lotes_cerveja' => Lote::whereIn('id', $loteIds)->get()->toArray(),
            'barris' => $barris->pluck('codigo')->values()->all(),
            'clientes_eventos' => $pedidos->map(fn (PedidoEvento $p) => [
                'pedido_codigo' => $p->codigo_publico,
                'cliente' => $p->cliente_nome,
                'data_evento' => $p->data_evento->toDateString(),
            ])->values()->all(),
        ];
    }
}
