<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasWhatsappDisparo extends Model
{
    protected $table = 'saas_whatsapp_disparos';

    protected $fillable = [
        'empresa_id',
        'lead_id',
        'assinatura_id',
        'evento',
        'chave_idempotencia',
        'telefone',
        'mensagem_resumo',
        'provedor',
        'status',
        'resposta_api',
        'enviado_em',
    ];

    protected $casts = [
        'enviado_em' => 'datetime',
    ];
}
