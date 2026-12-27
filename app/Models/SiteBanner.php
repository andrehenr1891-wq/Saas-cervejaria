<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SiteBanner extends Model
{
    use BelongsToTenant;

    protected $table = 'site_banners';
    protected $fillable = ['empresa_id', 'titulo', 'subtitulo', 'imagem_path', 'cta_texto', 'cta_url', 'ordem', 'ativo'];
    protected $casts = ['ativo' => 'boolean'];
}
