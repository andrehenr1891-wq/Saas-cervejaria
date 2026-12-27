<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Receita extends Model
{
    use BelongsToTenant;
    protected $table = 'receitas';
    protected $fillable = ['empresa_id', 'produto_id', 'descricao', 'rendimento', 'tempo_preparo', 'pizza', 'pedacos'];
}
