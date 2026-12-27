<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

class PasswordService
{
    /**
     * Gera hash seguro usando o driver padrão do Laravel (bcrypt/argon2).
     */
    public static function hash(string $plain): string
    {
        return Hash::make($plain);
    }

    /**
     * Verifica senha contra hash moderno ou MD5 legado (para migração transparente).
     */
    public static function verify(?string $plain, ?string $storedHash): bool
    {
        if ($plain === null || $plain === '' || $storedHash === null || $storedHash === '') {
            return false;
        }

        if (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2')) {
            return Hash::check($plain, $storedHash);
        }

        if (strlen($storedHash) === 32 && ctype_xdigit($storedHash)) {
            return hash_equals(strtolower($storedHash), md5($plain));
        }

        return false;
    }

    /**
     * Indica se o hash armazenado precisa ser atualizado para o algoritmo atual.
     */
    public static function needsRehash(?string $storedHash): bool
    {
        if ($storedHash === null || $storedHash === '') {
            return true;
        }

        if (!(str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2'))) {
            return true;
        }

        return Hash::needsRehash($storedHash);
    }
}
