<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Esp32SessaoConsumo extends Model
{
    use BelongsToTenant;

    protected $table = 'esp32_sessoes_consumo';

    protected $fillable = [
        'empresa_id',
        'dispositivo_id',
        'lote_id',
        'codigo_sessao',
        'metodo_pagamento',
        'ml_autorizados',
        'ml_consumidos',
        'pulsos_registrados',
        'valor_cobrado',
        'status',
        'gateway_provedor',
        'gateway_cobranca_id',
        'pix_qr_payload',
        'iniciada_em',
        'finalizada_em',
    ];

    protected $casts = [
        'ml_autorizados' => 'integer',
        'ml_consumidos' => 'integer',
        'pulsos_registrados' => 'integer',
        'valor_cobrado' => 'float',
        'iniciada_em' => 'datetime',
        'finalizada_em' => 'datetime',
    ];

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Esp32Dispositivo::class, 'dispositivo_id');
    }
}
