<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SitePontoVenda extends Model
{
    use BelongsToTenant;

    protected $table = 'site_pontos_venda';
    protected $fillable = ['empresa_id', 'nome', 'endereco', 'cidade_uf', 'horario', 'maps_url', 'ativo'];
    protected $casts = ['ativo' => 'boolean'];
}
