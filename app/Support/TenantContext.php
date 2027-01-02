<?php

namespace App\Support;

class TenantContext
{
    private ?int $empresaId = null;
    private ?int $filialId = null;
    private bool $strict = false;
    private bool $bypass = false;

    public function set(?int $empresaId, ?int $filialId = null): void
    {
        $this->empresaId = $empresaId;
        $this->filialId = $filialId;
        \App\Models\Plano::limparCacheMemoria();
    }

    public function enforce(bool $strict = true): void
    {
        $this->strict = $strict;
    }

    public function isStrict(): bool
    {
        return $this->strict && !$this->bypass;
    }

    public function empresaId(): ?int
    {
        return $this->empresaId;
    }

    public function filialId(): ?int
    {
        return $this->filialId;
    }

    public function hasTenant(): bool
    {
        return $this->empresaId !== null && $this->empresaId > 0;
    }

    public function isBypassed(): bool
    {
        return $this->bypass;
    }

    public function clear(): void
    {
        $this->empresaId = null;
        $this->filialId = null;
        $this->strict = false;
        $this->bypass = false;
    }

    /**
     * Executa callback sem filtro de tenant (uso exclusivo de Super Admin / sistema).
     */
    public function withoutTenant(callable $callback): mixed
    {
        $prevBypass = $this->bypass;
        $this->bypass = true;

        try {
            return $callback();
        } finally {
            $this->bypass = $prevBypass;
        }
    }

    /**
     * Executa callback no contexto explícito de um tenant.
     */
    public function runAs(int $empresaId, callable $callback, ?int $filialId = null): mixed
    {
        $prevEmpresa = $this->empresaId;
        $prevFilial = $this->filialId;
        $prevStrict = $this->strict;
        $prevBypass = $this->bypass;

        $this->empresaId = $empresaId;
        $this->filialId = $filialId;
        $this->strict = true;
        $this->bypass = false;

        try {
            return $callback();
        } finally {
            $this->empresaId = $prevEmpresa;
            $this->filialId = $prevFilial;
            $this->strict = $prevStrict;
            $this->bypass = $prevBypass;
        }
    }
}
