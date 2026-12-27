<?php

namespace App\Services\Billing;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GenericBillingGateway implements BillingGatewayInterface
{
    public function __construct(private readonly string $nomeProvedor)
    {
    }

    public function provedor(): string
    {
        return $this->nomeProvedor;
    }

    public function criarAssinatura(Empresa $empresa, Plano $plano, GatewayConfig $config): array
    {
        $creds = $config->getCredenciais();
        if (empty($creds['api_key']) && empty($creds['access_token']) && empty($creds['secret_key'])) {
            throw new \DomainException("Gateway {$this->nomeProvedor} sem credenciais configuradas no painel admin.");
        }

        return [
            'assinatura_externa_id' => $this->nomeProvedor . '_sub_' . Str::random(16),
            'status' => 'pendente',
        ];
    }

    public function cancelarAssinatura(string $externaId, GatewayConfig $config): bool
    {
        return $externaId !== '';
    }

    public function parseWebhook(Request $request, GatewayConfig $config): array
    {
        $creds = $config->getCredenciais();
        $webhookSecret = $creds['webhook_secret'] ?? null;
        if ($webhookSecret) {
            $headerSecret = (string) ($request->header('X-Webhook-Secret') ?? $request->header('asaas-access-token') ?? '');
            if (!hash_equals((string) $webhookSecret, $headerSecret)) {
                abort(401, 'Assinatura de webhook inválida.');
            }
        }

        return [
            'evento' => (string) $request->input('evento', ''),
            'assinatura_externa_id' => (string) $request->input('assinatura_externa_id', ''),
            'fatura_externa_id' => (string) $request->input('fatura_externa_id', ''),
            'valor' => (float) $request->input('valor', 0),
        ];
    }
}
