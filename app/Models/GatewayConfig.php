<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GatewayConfig extends Model
{
    protected $table = 'gateway_configs';
    protected $fillable = ['provedor', 'ambiente', 'ativo', 'credenciais_criptografadas'];
    protected $casts = ['ativo' => 'boolean'];

    public function setCredenciais(array $credenciais): void
    {
        $this->credenciais_criptografadas = encrypt(json_encode($credenciais));
    }

    public function getCredenciais(): array
    {
        if (!$this->credenciais_criptografadas) {
            return [];
        }
        return json_decode(decrypt($this->credenciais_criptografadas), true) ?? [];
    }
}
