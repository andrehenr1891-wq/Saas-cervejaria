<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TenantAlerta extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_alertas';

    protected $fillable = [
        'empresa_id',
        'categoria',
        'titulo',
        'mensagem',
        'nivel',
        'url_destino',
        'lido',
        'lido_em',
    ];

    protected $casts = [
        'lido' => 'boolean',
        'lido_em' => 'datetime',
    ];
}
