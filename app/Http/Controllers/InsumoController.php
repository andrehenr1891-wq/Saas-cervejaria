<?php

namespace App\Http\Controllers;

use App\Models\InsumoEstoque;
use App\Models\InsumoMovimentacao;
use App\Models\OrdemProducao;
use Illuminate\Http\Request;

class InsumoController extends Controller
{
    public function index()
    {
        $insumos = InsumoEstoque::orderBy('nome')->get();
        $alertasMinimo = $insumos->filter(fn ($i) => $i->abaixoDoMinimo());
        $movimentacoes = InsumoMovimentacao::orderByDesc('id')->limit(25)->get();
        $ordens = OrdemProducao::orderByDesc('id')->limit(20)->get();

        return view('producao.insumos', compact('insumos', 'alertasMinimo', 'movimentacoes', 'ordens'));
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'categoria' => ['required', 'in:malte,lupulo,levedura,adjunto,embalagem'],
            'unidade' => ['required', 'string', 'max:20'],
            'estoque_minimo' => ['required', 'numeric', 'min:0'],
            'custo_medio' => ['nullable', 'numeric', 'min:0'],
        ]);

        InsumoEstoque::create([
            'nome' => $dados['nome'],
            'categoria' => $dados['categoria'],
            'unidade' => $dados['unidade'],
            'saldo_atual' => 0,
            'estoque_minimo' => $dados['estoque_minimo'],
            'custo_medio' => $dados['custo_medio'] ?? 0,
        ]);

        return redirect()->route('producao.insumos.index')->with('flash_sucesso', 'Insumo cadastrado no estoque.');
    }

    public function movimentar(Request $request, int $insumoId)
    {
        $insumo = InsumoEstoque::findOrFail($insumoId);

        $dados = $request->validate([
            'tipo' => ['required', 'in:entrada,baixa_op,ajuste'],
            'quantidade' => ['required', 'numeric', 'min:0.001'],
            'custo_unitario' => ['nullable', 'numeric', 'min:0'],
            'lote_fornecedor' => ['nullable', 'string', 'max:80'],
            'ordem_producao_id' => ['nullable', 'integer'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ]);

        $qtd = (float) $dados['quantidade'];
        $custo = (float) ($dados['custo_unitario'] ?? $insumo->custo_medio);

        if ($dados['tipo'] === 'entrada') {
            $valorAtual = $insumo->saldo_atual * $insumo->custo_medio;
            $valorEntrada = $qtd * $custo;
            $novoSaldo = $insumo->saldo_atual + $qtd;
            if ($novoSaldo > 0 && $custo > 0) {
                $insumo->custo_medio = round(($valorAtual + $valorEntrada) / $novoSaldo, 2);
            }
            $insumo->saldo_atual = $novoSaldo;
        } elseif ($dados['tipo'] === 'baixa_op') {
            $insumo->saldo_atual = max(0, $insumo->saldo_atual - $qtd);
        } else {
            $insumo->saldo_atual = $qtd;
        }
        $insumo->save();

        InsumoMovimentacao::create([
            'insumo_id' => $insumo->id,
            'tipo' => $dados['tipo'],
            'quantidade' => $qtd,
            'custo_unitario' => $custo,
            'lote_fornecedor' => $dados['lote_fornecedor'] ?? null,
            'ordem_producao_id' => $dados['ordem_producao_id'] ?? null,
            'observacao' => $dados['observacao'] ?? null,
        ]);

        return redirect()->route('producao.insumos.index')->with('flash_sucesso', 'Movimentação de insumo registrada.');
    }

    public function update(Request $request, int $id)
    {
        $insumo = InsumoEstoque::findOrFail($id);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'categoria' => ['required', 'in:malte,lupulo,levedura,adjunto,embalagem'],
            'unidade' => ['required', 'string', 'max:20'],
            'estoque_minimo' => ['required', 'numeric', 'min:0'],
            'custo_medio' => ['nullable', 'numeric', 'min:0'],
        ]);
        $insumo->update([
            'nome' => $dados['nome'],
            'categoria' => $dados['categoria'],
            'unidade' => $dados['unidade'],
            'estoque_minimo' => $dados['estoque_minimo'],
            'custo_medio' => $dados['custo_medio'] ?? $insumo->custo_medio,
        ]);
        return redirect()->route('producao.insumos.index')->with('flash_sucesso', 'Insumo atualizado.');
    }

    public function destroy(int $id)
    {
        InsumoEstoque::findOrFail($id)->delete();
        return redirect()->route('producao.insumos.index')->with('flash_sucesso', 'Insumo excluído.');
    }
}
