<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InsumoFichaTecnica extends Model
{
    use BelongsToTenant;

    protected $table = 'insumos_ficha_tecnica';

    protected $fillable = [
        'empresa_id', 'ficha_tecnica_id', 'nome_insumo',
        'categoria', 'quantidade', 'unidade', 'custo_unitario',
    ];
}
