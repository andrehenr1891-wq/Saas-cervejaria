<?php

namespace App\Http\Controllers;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\PedidoEvento;
use App\Services\EventoChopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiMobileController extends Controller
{
    public function __construct(private readonly EventoChopeService $service)
    {
    }

    public function ativosFora(): JsonResponse
    {
        return response()->json(['ativos' => $this->service->ativosFora()]);
    }

    public function movimentarQr(Request $request, string $codigo): JsonResponse
    {
        $dados = $request->validate([
            'acao' => ['required', 'in:saida,retorno'],
            'pedido_evento_id' => ['required_if:acao,saida', 'nullable', 'integer'],
            'litros_devolvidos' => ['nullable', 'numeric', 'min:0'],
        ]);

        $barril = Barril::where('codigo', $codigo)->first();
        $chopeira = $barril ? null : Chopeira::where('codigo', $codigo)->firstOrFail();
        $tipo = $barril ? 'barril' : 'chopeira';
        $ativo = $barril ?? $chopeira;

        if ($dados['acao'] === 'saida') {
            $pedido = PedidoEvento::findOrFail((int) $dados['pedido_evento_id']);
            $this->service->registrarSaida($pedido, $tipo, $ativo->id);
            return response()->json(['ok' => true, 'status' => 'no_cliente']);
        }

        $this->service->registrarRetorno($tipo, $ativo->id, (float) ($dados['litros_devolvidos'] ?? 0));
        return response()->json(['ok' => true, 'status' => 'retornado']);
    }
}
