<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class RastreioInsumoLote extends Model
{
    use BelongsToTenant;

    protected $table = 'rastreio_insumos_lote';

    protected $fillable = [
        'empresa_id', 'ordem_producao_id', 'lote_id', 'nome_insumo',
        'lote_fornecedor', 'quantidade_utilizada', 'unidade', 'custo_total',
    ];
}
