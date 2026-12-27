<?php

namespace App\Services\Billing;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AsaasGateway implements BillingGatewayInterface
{
    public function provedor(): string
    {
        return 'asaas';
    }

    private function baseUrl(GatewayConfig $config): string
    {
        return $config->ambiente === 'producao'
            ? 'https://api.asaas.com/v3'
            : 'https://sandbox.asaas.com/api/v3';
    }

    public function criarAssinatura(Empresa $empresa, Plano $plano, GatewayConfig $config): array
    {
        $creds = $config->getCredenciais();
        $apiKey = $creds['api_key'] ?? '';
        if ($apiKey === '') {
            throw new \DomainException('Asaas sem api_key configurada no painel admin.');
        }

        $res = Http::withHeaders(['access_token' => $apiKey])
            ->post($this->baseUrl($config) . '/subscriptions', [
                'customer' => $creds['customer_id'] ?? $empresa->cpf_cnpj,
                'billingType' => 'UNDEFINED',
                'value' => (float) $plano->valor,
                'nextDueDate' => now()->addDays($plano->intervalo_dias ?: 30)->toDateString(),
                'cycle' => 'MONTHLY',
                'description' => "Assinatura {$plano->nome} - {$empresa->razao_social}",
                'externalReference' => 'emp_' . $empresa->id,
            ]);

        if ($res->failed()) {
            throw new \RuntimeException('Erro Asaas: ' . $res->body());
        }

        return [
            'assinatura_externa_id' => (string) $res->json('id'),
            'status' => 'pendente',
        ];
    }

    public function cancelarAssinatura(string $externaId, GatewayConfig $config): bool
    {
        $apiKey = $config->getCredenciais()['api_key'] ?? '';
        return Http::withHeaders(['access_token' => $apiKey])
            ->delete($this->baseUrl($config) . "/subscriptions/{$externaId}")
            ->successful();
    }

    public function parseWebhook(Request $request, GatewayConfig $config): array
    {
        $secret = (string) ($config->getCredenciais()['webhook_secret'] ?? '');
        if ($secret !== '') {
            $token = (string) ($request->header('asaas-access-token') ?? $request->header('X-Webhook-Secret') ?? '');
            if (!hash_equals($secret, $token)) {
                abort(401, 'Assinatura Asaas inválida.');
            }
        }

        $event = (string) ($request->input('event') ?? $request->input('evento', ''));
        $eventoNorm = match ($event) {
            'PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED', 'pagamento_confirmado' => 'pagamento_confirmado',
            'PAYMENT_OVERDUE', 'pagamento_atrasado' => 'pagamento_atrasado',
            default => $event,
        };

        return [
            'evento' => $eventoNorm,
            'assinatura_externa_id' => (string) ($request->input('payment.subscription') ?? $request->input('assinatura_externa_id', '')),
            'fatura_externa_id' => (string) ($request->input('payment.id') ?? $request->input('fatura_externa_id', '')),
            'valor' => (float) ($request->input('payment.value') ?? $request->input('valor', 0)),
        ];
    }
}
