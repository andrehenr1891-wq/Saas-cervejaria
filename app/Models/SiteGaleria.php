<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SiteGaleria extends Model
{
    use BelongsToTenant;

    protected $table = 'site_galerias';
    protected $fillable = ['empresa_id', 'categoria', 'titulo', 'descricao', 'imagem_path', 'ordem'];
}
