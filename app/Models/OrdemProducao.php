<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class OrdemProducao extends Model
{
    use BelongsToTenant;

    protected $table = 'ordens_producao';

    protected $fillable = [
        'empresa_id', 'ficha_tecnica_id', 'lote_id', 'codigo_op', 'estagio',
        'volume_planejado_litros', 'volume_envasado_litros', 'perdas_litros',
        'custo_insumos', 'custo_operacional', 'custo_total', 'custo_por_litro',
        'iniciada_em', 'concluida_em',
    ];

    protected $casts = [
        'volume_planejado_litros' => 'float',
        'volume_envasado_litros' => 'float',
        'perdas_litros' => 'float',
        'custo_insumos' => 'float',
        'custo_operacional' => 'float',
        'custo_total' => 'float',
        'custo_por_litro' => 'float',
        'iniciada_em' => 'datetime',
        'concluida_em' => 'datetime',
    ];

    public function fichaTecnica()
    {
        return $this->belongsTo(FichaTecnicaCerveja::class, 'ficha_tecnica_id');
    }

    public function ficha()
    {
        return $this->fichaTecnica();
    }

    public function lote()
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }

    public function etapas()
    {
        return $this->hasMany(EtapaProducao::class, 'ordem_producao_id');
    }

    public function rastreios()
    {
        return $this->hasMany(RastreioInsumoLote::class, 'ordem_producao_id');
    }
}
