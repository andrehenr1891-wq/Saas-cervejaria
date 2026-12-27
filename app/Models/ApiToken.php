<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    use BelongsToTenant;

    protected $table = 'api_tokens';
    protected $fillable = ['empresa_id', 'usuario_id', 'nome', 'token_hash', 'ultimo_uso_em'];
    protected $hidden = ['token_hash'];
    protected $casts = ['ultimo_uso_em' => 'datetime'];
}
