<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        /** @var TenantContext $context */
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        if ($context->hasTenant()) {
            $builder->where($model->qualifyColumn('empresa_id'), $context->empresaId());
            return;
        }

        if ($context->isStrict()) {
            // Fail-closed: bloqueia qualquer leitura se o contexto estrito exigir tenant e não houver um ativo.
            $builder->whereRaw('1 = 0');
        }
    }
}
