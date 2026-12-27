<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PerfilAcesso extends Model
{
    use BelongsToTenant;
    protected $table = 'perfil_acessos';
    protected $fillable = ['empresa_id', 'nome', 'permissao'];
}
