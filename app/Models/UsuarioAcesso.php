<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class UsuarioAcesso extends Model
{
    use BelongsToTenant;
    protected $table = 'usuario_acessos';
    protected $fillable = ['empresa_id', 'usuario_id', 'hash', 'ip_address', 'status'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
