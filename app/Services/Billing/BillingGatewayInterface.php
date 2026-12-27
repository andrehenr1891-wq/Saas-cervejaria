<?php

namespace App\Services\Billing;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use Illuminate\Http\Request;

interface BillingGatewayInterface
{
    public function provedor(): string;

    public function criarAssinatura(Empresa $empresa, Plano $plano, GatewayConfig $config): array;

    public function cancelarAssinatura(string $externaId, GatewayConfig $config): bool;

    /**
     * Valida assinatura do webhook e normaliza para:
     * ['evento' => 'pagamento_confirmado'|'pagamento_atrasado'|'assinatura_cancelada', 'assinatura_externa_id' => ..., 'fatura_externa_id' => ..., 'valor' => ...]
     */
    public function parseWebhook(Request $request, GatewayConfig $config): array;
}
