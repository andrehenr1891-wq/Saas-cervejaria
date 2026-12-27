<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InsumoMovimentacao extends Model
{
    use BelongsToTenant;

    protected $table = 'insumo_movimentacoes';

    protected $fillable = [
        'empresa_id', 'insumo_id', 'tipo', 'quantidade',
        'custo_unitario', 'lote_fornecedor', 'ordem_producao_id', 'observacao',
    ];

    protected $casts = [
        'quantidade' => 'float',
        'custo_unitario' => 'float',
    ];
}
