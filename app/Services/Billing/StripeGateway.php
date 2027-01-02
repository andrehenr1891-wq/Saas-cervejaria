<?php

namespace App\Services\Billing;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StripeGateway implements BillingGatewayInterface
{
    public function provedor(): string
    {
        return 'stripe';
    }

    public function criarAssinatura(Empresa $empresa, Plano $plano, GatewayConfig $config): array
    {
        $creds = $config->getCredenciais();
        $secretKey = $creds['api_key'] ?? $creds['secret_key'] ?? '';
        if ($secretKey === '') {
            throw new \DomainException('Stripe sem secret_key configurada no painel admin.');
        }

        $res = Http::asForm()->withToken($secretKey)->post('https://api.stripe.com/v1/subscriptions', [
            'customer' => $creds['customer_id'] ?? ('cus_emp_' . $empresa->id),
            'items[0][price_data][currency]' => 'brl',
            'items[0][price_data][unit_amount]' => (int) round(((float) $plano->valor) * 100),
            'items[0][price_data][recurring][interval]' => 'month',
            'items[0][price_data][product_data][name]' => $plano->nome,
            'metadata[empresa_id]' => $empresa->id,
        ]);

        if ($res->failed()) {
            throw new \RuntimeException('Erro Stripe: ' . $res->body());
        }

        return [
            'assinatura_externa_id' => (string) $res->json('id'),
            'status' => 'pendente',
        ];
    }

    public function cancelarAssinatura(string $externaId, GatewayConfig $config): bool
    {
        $secretKey = $config->getCredenciais()['api_key'] ?? $config->getCredenciais()['secret_key'] ?? '';
        return Http::withToken($secretKey)
            ->delete("https://api.stripe.com/v1/subscriptions/{$externaId}")
            ->successful();
    }

    public function parseWebhook(Request $request, GatewayConfig $config): array
    {
        $secret = (string) ($config->getCredenciais()['webhook_secret'] ?? '');
        if ($secret !== '') {
            $header = (string) $request->header('Stripe-Signature', '');
            if (!preg_match('/t=(\d+),.*v1=([a-f0-9]+)/i', $header, $m)) {
                abort(401, 'Cabeçalho Stripe-Signature inválido.');
            }
            $expected = hash_hmac('sha256', $m[1] . '.' . $request->getContent(), $secret);
            if (!hash_equals($expected, strtolower($m[2]))) {
                abort(401, 'Assinatura Stripe inválida.');
            }
        }

        $type = (string) ($request->input('type') ?? $request->input('evento', ''));
        $eventoNorm = match ($type) {
            'invoice.paid', 'invoice.payment_succeeded', 'pagamento_confirmado' => 'pagamento_confirmado',
            'invoice.payment_failed', 'pagamento_atrasado' => 'pagamento_atrasado',
            default => $type,
        };

        return [
            'evento' => $eventoNorm,
            'assinatura_externa_id' => (string) ($request->input('data.object.subscription') ?? $request->input('assinatura_externa_id', '')),
            'fatura_externa_id' => (string) ($request->input('data.object.id') ?? $request->input('fatura_externa_id', '')),
            'valor' => (float) ($request->input('data.object.amount_paid') ? $request->input('data.object.amount_paid') / 100 : $request->input('valor', 0)),
        ];
    }
}
