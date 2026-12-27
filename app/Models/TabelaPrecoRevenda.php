<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TabelaPrecoRevenda extends Model
{
    use BelongsToTenant;

    protected $table = 'tabelas_preco_revenda';
    protected $fillable = ['empresa_id', 'nome', 'ativo'];

    public function itens()
    {
        return $this->hasMany(ItemTabelaPrecoRevenda::class, 'tabela_preco_id');
    }
}
