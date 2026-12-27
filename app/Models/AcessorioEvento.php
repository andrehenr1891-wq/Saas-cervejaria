<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AcessorioEvento extends Model
{
    use BelongsToTenant;

    protected $table = 'acessorios_evento';
    protected $fillable = ['empresa_id', 'codigo', 'nome', 'tipo', 'status', 'pedido_atual_id'];
}
