<?php

namespace App\Services\Billing;

use InvalidArgumentException;

class PaymentGatewayManager
{
    public const PROVEDORES = ['asaas', 'mercadopago', 'stripe', 'pagarme'];

    public function driver(string $provedor): BillingGatewayInterface
    {
        if (!in_array($provedor, self::PROVEDORES, true)) {
            throw new InvalidArgumentException("Provedor '{$provedor}' não suportado.");
        }

        return new GenericBillingGateway($provedor);
    }
}
