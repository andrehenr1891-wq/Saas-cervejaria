<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Esp32Dispositivo extends Model
{
    use BelongsToTenant;

    protected $table = 'esp32_dispositivos';

    protected $fillable = [
        'empresa_id',
        'codigo_hardware',
        'nome',
        'torneira_id',
        'lote_id',
        'barril_id',
        'token_hash',
        'pulsos_por_litro',
        'preco_por_100ml',
        'modo_cobranca',
        'valvula_aberta',
        'limite_ml_autorizado',
        'ultimo_heartbeat_em',
        'ativo',
    ];

    protected $casts = [
        'pulsos_por_litro' => 'float',
        'preco_por_100ml' => 'float',
        'valvula_aberta' => 'boolean',
        'limite_ml_autorizado' => 'integer',
        'ultimo_heartbeat_em' => 'datetime',
        'ativo' => 'boolean',
    ];
}
