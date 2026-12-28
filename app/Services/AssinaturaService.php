<?php

namespace App\Services;

use App\Models\Assinatura;
use App\Models\Empresa;
use App\Models\Esp32Dispositivo;
use App\Models\Esp32SessaoConsumo;
use App\Models\FaturaAssinatura;
use App\Models\GatewayConfig;
use App\Models\Plano;
use App\Models\PlanoEmpresa;
use App\Models\SaasPedidoAdesao;
use App\Models\Scopes\TenantScope;
use App\Services\Billing\PaymentGatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssinaturaService
{
    public function __construct(private readonly PaymentGatewayManager $gateways)
    {
    }

    public function contratar(Empresa $empresa, Plano $plano, string $provedor): Assinatura
    {
        $config = GatewayConfig::where('provedor', $provedor)->where('ativo', true)->firstOrFail();
        $gateway = $this->gateways->driver($provedor);
        $externa = $gateway->criarAssinatura($empresa, $plano, $config);

        return DB::transaction(function () use ($empresa, $plano, $provedor, $externa) {
            return Assinatura::create([
                'empresa_id' => $empresa->id,
                'plano_id' => $plano->id,
                'provedor' => $provedor,
                'assinatura_externa_id' => $externa['assinatura_externa_id'],
                'status' => $externa['status'] ?? 'pendente',
                'valor_cobrado' => (float) $plano->valor,
                'proxima_cobranca' => now()->addDays($plano->intervalo_dias ?: 30)->toDateString(),
            ]);
        });
    }

    public function processarWebhook(string $provedor, Request $request): void
    {
        $config = GatewayConfig::where('provedor', $provedor)->where('ativo', true)->firstOrFail();
        $dados = $this->gateways->driver($provedor)->parseWebhook($request, $config);

        $assinatura = Assinatura::where('provedor', $provedor)
            ->where('assinatura_externa_id', $dados['assinatura_externa_id'])
            ->first();

        if (!$assinatura) {
            $pedidoAdesao = SaasPedidoAdesao::where('gateway_referencia', $dados['assinatura_externa_id'])->first();
            if ($pedidoAdesao) {
                if ($dados['evento'] === 'pagamento_confirmado' && $pedidoAdesao->status === 'aguardando_pagamento') {
                    $pedidoAdesao->status = 'pagamento_confirmado';
                    $pedidoAdesao->save();
                }
                return;
            }

            $sessaoTap = Esp32SessaoConsumo::withoutGlobalScope(TenantScope::class)
                ->where('gateway_cobranca_id', $dados['assinatura_externa_id'])
                ->firstOrFail();
            if ($dados['evento'] === 'pagamento_confirmado') {
                $sessaoTap->status = 'autorizada';
                $sessaoTap->save();
                Esp32Dispositivo::withoutGlobalScope(TenantScope::class)
                    ->where('id', $sessaoTap->dispositivo_id)
                    ->update([
                        'valvula_aberta' => true,
                        'limite_ml_autorizado' => $sessaoTap->ml_autorizados,
                    ]);
            }
            return;
        }

        DB::transaction(function () use ($assinatura, $dados) {
            if ($dados['evento'] === 'pagamento_confirmado') {
                $plano = Plano::find($assinatura->plano_id);
                if ($plano && $plano->ehGratuito()) {
                    throw new \DomainException('Planos gratuitos não permitem renovação.');
                }

                $meses = max(1, (int) ($assinatura->ciclo_meses ?: 1));
                $assinatura->status = 'ativa';
                if ($assinatura->renovacao_automatica || !$assinatura->proxima_cobranca) {
                    $assinatura->proxima_cobranca = now()->addMonths($meses)->toDateString();
                }
                $assinatura->save();

                FaturaAssinatura::updateOrCreate(
                    ['fatura_externa_id' => $dados['fatura_externa_id'] ?: ('fat_' . $assinatura->id . '_' . now()->format('Ym'))],
                    [
                        'assinatura_id' => $assinatura->id,
                        'empresa_id' => $assinatura->empresa_id,
                        'valor' => $dados['valor'] ?: $assinatura->valor_cobrado,
                        'status' => 'paga',
                        'paga_em' => now(),
                    ]
                );

                Empresa::where('id', $assinatura->empresa_id)->update(['status' => true, 'mensagem_bloqueio' => '']);
                if ($plano) {
                    PlanoEmpresa::updateOrCreate(
                        ['empresa_id' => $assinatura->empresa_id],
                        ['plano_id' => $plano->id, 'expiracao' => now()->addMonths($meses)->toDateString()]
                    );
                }
            } elseif ($dados['evento'] === 'pagamento_atrasado') {
                $assinatura->status = 'inadimplente';
                $assinatura->save();

                Empresa::where('id', $assinatura->empresa_id)->update([
                    'status' => 0,
                    'mensagem_bloqueio' => 'Assinatura pendente de pagamento.',
                ]);
            }
        });
    }
}
