<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plano extends Model
{
    protected $table = 'planos';
    protected $fillable = [
        'nome', 'valor', 'maximo_clientes', 'maximo_produtos', 'maximo_fornecedores',
        'maximo_nfes', 'maximo_nfces', 'maximo_cte', 'maximo_mdfe', 'maximo_evento',
        'maximo_usuario', 'delivery', 'perfil_id', 'descricao', 'img', 'intervalo_dias',
        'visivel', 'maximo_usuario_simultaneo', 'armazenamento', 'api_sieg',
    ];
}
