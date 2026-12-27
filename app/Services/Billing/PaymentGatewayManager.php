<?php

namespace App\Services\Billing;

use InvalidArgumentException;

class PaymentGatewayManager
{
    public const PROVEDORES = ['asaas', 'mercadopago', 'stripe', 'pagarme'];

    public function driver(string $provedor): BillingGatewayInterface
    {
        return match ($provedor) {
            'asaas' => new AsaasGateway(),
            'mercadopago' => new MercadoPagoGateway(),
            'stripe' => new StripeGateway(),
            'pagarme' => new PagarMeGateway(),
            default => throw new InvalidArgumentException("Provedor '{$provedor}' não suportado."),
        };
    }
}
