<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ConciliacaoBancaria extends Model
{
    use BelongsToTenant;

    protected $table = 'conciliacoes_bancarias';

    protected $fillable = [
        'empresa_id', 'conta_id', 'movimentacao_id', 'descricao',
        'valor', 'status_conciliacao', 'data_movimento',
    ];

    protected $casts = [
        'valor' => 'float',
    ];
}