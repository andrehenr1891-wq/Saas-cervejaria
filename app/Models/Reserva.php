<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    use BelongsToTenant;

    protected $table = 'reservas';

    protected $fillable = [
        'empresa_id', 'pedido_evento_id', 'tipo_ativo',
        'ativo_id', 'lote_id', 'data_inicio', 'data_fim', 'status',
    ];

    protected $casts = [
        'data_inicio' => 'date',
        'data_fim' => 'date',
    ];
}
