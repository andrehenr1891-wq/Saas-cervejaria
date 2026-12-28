<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasAdminAlerta extends Model
{
    protected $table = 'saas_admin_alertas';

    protected $fillable = [
        'tipo', 'titulo', 'descricao', 'link', 'lido',
    ];

    protected $casts = [
        'lido' => 'boolean',
    ];
}