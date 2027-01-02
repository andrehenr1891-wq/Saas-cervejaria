<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class FinanceiroCategoria extends Model
{
    use BelongsToTenant;

    protected $table = 'financeiro_categorias';

    protected $fillable = [
        'empresa_id', 'nome', 'tipo', 'grupo_dre', 'codigo_contabil', 'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];
}