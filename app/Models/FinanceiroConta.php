<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class FinanceiroConta extends Model
{
    use BelongsToTenant;

    protected $table = 'financeiro_contas';

    protected $fillable = [
        'empresa_id', 'tipo', 'nome', 'banco', 'agencia', 'numero_conta',
        'tipo_conta', 'titular', 'saldo_inicial', 'saldo_atual',
        'data_saldo_inicial', 'ativo',
    ];

    protected $casts = [
        'saldo_inicial' => 'float',
        'saldo_atual' => 'float',
        'ativo' => 'boolean',
    ];
}