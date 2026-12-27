<?php

namespace App\Http\Controllers;

use App\Services\IndicadoresService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GestaoController extends Controller
{
    public function indicadores(Request $request, IndicadoresService $service)
    {
        $indicadores = $service->resumoTenant();
        if ($request->wantsJson()) {
            return response()->json($indicadores);
        }

        return view('gestao.indicadores', compact('indicadores'));
    }
}
