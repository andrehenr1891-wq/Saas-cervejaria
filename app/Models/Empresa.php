<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'empresas';
    protected $fillable = [
        'nome', 'razao_social', 'nome_fantasia', 'cpf_cnpj', 'email', 'telefone',
        'cidade_id', 'rua', 'numero', 'bairro', 'cep', 'status', 'eh_plataforma',
        'fiscal_validado_contador', 'mensagem_bloqueio', 'permissao', 'hash',
    ];
    protected $casts = ['fiscal_validado_contador' => 'boolean', 'eh_plataforma' => 'boolean'];

    public function scopeClientes($query)
    {
        return $query->where('eh_plataforma', false);
    }

    public function planoEmpresa()
    {
        return $this->hasOne(PlanoEmpresa::class, 'empresa_id');
    }
}
