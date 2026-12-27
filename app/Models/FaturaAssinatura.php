<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaturaAssinatura extends Model
{
    protected $table = 'faturas_assinatura';
    protected $fillable = ['assinatura_id', 'empresa_id', 'fatura_externa_id', 'valor', 'status', 'vencimento', 'paga_em'];
    protected $casts = ['vencimento' => 'date', 'paga_em' => 'datetime', 'valor' => 'float'];
}
