<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Barril extends Model
{
    use BelongsToTenant;

    protected $table = 'barris';

    protected $fillable = [
        'empresa_id', 'codigo', 'capacidade_litros', 'status',
        'lote_atual_id', 'pedido_atual_id', 'enviado_em',
    ];

    protected $casts = [
        'capacidade_litros' => 'float',
        'enviado_em' => 'datetime',
    ];

    public function loteAtual()
    {
        return $this->belongsTo(Lote::class, 'lote_atual_id');
    }

    public function pedidoAtual()
    {
        return $this->belongsTo(PedidoEvento::class, 'pedido_atual_id');
    }
}
