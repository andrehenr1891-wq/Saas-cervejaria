<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AgendaCompromisso extends Model
{
    use BelongsToTenant;

    protected $table = 'agenda_compromissos';

    protected $fillable = [
        'empresa_id',
        'titulo',
        'tipo',
        'data_hora_inicio',
        'data_hora_fim',
        'prioridade',
        'status',
        'responsavel_nome',
        'alerta_antecedencia_horas',
        'observacoes',
        'referencia_tipo',
        'referencia_id',
    ];

    protected $casts = [
        'data_hora_inicio' => 'datetime',
        'data_hora_fim' => 'datetime',
        'alerta_antecedencia_horas' => 'integer',
    ];
}
