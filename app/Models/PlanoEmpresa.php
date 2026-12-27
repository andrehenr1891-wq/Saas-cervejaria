<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PlanoEmpresa extends Model
{
    use BelongsToTenant;
    protected $table = 'plano_empresas';
    protected $fillable = ['empresa_id', 'plano_id', 'expiracao', 'mensagem_alerta'];
}
