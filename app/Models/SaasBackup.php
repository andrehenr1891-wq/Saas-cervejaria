<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasBackup extends Model
{
    protected $table = 'saas_backups';

    protected $fillable = [
        'empresa_id',
        'usuario_id',
        'escopo',
        'origem',
        'arquivo_path',
        'tamanho_bytes',
        'checksum_sha256',
        'resumo_tabelas',
        'status',
    ];

    protected $casts = [
        'tamanho_bytes' => 'integer',
        'resumo_tabelas' => 'array',
    ];
}