<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasCampanha extends Model
{
    protected $table = 'saas_campanhas';

    protected $fillable = [
        'titulo', 'publico_alvo', 'cupom_id', 'mensagem_template',
        'disparos_count', 'ultimo_disparo_em',
    ];

    protected $casts = [
        'ultimo_disparo_em' => 'datetime',
    ];

    public function cupom()
    {
        return $this->belongsTo(SaasCupom::class, 'cupom_id');
    }
}
