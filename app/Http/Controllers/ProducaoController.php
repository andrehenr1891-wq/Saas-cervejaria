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
}
