<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class FichaTecnicaCerveja extends Model
{
    use BelongsToTenant;

    protected $table = 'fichas_tecnicas_cerveja';

    protected $fillable = [
        'empresa_id', 'receita_id', 'produto_id', 'nome', 'estilo',
        'volume_padrao_litros', 'og_alvo', 'fg_alvo', 'ibu', 'srm',
        'dias_fermentacao', 'dias_maturacao', 'validade_dias',
    ];

    public function insumos()
    {
        return $this->hasMany(InsumoFichaTecnica::class, 'ficha_tecnica_id');
    }
}
