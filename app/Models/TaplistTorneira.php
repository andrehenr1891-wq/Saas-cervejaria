<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TaplistTorneira extends Model
{
    use BelongsToTenant;

    protected $table = 'taplist_torneiras';

    protected $fillable = [
        'empresa_id',
        'numero_torneira',
        'nome_cerveja',
        'estilo',
        'abv',
        'ibu',
        'preco_copo',
        'lote_id',
        'status',
        'ativo',
    ];

    protected $casts = [
        'numero_torneira' => 'integer',
        'abv' => 'float',
        'ibu' => 'integer',
        'preco_copo' => 'float',
        'ativo' => 'boolean',
    ];
}
