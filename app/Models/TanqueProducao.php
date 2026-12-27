<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TanqueProducao extends Model
{
    use BelongsToTenant;

    protected $table = 'tanques_producao';
    protected $fillable = ['empresa_id', 'codigo', 'capacidade_litros', 'status', 'ordem_producao_atual_id', 'previsao_envase'];
    protected $casts = ['capacidade_litros' => 'float', 'previsao_envase' => 'date'];
}
