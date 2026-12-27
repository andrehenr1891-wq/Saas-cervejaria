<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\PedidoEvento;
use Illuminate\Http\Request;

class ClienteCrmController extends Controller
{
    public function index(Request $request)
    {
        $clientes = Cliente::orderBy('razao_social')->get();
        $pedidos = PedidoEvento::whereNotNull('cliente_id')->get()->groupBy('cliente_id');

        $limiteInativo = now()->subDays(60);
        $somenteInativos = $request->boolean('inativos_60d');

        $linhas = $clientes->map(function ($c) use ($pedidos, $limiteInativo) {
            $lista = $pedidos->get($c->id, collect());
            $ultimaData = $lista->max('data_evento');
            $inativo60d = !$ultimaData || $ultimaData < $limiteInativo;
            $telefone = $lista->pluck('cliente_telefone')->filter()->last();

            return [
                'cliente' => $c,
                'eventos_count' => $lista->count(),
                'litros_total' => (float) $lista->sum('litros_solicitados'),
                'valor_total' => (float) $lista->sum('valor_total'),
                'ultima_compra' => $ultimaData,
                'inativo_60d' => $inativo60d,
                'telefone' => $telefone,
            ];
        });

        if ($somenteInativos) {
            $linhas = $linhas->filter(fn ($l) => $l['inativo_60d']);
        }

        return view('clientes.crm', [
            'linhas' => $linhas->values(),
            'somenteInativos' => $somenteInativos,
        ]);
    }
}
