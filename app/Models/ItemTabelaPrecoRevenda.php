<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ItemTabelaPrecoRevenda extends Model
{
    use BelongsToTenant;

    protected $table = 'itens_tabela_preco_revenda';
    protected $fillable = ['empresa_id', 'tabela_preco_id', 'produto_id', 'preco_unitario', 'quantidade_minima'];
}
