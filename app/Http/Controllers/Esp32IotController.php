<?php

namespace App\Http\Controllers;

use App\Models\ContaReceber;
use App\Models\Esp32Dispositivo;
use App\Models\Esp32SessaoConsumo;
use App\Models\Lote;
use App\Models\TenantAlerta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Esp32IotController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        /** @var Esp32Dispositivo $disp */
        $disp = $request->attributes->get('esp32_dispositivo');
        $disp->ultimo_heartbeat_em = now();
        $disp->save();

        $sessao = Esp32SessaoConsumo::where('dispositivo_id', $disp->id)
            ->whereIn('status', ['autorizada', 'servindo'])
            ->orderByDesc('id')
            ->first();

        $autorizado = (bool) ($disp->valvula_aberta && $sessao);

        return response()->json([
            'autorizado' => $autorizado,
            'sessao_codigo' => $sessao?->codigo_sessao,
            'limite_ml' => (int) ($sessao?->ml_autorizados ?: $disp->limite_ml_autorizado),
            'pulsos_por_litro' => (float) $disp->pulsos_por_litro,
            'preco_por_100ml' => (float) $disp->preco_por_100ml,
        ]);
    }

    public function consumo(Request $request): JsonResponse
    {
        /** @var Esp32Dispositivo $disp */
        $disp = $request->attributes->get('esp32_dispositivo');

        $dados = $request->validate([
            'codigo_sessao' => ['required', 'string', 'max:60'],
            'pulsos' => ['required', 'integer', 'min:0'],
            'ml_consumidos' => ['nullable', 'integer', 'min:0'],
            'finalizar' => ['nullable', 'boolean'],
        ]);

        $sessao = Esp32SessaoConsumo::where('dispositivo_id', $disp->id)
            ->where('codigo_sessao', $dados['codigo_sessao'])
            ->firstOrFail();

        $ml = isset($dados['ml_consumidos'])
            ? (int) $dados['ml_consumidos']
            : (int) round(((int) $dados['pulsos'] / max(1.0, (float) $disp->pulsos_por_litro)) * 1000);

        $valor = round(($ml / 100) * (float) $disp->preco_por_100ml, 2);
        $finalizar = $request->boolean('finalizar');

        DB::transaction(function () use ($disp, $sessao, $dados, $ml, $valor, $finalizar) {
            $sessao->pulsos_registrados = (int) $dados['pulsos'];
            $sessao->ml_consumidos = $ml;
            $sessao->valor_cobrado = $valor;
            if (!$sessao->iniciada_em) {
                $sessao->iniciada_em = now();
            }
            $sessao->status = 'servindo';

            if ($finalizar) {
                $sessao->finalizada_em = now();
                $disp->valvula_aberta = false;
                $disp->limite_ml_autorizado = 0;
                $disp->save();

                $loteId = $sessao->lote_id ?: $disp->lote_id;
                if ($loteId && $ml > 0) {
                    $lote = Lote::find($loteId);
                    if ($lote) {
                        $lote->volume_disponivel_litros = max(0, round((float) $lote->volume_disponivel_litros - ($ml / 1000), 3));
                        $lote->save();
                    }
                }

                if ($sessao->metodo_pagamento === 'pix') {
                    $sessao->status = 'paga';
                    if ($valor > 0) {
                        ContaReceber::create([
                            'referencia' => "Chopeira IoT {$disp->codigo_hardware} ({$sessao->codigo_sessao})",
                            'valor_integral' => $valor,
                            'valor_recebido' => $valor,
                            'data_vencimento' => now()->toDateString(),
                            'data_recebimento' => now()->toDateString(),
                            'status' => 1,
                        ]);
                    }
                } else {
                    $sessao->status = 'finalizada';
                    if ($valor > 0) {
                        ContaReceber::create([
                            'referencia' => "Pós-pago Chopeira {$disp->codigo_hardware} ({$sessao->codigo_sessao})",
                            'valor_integral' => $valor,
                            'valor_recebido' => 0,
                            'data_vencimento' => now()->toDateString(),
                            'status' => 0,
                        ]);
                    }
                    if (Schema::hasTable('tenant_alertas')) {
                        TenantAlerta::create([
                            'categoria' => 'financeiro',
                            'titulo' => "Cobrança Cartão/Comanda Chopeira {$disp->nome}",
                            'mensagem' => "{$ml} ml servidos — R$ " . number_format($valor, 2, ',', '.'),
                            'nivel' => 'atencao',
                            'url_destino' => '/tap-iot',
                            'lido' => false,
                        ]);
                    }
                }
            }

            $sessao->save();
        });

        return response()->json([
            'ok' => true,
            'sessao_codigo' => $sessao->codigo_sessao,
            'ml_consumidos' => $sessao->ml_consumidos,
            'valor_cobrado' => $sessao->valor_cobrado,
            'status' => $sessao->status,
        ]);
    }
}
