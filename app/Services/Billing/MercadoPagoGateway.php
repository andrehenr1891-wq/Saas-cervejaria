<?php

namespace App\Services\Billing;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MercadoPagoGateway implements BillingGatewayInterface
{
    public function provedor(): string
    {
        return 'mercadopago';
    }

    public function criarAssinatura(Empresa $empresa, Plano $plano, GatewayConfig $config): array
    {
        $creds = $config->getCredenciais();
        $token = $creds['api_key'] ?? $creds['access_token'] ?? '';
        if ($token === '') {
            throw new \DomainException('Mercado Pago sem access_token configurado no painel admin.');
        }

        $res = Http::withToken($token)->post('https://api.mercadopago.com/preapproval', [
            'reason' => "Assinatura {$plano->nome}",
            'external_reference' => 'emp_' . $empresa->id,
            'payer_email' => $empresa->email,
            'auto_recurring' => [
                'frequency' => 1,
                'frequency_type' => 'months',
                'transaction_amount' => (float) $plano->valor,
                'currency_id' => 'BRL',
            ],
            'status' => 'pending',
        ]);

        if ($res->failed()) {
            throw new \RuntimeException('Erro Mercado Pago: ' . $res->body());
        }

        return [
            'assinatura_externa_id' => (string) $res->json('id'),
            'status' => 'pendente',
        ];
    }

    public function cancelarAssinatura(string $externaId, GatewayConfig $config): bool
    {
        $token = $config->getCredenciais()['api_key'] ?? $config->getCredenciais()['access_token'] ?? '';
        return Http::withToken($token)
            ->put("https://api.mercadopago.com/preapproval/{$externaId}", ['status' => 'cancelled'])
            ->successful();
    }

    public function parseWebhook(Request $request, GatewayConfig $config): array
    {
        $secret = (string) ($config->getCredenciais()['webhook_secret'] ?? '');
        if ($secret !== '') {
            $sig = (string) $request->header('x-signature', '');
            if ($sig !== '' && preg_match('/ts=([^,]+),v1=([a-f0-9]+)/i', $sig, $m)) {
                $manifest = 'id:' . ($request->input('data.id') ?? '') . ';request-id:' . $request->header('x-request-id', '') . ';ts:' . $m[1] . ';';
                $expected = hash_hmac('sha256', $manifest, $secret);
                if (!hash_equals($expected, strtolower($m[2]))) {
                    abort(401, 'Assinatura Mercado Pago inválida.');
                }
            } elseif (!hash_equals($secret, (string) $request->header('X-Webhook-Secret', ''))) {
                abort(401, 'Assinatura Mercado Pago inválida.');
            }
        }

        return [
            'evento' => (string) ($request->input('evento') ?? $request->input('action', '')),
            'assinatura_externa_id' => (string) ($request->input('assinatura_externa_id') ?? $request->input('data.id', '')),
            'fatura_externa_id' => (string) $request->input('fatura_externa_id', ''),
            'valor' => (float) $request->input('valor', 0),
        ];
    }
}
