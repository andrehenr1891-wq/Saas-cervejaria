<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Produto extends Model
{
    use BelongsToTenant;
    protected $table = 'produtos';
    protected $fillable = ['empresa_id', 'nome', 'descricao', 'valor_venda', 'inativo'];
}
