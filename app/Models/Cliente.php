<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    use BelongsToTenant;
    protected $table = 'clientes';
    protected $fillable = [
        'empresa_id', 'razao_social', 'nome_fantasia', 'cpf_cnpj',
        'rua', 'numero', 'bairro', 'cep', 'cidade_id', 'consumidor_final', 'contribuinte',
    ];
}
