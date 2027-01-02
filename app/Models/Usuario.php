<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    use BelongsToTenant;

    protected $table = 'usuarios';
    protected $fillable = [
        'empresa_id', 'filial_id', 'nome', 'login', 'email', 'senha',
        'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
        'troca_senha_obrigatoria', 'senha_alterada_em', 'ultimo_login_em', 'ultimo_ip',
        'adm', 'ativo', 'permissao', 'img', 'tema', 'caixa_livre',
        'permite_desconto', 'rota_acesso', 'locais', 'local_padrao',
    ];
    protected $hidden = ['senha', 'two_factor_secret', 'two_factor_recovery_codes'];
    protected $casts = [
        'troca_senha_obrigatoria' => 'boolean',
        'senha_alterada_em' => 'datetime',
        'ultimo_login_em' => 'datetime',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function acessos()
    {
        return $this->hasMany(UsuarioAcesso::class, 'usuario_id');
    }
}
