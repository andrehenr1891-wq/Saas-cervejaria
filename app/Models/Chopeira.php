<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Chopeira extends Model
{
    use BelongsToTenant;

    protected $table = 'chopeiras';

    protected $fillable = [
        'empresa_id', 'codigo', 'modelo', 'torneiras',
        'status', 'pedido_atual_id', 'enviado_em',
    ];

    protected $casts = [
        'enviado_em' => 'datetime',
    ];

    public function pedidoAtual()
    {
        return $this->belongsTo(PedidoEvento::class, 'pedido_atual_id');
    }
}
