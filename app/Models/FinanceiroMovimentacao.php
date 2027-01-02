<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class FinanceiroMovimentacao extends Model
{
    use BelongsToTenant;

    protected $table = 'financeiro_movimentacoes';

    protected $fillable = [
        'empresa_id', 'conta_id', 'conta_destino_id', 'categoria_id', 'centro_custo_id',
        'conta_receber_id', 'conta_pagar_id', 'estornado_de_id',
        'tipo', 'descricao', 'valor', 'data_lancamento', 'data_competencia', 'data_efetiva',
        'forma_pagamento', 'documento', 'pessoa_nome', 'observacoes', 'comprovante_path',
        'status', 'conciliado', 'origem_modulo', 'origem_id', 'usuario_id', 'responsavel_nome',
    ];

    protected $casts = [
        'valor' => 'float',
        'conciliado' => 'boolean',
    ];

    public function conta()
    {
        return $this->belongsTo(FinanceiroConta::class, 'conta_id');
    }

    public function contaDestino()
    {
        return $this->belongsTo(FinanceiroConta::class, 'conta_destino_id');
    }

    public function categoria()
    {
        return $this->belongsTo(FinanceiroCategoria::class, 'categoria_id');
    }

    public function centroCusto()
    {
        return $this->belongsTo(FinanceiroCentroCusto::class, 'centro_custo_id');
    }
}