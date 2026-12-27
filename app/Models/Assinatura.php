<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assinatura extends Model
{
    protected $table = 'assinaturas';
    protected $fillable = ['empresa_id', 'plano_id', 'provedor', 'assinatura_externa_id', 'status', 'valor_cobrado', 'proxima_cobranca'];
    protected $casts = ['proxima_cobranca' => 'date', 'valor_cobrado' => 'float'];
}
