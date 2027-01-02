<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ContaReceber extends Model
{
    use BelongsToTenant;
    protected $table = 'conta_recebers';
    protected $fillable = [
        'empresa_id', 'referencia', 'valor_integral', 'valor_pago', 'data_vencimento',
        'data_emissao', 'data_competencia', 'status', 'status_pagamento',
        'categoria_id', 'centro_custo_id', 'conta_id', 'forma_prevista',
        'cliente_nome', 'documento', 'observacoes',
    ];

    protected $casts = [
        'valor_integral' => 'float',
        'valor_pago' => 'float',
    ];

    public function saldoPendente(): float
    {
        return max(0.0, round((float) $this->valor_integral - (float) ($this->valor_pago ?? 0), 2));
    }
}
