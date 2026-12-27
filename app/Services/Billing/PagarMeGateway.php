<?php

namespace App\Services\Billing;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PagarMeGateway implements BillingGatewayInterface
{
    public function provedor(): string
    {
        return 'pagarme';
    }

    public function criarAssinatura(Empresa $empresa, Plano $plano, GatewayConfig $config): array
    {
        $creds = $config->getCredenciais();
        $apiKey = $creds['api_key'] ?? $creds['secret_key'] ?? '';
        if ($apiKey === '') {
            throw new \DomainException('Pagar.me sem secret_key configurada no painel admin.');
        }

        $res = Http::withBasicAuth($apiKey, '')->post('https://api.pagar.me/core/v5/subscriptions', [
            'payment_method' => 'credit_card',
            'interval' => 'month',
            'interval_count' => 1,
            'billing_type' => 'prepaid',
            'customer' => [
                'name' => $empresa->razao_social,
                'email' => $empresa->email,
                'document' => preg_replace('/\D/', '', (string) $empresa->cpf_cnpj),
            ],
            'items' => [[
                'description' => $plano->nome,
                'quantity' => 1,
                'pricing_scheme' => ['price' => (int) round(((float) $plano->valor) * 100)],
            ]],
        ]);

        if ($res->failed()) {
            throw new \RuntimeException('Erro Pagar.me: ' . $res->body());
        }

        return [
            'assinatura_externa_id' => (string) $res->json('id'),
            'status' => 'pendente',
        ];
    }

    public function cancelarAssinatura(string $externaId, GatewayConfig $config): bool
    {
        $apiKey = $config->getCredenciais()['api_key'] ?? $config->getCredenciais()['secret_key'] ?? '';
        return Http::withBasicAuth($apiKey, '')
            ->delete("https://api.pagar.me/core/v5/subscriptions/{$externaId}")
            ->successful();
    }

    public function parseWebhook(Request $request, GatewayConfig $config): array
    {
        $secret = (string) ($config->getCredenciais()['webhook_secret'] ?? '');
        if ($secret !== '') {
            $sig = (string) $request->header('x-hub-signature', '');
            $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);
            if (!hash_equals($expected, strtolower($sig))) {
                abort(401, 'Assinatura Pagar.me inválida.');
            }
        }

        $type = (string) ($request->input('type') ?? $request->input('evento', ''));
        $eventoNorm = match ($type) {
            'charge.paid', 'pagamento_confirmado' => 'pagamento_confirmado',
            'charge.payment_failed', 'pagamento_atrasado' => 'pagamento_atrasado',
            default => $type,
        };

        return [
            'evento' => $eventoNorm,
            'assinatura_externa_id' => (string) ($request->input('data.subscription.id') ?? $request->input('assinatura_externa_id', '')),
            'fatura_externa_id' => (string) ($request->input('data.id') ?? $request->input('fatura_externa_id', '')),
            'valor' => (float) ($request->input('data.amount') ? $request->input('data.amount') / 100 : $request->input('valor', 0)),
        ];
    }
}
