<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class FinanceiroCentroCusto extends Model
{
    use BelongsToTenant;

    protected $table = 'financeiro_centros_custo';

    protected $fillable = ['empresa_id', 'nome', 'ativo'];

    protected $casts = ['ativo' => 'boolean'];
}