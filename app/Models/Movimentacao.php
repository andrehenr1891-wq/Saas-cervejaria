<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Movimentacao extends Model
{
    use BelongsToTenant;

    protected $table = 'movimentacoes';

    protected $fillable = [
        'empresa_id', 'tipo_ativo', 'ativo_id', 'pedido_evento_id',
        'lote_id', 'tipo_movimento', 'litros_enviados', 'litros_devolvidos',
        'usuario_id', 'observacao', 'ocorrido_em',
    ];

    protected $casts = [
        'litros_enviados' => 'float',
        'litros_devolvidos' => 'float',
        'ocorrido_em' => 'datetime',
    ];
}
