<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    protected $fillable = [
        'empresa_id',
        'usuario_id',
        'acao',
        'entidade',
        'entidade_id',
        'ip',
        'user_agent',
        'detalhes',
        'created_at',
    ];

    protected $casts = [
        'detalhes' => 'array',
        'created_at' => 'datetime',
    ];
}
