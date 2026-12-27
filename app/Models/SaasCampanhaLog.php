<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasCampanhaLog extends Model
{
    protected $table = 'saas_campanha_logs';

    protected $fillable = [
        'campanha_id', 'empresa_id', 'lead_id', 'canal', 'status', 'enviado_em',
    ];

    protected $casts = [
        'enviado_em' => 'datetime',
    ];
}
