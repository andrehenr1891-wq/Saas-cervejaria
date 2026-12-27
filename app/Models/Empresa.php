<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'empresas';
    protected $fillable = [
        'nome', 'razao_social', 'nome_fantasia', 'cpf_cnpj', 'email', 'telefone',
        'cidade_id', 'rua', 'numero', 'bairro', 'cep', 'status',
        'fiscal_validado_contador', 'mensagem_bloqueio', 'permissao', 'hash',
    ];
    protected $casts = ['fiscal_validado_contador' => 'boolean'];

    public function planoEmpresa()
    {
        return $this->hasOne(PlanoEmpresa::class, 'empresa_id');
    }
}
