<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Revendedor extends Model
{
    use BelongsToTenant;

    protected $table = 'revendedores';
    protected $fillable = ['empresa_id', 'tabela_preco_id', 'razao_social', 'cpf_cnpj', 'email', 'telefone', 'token_portal', 'ativo'];

    public function tabelaPreco()
    {
        return $this->belongsTo(TabelaPrecoRevenda::class, 'tabela_preco_id');
    }
}
