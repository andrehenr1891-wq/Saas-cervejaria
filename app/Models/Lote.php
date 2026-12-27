<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Lote extends Model
{
    use BelongsToTenant;

    protected $table = 'lotes';

    protected $fillable = [
        'empresa_id', 'produto_id', 'codigo_lote', 'estilo',
        'volume_inicial_litros', 'volume_disponivel_litros',
        'data_envase', 'data_validade', 'status',
    ];

    protected $casts = [
        'data_envase' => 'date',
        'data_validade' => 'date',
        'volume_inicial_litros' => 'float',
        'volume_disponivel_litros' => 'float',
    ];

    public function isVencido(): bool
    {
        return $this->data_validade->lt(now()->startOfDay());
    }
}
