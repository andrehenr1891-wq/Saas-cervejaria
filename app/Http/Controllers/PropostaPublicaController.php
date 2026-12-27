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
}
