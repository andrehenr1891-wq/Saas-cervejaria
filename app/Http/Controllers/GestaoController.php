<?php

namespace App\Http\Controllers;

use App\Services\IndicadoresService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GestaoController extends Controller
{
    public function indicadores(Request $request, IndicadoresService $service)
    {
        $periodo = (string) $request->query('periodo', '30d');
        $indicadores = $service->resumoTenant($periodo);
        if ($request->wantsJson()) {
            return response()->json($indicadores);
        }

        return view('gestao.indicadores', compact('indicadores', 'periodo'));
    }
}
