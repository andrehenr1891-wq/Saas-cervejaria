<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SiteSolicitacao extends Model
{
    use BelongsToTenant;

    protected $table = 'site_solicitacoes';

    protected $fillable = [
        'empresa_id',
        'tipo',
        'nome',
        'email',
        'telefone',
        'data_evento',
        'publico_estimado',
        'mensagem',
        'status',
        'pedido_evento_id',
    ];
}
