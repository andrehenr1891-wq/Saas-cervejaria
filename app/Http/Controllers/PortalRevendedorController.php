<?php

namespace App\Http\Controllers;

use App\Models\ItemTabelaPrecoRevenda;
use App\Models\PedidoRevenda;
use App\Models\Revendedor;
use App\Models\Scopes\TenantScope;
use App\Models\TabelaPrecoRevenda;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortalRevendedorController extends Controller
{
    public function criarTabela(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'integer'],
            'itens.*.preco_unitario' => ['required', 'numeric', 'min:0.01'],
            'itens.*.quantidade_minima' => ['nullable', 'integer', 'min:1'],
        ]);

        $tabela = TabelaPrecoRevenda::create(['nome' => $dados['nome'], 'ativo' => true]);
        foreach ($dados['itens'] as $item) {
            ItemTabelaPrecoRevenda::create([
                'tabela_preco_id' => $tabela->id,
                'produto_id' => $item['produto_id'],
                'preco_unitario' => $item['preco_unitario'],
                'quantidade_minima' => $item['quantidade_minima'] ?? 1,
            ]);
        }

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Tabela '{$tabela->nome}' criada.");
        }

        return response()->json($tabela->load('itens'), 201);
    }

    public function criarRevendedor(Request $request)
    {
        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'cpf_cnpj' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'tabela_preco_id' => ['required', 'integer'],
        ]);

        $revendedor = Revendedor::create(array_merge($dados, [
            'token_portal' => Str::random(40),
            'ativo' => true,
        ]));

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Revendedor '{$revendedor->razao_social}' cadastrado.");
        }

        return response()->json($revendedor, 201);
    }

    public function atualizarStatusPedido(Request $request, int $pedidoId)
    {
        $dados = $request->validate(['status' => ['required', 'in:aprovado,faturado,entregue,cancelado']]);
        $pedido = PedidoRevenda::findOrFail($pedidoId);
        $pedido->status = $dados['status'];
        $pedido->save();

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', "Pedido {$pedido->codigo} atualizado para {$pedido->status}.");
        }

        return response()->json($pedido);
    }

    public function portal(string $token)
    {
        $revendedor = Revendedor::withoutGlobalScope(TenantScope::class)
            ->where('token_portal', $token)
            ->where('ativo', true)
            ->firstOrFail();

        $itens = app(TenantContext::class)->runAs((int) $revendedor->empresa_id, function () use ($revendedor) {
            return ItemTabelaPrecoRevenda::where('tabela_preco_id', $revendedor->tabela_preco_id)->get();
        });

        return view('revendedor.portal', compact('revendedor', 'itens'));
    }

    public function fazerPedido(Request $request, string $token): JsonResponse
    {
        $revendedor = Revendedor::withoutGlobalScope(TenantScope::class)
            ->where('token_portal', $token)
            ->where('ativo', true)
            ->firstOrFail();

        $dados = $request->validate([
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'integer'],
            'itens.*.quantidade' => ['required', 'integer', 'min:1'],
        ]);

        $pedido = app(TenantContext::class)->runAs((int) $revendedor->empresa_id, function () use ($revendedor, $dados) {
            $precos = ItemTabelaPrecoRevenda::where('tabela_preco_id', $revendedor->tabela_preco_id)
                ->get()
                ->keyBy('produto_id');

            $total = 0.0;
            $itensCalculados = [];
            foreach ($dados['itens'] as $item) {
                $precoItem = $precos->get($item['produto_id']);
                if (!$precoItem) {
                    abort(422, 'Produto não disponível na tabela de preço deste revendedor.');
                }
                $subtotal = (float) $precoItem->preco_unitario * (int) $item['quantidade'];
                $total += $subtotal;
                $itensCalculados[] = [
                    'produto_id' => $item['produto_id'],
                    'quantidade' => $item['quantidade'],
                    'preco_unitario' => (float) $precoItem->preco_unitario,
                    'subtotal' => $subtotal,
                ];
            }

            return PedidoRevenda::create([
                'revendedor_id' => $revendedor->id,
                'codigo' => 'REV-' . strtoupper(Str::random(6)),
                'status' => 'solicitado',
                'valor_total' => $total,
                'itens' => $itensCalculados,
            ]);
        });

        return response()->json($pedido, 201);
    }

    public function recomprar(string $token, int $pedidoId)
    {
        $revendedor = Revendedor::withoutGlobalScope(TenantScope::class)
            ->where('token_portal', $token)
            ->where('ativo', true)
            ->firstOrFail();

        $novo = app(TenantContext::class)->runAs((int) $revendedor->empresa_id, function () use ($revendedor, $pedidoId) {
            $orig = PedidoRevenda::where('revendedor_id', $revendedor->id)->findOrFail($pedidoId);
            return PedidoRevenda::create([
                'revendedor_id' => $revendedor->id,
                'codigo' => 'REV-' . strtoupper(Str::random(6)),
                'status' => 'solicitado',
                'valor_total' => $orig->valor_total,
                'itens' => $orig->itens,
            ]);
        });

        return request()->wantsJson()
            ? response()->json($novo, 201)
            : back()->with('flash_sucesso', "Pedido {$novo->codigo} repetido com sucesso!");
    }

    public function editarTabela(Request $request, int $id)
    {
        $tabela = TabelaPrecoRevenda::findOrFail($id);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'ativo' => ['nullable', 'boolean'],
        ]);
        $tabela->nome = $dados['nome'];
        if ($request->has('ativo')) {
            $tabela->ativo = (bool) $dados['ativo'];
        }
        $tabela->save();
        return back()->with('flash_sucesso', 'Tabela de preços atualizada.');
    }

    public function excluirTabela(int $id)
    {
        TabelaPrecoRevenda::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Tabela de preços excluída.');
    }

    public function editarRevendedor(Request $request, int $id)
    {
        $revendedor = Revendedor::findOrFail($id);
        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'tabela_preco_id' => ['required', 'integer'],
        ]);
        $revendedor->update($dados);
        return back()->with('flash_sucesso', 'Revendedor atualizado.');
    }

    public function excluirRevendedor(int $id)
    {
        Revendedor::findOrFail($id)->delete();
        return back()->with('flash_sucesso', 'Revendedor excluído.');
    }
}
