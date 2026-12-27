<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InsumoEstoque extends Model
{
    use BelongsToTenant;

    protected $table = 'insumos_estoque';

    protected $fillable = [
        'empresa_id', 'nome', 'categoria', 'unidade',
        'saldo_atual', 'estoque_minimo', 'custo_medio',
    ];

    protected $casts = [
        'saldo_atual' => 'float',
        'estoque_minimo' => 'float',
        'custo_medio' => 'float',
    ];

    public function abaixoDoMinimo(): bool
    {
        return $this->saldo_atual <= $this->estoque_minimo;
    }
}
