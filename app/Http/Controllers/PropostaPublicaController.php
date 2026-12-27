<?php

namespace App\Http\Controllers;

use App\Models\PedidoEvento;
use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Illuminate\Http\Request;

class PropostaPublicaController extends Controller
{
    public function show(string $token)
    {
        $pedido = PedidoEvento::withoutGlobalScope(TenantScope::class)
            ->where('token_aprovacao', $token)
            ->firstOrFail();

        return view('eventos.proposta_publica', compact('pedido'));
    }

    public function aprovar(Request $request, string $token)
    {
        $pedido = PedidoEvento::withoutGlobalScope(TenantScope::class)
            ->where('token_aprovacao', $token)
            ->firstOrFail();

        app(TenantContext::class)->runAs((int) $pedido->empresa_id, function () use ($pedido) {
            if (in_array($pedido->status, ['solicitado', 'orcado'], true)) {
                $pedido->status = 'aprovado';
                $pedido->aprovado_em = now();
                $pedido->save();
            }
        });

        return back()->with('flash_sucesso', 'Proposta aprovada com sucesso!');
    }

    public function avaliar(Request $request, string $token)
    {
        $pedido = PedidoEvento::withoutGlobalScope(TenantScope::class)
            ->where('token_aprovacao', $token)
            ->firstOrFail();

        $dados = $request->validate([
            'avaliacao_nota' => ['required', 'integer', 'min:1', 'max:5'],
            'avaliacao_comentario' => ['nullable', 'string', 'max:1000'],
        ]);

        app(TenantContext::class)->runAs((int) $pedido->empresa_id, function () use ($pedido, $dados) {
            $pedido->avaliacao_nota = $dados['avaliacao_nota'];
            $pedido->avaliacao_comentario = $dados['avaliacao_comentario'] ?? null;
            $pedido->save();
        });

        return back()->with('flash_sucesso', 'Obrigado pela sua avaliação!');
    }
}
