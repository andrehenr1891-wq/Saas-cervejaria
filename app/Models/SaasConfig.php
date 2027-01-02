<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SaasConfig extends Model
{
    protected $table = 'saas_configuracoes';

    protected $fillable = ['chave', 'valor'];

    public static function obter(string $chave, mixed $default = null): mixed
    {
        try {
            if (!Schema::hasTable('saas_configuracoes')) {
                return $default;
            }
            $row = self::where('chave', $chave)->first();
            return $row ? $row->valor : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function definir(string $chave, mixed $valor): void
    {
        if (!Schema::hasTable('saas_configuracoes')) {
            return;
        }
        self::updateOrCreate(
            ['chave' => $chave],
            ['valor' => $valor === null ? null : (string) $valor]
        );
    }

    public static function whatsappConfig(): array
    {
        return [
            'ativo' => self::obter('whatsapp_ativo', '1') === '1',
            'numero' => (string) self::obter('whatsapp_numero', '5531996373847'),
            'exibicao' => (string) self::obter('whatsapp_exibicao', '(31) 99637-3847'),
            'mensagem' => (string) self::obter('whatsapp_mensagem', 'Olá! Gostaria de conhecer a plataforma LughBier para minha cervejaria.'),
        ];
    }
}