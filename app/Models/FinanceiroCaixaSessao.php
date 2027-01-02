<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class FinanceiroCaixaSessao extends Model
{
    use BelongsToTenant;

    protected $table = 'financeiro_caixas_sessoes';

    protected $fillable = [
        'empresa_id', 'conta_id', 'saldo_inicial', 'total_entradas', 'total_saidas',
        'total_sangrias', 'total_reforcos', 'saldo_calculado', 'saldo_contado',
        'diferenca', 'cedulas_moedas', 'observacoes', 'status',
        'usuario_abertura_id', 'usuario_fechamento_id', 'aberto_em', 'fechado_em',
    ];

    protected $casts = [
        'saldo_inicial' => 'float',
        'total_entradas' => 'float',
        'total_saidas' => 'float',
        'total_sangrias' => 'float',
        'total_reforcos' => 'float',
        'saldo_calculado' => 'float',
        'saldo_contado' => 'float',
        'diferenca' => 'float',
        'cedulas_moedas' => 'array',
        'aberto_em' => 'datetime',
        'fechado_em' => 'datetime',
    ];
}