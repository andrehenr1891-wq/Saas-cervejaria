<?php

namespace App\Http\Controllers;

use App\Models\FichaTecnicaCerveja;
use App\Models\OrdemProducao;
use App\Services\ProducaoCervejeiraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProducaoController extends Controller
{
    public function __construct(private readonly ProducaoCervejeiraService $service)
    {
    }

    public function criarFicha(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'estilo' => ['required', 'string', 'max:100'],
            'volume_padrao_litros' => ['required', 'numeric', 'min:1'],
            'og_alvo' => ['nullable', 'numeric'],
            'fg_alvo' => ['nullable', 'numeric'],
            'ibu' => ['nullable', 'integer'],
            'validade_dias' => ['nullable', 'integer', 'min:1'],
        ]);

        $ficha = FichaTecnicaCerveja::create($dados);
        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Ficha técnica '{$ficha->nome}' criada.");
        }
        return response()->json($ficha, 201);
    }

    public function criarOrdem(Request $request)
    {
        $dados = $request->validate([
            'ficha_tecnica_id' => ['required', 'integer'],
            'volume_planejado_litros' => ['required', 'numeric', 'min:1'],
            'custo_operacional' => ['nullable', 'numeric', 'min:0'],
            'insumos' => ['nullable', 'array'],
        ]);

        $ficha = FichaTecnicaCerveja::findOrFail((int) $dados['ficha_tecnica_id']);
        $op = $this->service->criarOrdem(
            $ficha,
            (float) $dados['volume_planejado_litros'],
            $dados['insumos'] ?? [],
            (float) ($dados['custo_operacional'] ?? 0)
        );

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Ordem de produção {$op->codigo_op} criada.");
        }

        return response()->json($op, 201);
    }

    public function registrarEtapa(Request $request, int $opId)
    {
        $dados = $request->validate([
            'etapa' => ['required', 'in:brassagem,fermentacao,maturacao,envase'],
            'temperatura_c' => ['nullable', 'numeric'],
            'densidade' => ['nullable', 'numeric'],
            'perda_litros' => ['nullable', 'numeric', 'min:0'],
            'observacao' => ['nullable', 'string'],
        ]);

        $op = OrdemProducao::findOrFail($opId);
        $atualizada = $this->service->registrarEtapa(
            $op,
            $dados['etapa'],
            $dados['temperatura_c'] ?? null,
            $dados['densidade'] ?? null,
            (float) ($dados['perda_litros'] ?? 0),
            $dados['observacao'] ?? null
        );
        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Etapa '{$dados['etapa']}' registrada na {$op->codigo_op}.");
        }
        return response()->json($atualizada);
    }

    public function concluirEnvase(Request $request, int $opId)
    {
        $dados = $request->validate([
            'codigo_lote' => ['nullable', 'string', 'max:60'],
            'perda_envase' => ['nullable', 'numeric', 'min:0'],
        ]);

        $op = OrdemProducao::findOrFail($opId);
        $lote = $this->service->concluirEnvase($op, $dados['codigo_lote'] ?? null, (float) ($dados['perda_envase'] ?? 0));

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Envase concluído! Lote {$lote->codigo_lote} gerado.");
        }

        return response()->json([
            'lote' => $lote,
            'ordem' => $op->fresh(),
        ]);
    }

    public function rastrear(string $loteFornecedor): JsonResponse
    {
        return response()->json($this->service->rastrearPorLoteFornecedor($loteFornecedor));
    }

    public function editarFicha(Request $request, int $id)
    {
        $ficha = FichaTecnicaCerveja::findOrFail($id);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'estilo' => ['required', 'string', 'max:100'],
            'volume_padrao_litros' => ['required', 'numeric', 'min:1'],
            'ibu' => ['nullable', 'integer'],
            'validade_dias' => ['nullable', 'integer', 'min:1'],
        ]);
        $ficha->update($dados);
        return back()->with('flash_sucesso', 'Ficha técnica atualizada.');
    }

    public function excluirFicha(int $id)
    {
        FichaTecnicaCerveja::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Ficha técnica excluída.');
    }

    public function editarOrdem(Request $request, int $id)
    {
        $op = OrdemProducao::findOrFail($id);
        $dados = $request->validate([
            'volume_planejado_litros' => ['required', 'numeric', 'min:1'],
            'estagio' => ['required', 'in:planejada,brassagem,fermentacao,maturacao,envase,concluida,cancelada'],
        ]);
        $op->update($dados);
        return back()->with('flash_sucesso', 'Ordem de produção atualizada.');
    }

    public function excluirOrdem(int $id)
    {
        OrdemProducao::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Ordem de produção excluída.');
    }

    public function precificacao(Request $request)
    {
        $impostoPct = max(0.0, min(50.0, (float) $request->query('imposto_pct', 12)));
        $margemPct = max(0.0, min(85.0, (float) $request->query('margem_pct', 45)));
        $margemB2bPct = max(0.0, min(80.0, (float) $request->query('margem_b2b_pct', 30)));

        $ordens = OrdemProducao::with('ficha')
            ->where('estagio', 'concluida')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $simulacoes = $ordens->map(function ($op) use ($impostoPct, $margemPct, $margemB2bPct) {
            $vol = (float) ($op->volume_envasado_litros > 0 ? $op->volume_envasado_litros : $op->volume_planejado_litros);
            $custoTotal = (float) ($op->custo_total > 0 ? $op->custo_total : ($op->custo_insumos + $op->custo_operacional));
            $custoLitro = $op->custo_por_litro > 0
                ? (float) $op->custo_por_litro
                : ($vol > 0 ? round($custoTotal / $vol, 4) : 0.0);

            $divisorVenda = max(0.1, 1 - (($impostoPct + $margemPct) / 100));
            $divisorB2b = max(0.1, 1 - (($impostoPct + $margemB2bPct) / 100));

            $precoLitro = round($custoLitro / $divisorVenda, 2);
            $precoB2bLitro = round($custoLitro / $divisorB2b, 2);

            return [
                'op' => $op,
                'custo_litro' => $custoLitro,
                'preco_litro' => $precoLitro,
                'preco_30l' => round($precoLitro * 30, 2),
                'preco_50l' => round($precoLitro * 50, 2),
                'preco_b2b_litro' => $precoB2bLitro,
                'preco_b2b_50l' => round($precoB2bLitro * 50, 2),
            ];
        });

        return view('producao.precificacao', compact('simulacoes', 'impostoPct', 'margemPct', 'margemB2bPct'));
    }
}
