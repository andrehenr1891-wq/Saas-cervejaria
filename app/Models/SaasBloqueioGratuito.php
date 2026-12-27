<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasBloqueioGratuito extends Model
{
    protected $table = 'saas_bloqueios_gratuito';

    protected $fillable = [
        'cpf_cnpj_hash',
        'email_normalizado_hash',
        'whatsapp_hash',
        'ip_hash',
        'dispositivo_hash',
        'empresa_id',
        'plano_id',
        'tentativas_bloqueadas',
        'excecao_liberada',
    ];

    protected $casts = [
        'tentativas_bloqueadas' => 'integer',
        'excecao_liberada' => 'boolean',
    ];
}
