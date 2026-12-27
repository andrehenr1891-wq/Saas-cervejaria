<?php

namespace App\Console\Concerns;

use App\Support\TenantContext;

trait RunsWithTenant
{
    protected function runForTenant(int $empresaId, callable $callback, ?int $filialId = null): mixed
    {
        return app(TenantContext::class)->runAs($empresaId, $callback, $filialId);
    }
}
