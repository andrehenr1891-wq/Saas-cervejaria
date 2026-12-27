<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PedidoRevenda extends Model
{
    use BelongsToTenant;

    protected $table = 'pedidos_revenda';
    protected $fillable = ['empresa_id', 'revendedor_id', 'codigo', 'status', 'valor_total', 'itens'];
    protected $casts = ['itens' => 'array', 'valor_total' => 'float'];
}
