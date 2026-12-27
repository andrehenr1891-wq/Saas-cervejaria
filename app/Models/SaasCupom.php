<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasCupom extends Model
{
    protected $table = 'saas_cupons';

    protected $fillable = [
        'codigo', 'tipo', 'valor', 'validade_ate', 'limite_usos', 'usos_atuais', 'ativo',
    ];

    protected $casts = [
        'valor' => 'float',
        'validade_ate' => 'date',
        'ativo' => 'boolean',
    ];
}
