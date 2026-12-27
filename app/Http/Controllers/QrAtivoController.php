<?php

namespace App\Http\Controllers;

use App\Models\Barril;
use App\Models\Chopeira;
use App\Models\PedidoEvento;
use App\Services\EventoChopeService;
use Illuminate\Http\Request;

class QrAtivoController extends Controller
{
    public function __construct(private readonly EventoChopeService $service)
    {
    }

    public function show(string $codigo)
    {
        $barril = Barril::where('codigo', $codigo)->first();
        $chopeira = $barril ? null : Chopeira::where('codigo', $codigo)->firstOrFail();
        $pedidos = PedidoEvento::whereIn('status', ['aprovado', 'reservado', 'entregue'])->orderBy('data_evento')->get();

        return view('eventos.qr_mobile', [
            'tipo' => $barril ? 'barril' : 'chopeira',
            'ativo' => $barril ?? $chopeira,
            'pedidos' => $pedidos,
        ]);
    }

    public function registrar(Request $request, string $codigo)
    {
        $dados = $request->validate([
            'acao' => ['required', 'in:saida,retorno'],
            'pedido_evento_id' => ['required_if:acao,saida', 'nullable', 'integer'],
            'litros_devolvidos' => ['nullable', 'numeric', 'min:0'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);

        $barril = Barril::where('codigo', $codigo)->first();
        $chopeira = $barril ? null : Chopeira::where('codigo', $codigo)->firstOrFail();
        $tipo = $barril ? 'barril' : 'chopeira';
        $ativo = $barril ?? $chopeira;

        if ($dados['acao'] === 'saida') {
            $pedido = PedidoEvento::findOrFail((int) $dados['pedido_evento_id']);
            $this->service->registrarSaida($pedido, $tipo, $ativo->id);
            return back()->with('flash_sucesso', 'Saída registrada pelo QR Code!');
        }

        $this->service->registrarRetorno($tipo, $ativo->id, (float) ($dados['litros_devolvidos'] ?? 0), $dados['observacao'] ?? null);
        return back()->with('flash_sucesso', 'Retorno registrado pelo QR Code!');
    }
}
