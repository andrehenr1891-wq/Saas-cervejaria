<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ComissaoEvento extends Model
{
    use BelongsToTenant;

    protected $table = 'comissoes_evento';
    protected $fillable = ['empresa_id', 'pedido_evento_id', 'usuario_id', 'responsavel_nome', 'papel', 'percentual', 'valor', 'pago'];
    protected $casts = ['percentual' => 'float', 'valor' => 'float', 'pago' => 'boolean'];
}
