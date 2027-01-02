<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasWhatsappAutomacao extends Model
{
    protected $table = 'saas_whatsapp_automacoes';

    protected $fillable = [
        'evento',
        'titulo',
        'ativo',
        'mensagem_template',
        'dias_antes',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'dias_antes' => 'integer',
    ];
}
