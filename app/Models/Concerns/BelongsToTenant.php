<?php

namespace App\Models\Concerns;

use App\Models\Empresa;
use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model) {
            if (!empty($model->empresa_id)) {
                return;
            }

            /** @var TenantContext $context */
            $context = app(TenantContext::class);
            if ($context->hasTenant()) {
                $model->empresa_id = $context->empresaId();
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function scopeForEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($this->qualifyColumn('empresa_id'), $empresaId);
    }
}
