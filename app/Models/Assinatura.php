<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assinatura extends Model
{
    protected $table = 'assinaturas';
    protected $fillable = [
        'empresa_id', 'plano_id', 'provedor', 'assinatura_externa_id',
        'status', 'valor_cobrado', 'ciclo_meses', 'desconto_ciclo_percentual',
        'renovacao_automatica', 'proxima_cobranca', 'trial_ate', 'carencia_ate',
    ];
    protected $casts = [
        'proxima_cobranca' => 'date',
        'trial_ate' => 'date',
        'carencia_ate' => 'date',
        'valor_cobrado' => 'float',
        'ciclo_meses' => 'integer',
        'desconto_ciclo_percentual' => 'float',
        'renovacao_automatica' => 'boolean',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function plano()
    {
        return $this->belongsTo(Plano::class, 'plano_id');
    }
}
