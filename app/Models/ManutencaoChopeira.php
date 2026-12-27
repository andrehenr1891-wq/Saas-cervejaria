<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ManutencaoChopeira extends Model
{
    use BelongsToTenant;

    protected $table = 'manutencoes_chopeira';
    protected $fillable = ['empresa_id', 'chopeira_id', 'tipo', 'descricao', 'custo', 'realizada_em', 'proxima_manutencao'];
    protected $casts = ['realizada_em' => 'date', 'proxima_manutencao' => 'date', 'custo' => 'float'];
}
