<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class EtapaProducao extends Model
{
    use BelongsToTenant;

    protected $table = 'etapas_producao';

    protected $fillable = [
        'empresa_id', 'ordem_producao_id', 'etapa', 'temperatura_c',
        'densidade', 'perda_litros', 'usuario_id', 'observacao', 'registrada_em',
    ];
}
