<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasLead extends Model
{
    protected $table = 'saas_leads';

    protected $fillable = [
        'nome_cervejaria', 'responsavel', 'whatsapp', 'email',
        'cidade_uf', 'volume_mensal', 'origem_utm', 'status',
        'empresa_id', 'observacoes',
    ];
}
